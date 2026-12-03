<?php

/**
 * BillRepository.php
 * Copyright (c) 2019 james@firefly-iii.org
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */
declare(strict_types=1);

namespace FireflyIII\Repositories\Bill;

use Carbon\Carbon;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Factory\BillFactory;
use FireflyIII\Models\Attachment;
use FireflyIII\Models\Bill;
use FireflyIII\Models\Note;
use FireflyIII\Models\ObjectGroup;
use FireflyIII\Models\Rule;
use FireflyIII\Models\Transaction;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\TransactionType;
use FireflyIII\Repositories\Journal\JournalRepositoryInterface;
use FireflyIII\Repositories\ObjectGroup\CreatesObjectGroups;
use FireflyIII\Services\Internal\Destroy\BillDestroyService;
use FireflyIII\Services\Internal\Update\BillUpdateService;
use FireflyIII\Support\CacheProperties;
use FireflyIII\Support\Facades\Amount;
use FireflyIII\Support\Facades\Navigation;
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Override;

/**
 * Class BillRepository.
 */
final class BillRepository implements BillRepositoryInterface, UserGroupInterface
{
    use CreatesObjectGroups;
    use UserGroupTrait;

    /**
     * Search active bill names by suffix.
     *
     * @param string $query Search suffix passed to the database LIKE pattern; empty matches all active bills.
     * @param int $limit Maximum number of bills to return.
     *
     * @return Collection<int, Bill> Matching active bills in name order.
     */
    #[Override]
    public function billEndsWith(string $query, int $limit): Collection
    {
        $search = $this->user->bills();
        if ('' !== $query) {
            $search->whereLike('name', sprintf('%%%s', $query));
        }
        $search->orderBy('name', 'ASC')->where('active', true);

        return $search->take($limit)->get();
    }

    /**
     * Search active bill names by prefix.
     *
     * @param string $query Search prefix passed to the database LIKE pattern; empty matches all active bills.
     * @param int $limit Maximum number of bills to return.
     *
     * @return Collection<int, Bill> Matching active bills in name order.
     */
    #[Override]
    public function billStartsWith(string $query, int $limit): Collection
    {
        $search = $this->user->bills();
        if ('' !== $query) {
            $search->whereLike('name', sprintf('%s%%', $query));
        }
        $search->orderBy('name', 'ASC')->where('active', true);

        return $search->take($limit)->get();
    }

    /**
     * Correct order of piggies in case of issues.
     *
     * @return void No value; quietly saves corrected order values on affected bills.
     */
    #[Override]
    public function correctOrder(): void
    {
        $set     = $this->user->bills()->orderBy('order', 'ASC')->get();
        $current = 1;
        foreach ($set as $bill) {
            if ($bill->order !== $current) {
                $bill->order = $current;
                $bill->saveQuietly();
            }
            ++$current;
        }
    }

    /**
     * Remove bill references from journals that are not withdrawals.
     *
     * @return void No value; clears bill IDs on matching user journals if the withdrawal type exists.
     */
    #[Override]
    public function correctTransfers(): void
    {
        /** @var null|TransactionType $withdrawal */
        $withdrawal = TransactionType::query()->where('type', TransactionTypeEnum::WITHDRAWAL->value)->first();
        if (null === $withdrawal) {
            return;
        }
        $this->user->transactionJournals()->whereNotNull('bill_id')->where('transaction_type_id', '!=', $withdrawal->id)->update(['bill_id' => null]);
    }

    /**
     * Remove a bill through the bill destruction service.
     *
     * @param Bill $bill Bill to remove.
     *
     * @return true True after the destruction service completes; it does not return false on failure.
     */
    #[Override]
    public function destroy(Bill $bill): bool
    {
        /** @var BillDestroyService $service */
        $service = app(BillDestroyService::class);
        $service->destroy($bill);

        return true;
    }

    /**
     * Delete all bills associated with the repository user.
     *
     * @return void No value; invokes deletion across the user’s bills.
     */
    #[Override]
    public function destroyAll(): void
    {
        Log::channel('audit')->info('Delete all bills through destroyAll');
        $this->user->bills()->delete();
    }

    /**
     * Find a bill by ID.
     *
     * @param int $billId Database bill ID to resolve.
     *
     * @return Bill|null Matching user-owned bill, or null when no such bill exists.
     */
    #[Override]
    public function find(int $billId): ?Bill
    {
        /** @var null|Bill */
        return $this->user->bills()->find($billId);
    }

    /**
     * Find bill by parameters.
     *
     * @param int|null $billId Optional bill ID to try first; null skips the ID lookup.
     * @param string|null $billName Optional bill name for the fallback lookup when no bill was found by ID.
     *
     * @return Bill|null Bill found by ID or name, or null if neither lookup matches.
     */
    #[Override]
    public function findBill(?int $billId, ?string $billName): ?Bill
    {
        if (null !== $billId) {
            $searchResult = $this->find($billId);
            if ($searchResult instanceof Bill) {
                Log::debug(sprintf('Found bill based on #%d, will return it.', $billId));

                return $searchResult;
            }
        }
        if (null !== $billName) {
            $searchResult = $this->findByName($billName);
            if ($searchResult instanceof Bill) {
                Log::debug(sprintf('Found bill based on "%s", will return it.', $billName));

                return $searchResult;
            }
        }
        Log::debug('Found no bill in findBill()');

        return null;
    }

    /**
     * Find a bill by name.
     *
     * @param string $name Stored bill name to match.
     *
     * @return Bill|null First matching bill, including inactive bills, or null when there is no match.
     */
    #[Override]
    public function findByName(string $name): ?Bill
    {
        /** @var null|Bill */
        return $this->user->bills()->where('name', $name)->first(['bills.*']);
    }

    /**
     * List the active bills owned by the repository user.
     *
     * @return Collection<int, Bill> Active bill records with their configured order applied.
     */
    #[Override]
    public function getActiveBills(): Collection
    {
        return $this->user->bills()
            ->where('active', true)
            ->orderBy('bills.name', 'ASC')
            ->get(['bills.*', DB::raw('((bills.amount_min + bills.amount_max) / 2) AS expectedAmount')])
        ;
    }

    /**
     * Get all attachments.
     *
     * @param Bill $bill Bill whose polymorphic attachments are queried.
     *
     * @return Collection<int, Attachment> Linked attachments with file-existence status and the first note’s text.
     */
    #[Override]
    public function getAttachments(Bill $bill): Collection
    {
        $set  = $bill->attachments()->get();
        $disk = Storage::disk('upload');

        return $set->each(static function (Attachment $attachment) use ($disk): Attachment {
            $notes                   = $attachment->notes()->first();
            $attachment->file_exists = $disk->exists($attachment->fileName());
            $attachment->notes_text  = null !== $notes ? $notes->text : '';

            return $attachment;
        });
    }

    /**
     * List the repository user’s subscriptions regardless of activity.
     *
     * @return Collection<int, Bill> The user’s active and inactive bill records.
     */
    #[Override]
    public function getBills(): Collection
    {
        return $this->user->bills()
            ->orderBy('order', 'ASC')
            ->orderBy('active', 'DESC')
            ->orderBy('name', 'ASC')
            ->get()
        ;
    }

    /**
     * Find bills paid by postings from the supplied accounts.
     *
     * @param Collection<int, Account> $accounts Accounts whose IDs are compared with the accounts on negative postings.
     *
     * @return Collection<int, Bill> Distinct user bills with a linked non-deleted journal and a negative posting to one of the accounts.
     */
    #[Override]
    public function getBillsForAccounts(Collection $accounts): Collection
    {
        $fields = [
            'bills.id',
            'bills.created_at',
            'bills.updated_at',
            'bills.deleted_at',
            'bills.user_id',
            'bills.name',
            'bills.amount_min',
            'bills.amount_max',
            'bills.date',
            'bills.transaction_currency_id',
            'bills.repeat_freq',
            'bills.skip',
            'bills.automatch',
            'bills.active',
        ];
        $ids    = $accounts->pluck('id')->toArray();

        return $this->user->bills()
            ->leftJoin('transaction_journals', static function (JoinClause $join): void {
                $join->on('transaction_journals.bill_id', '=', 'bills.id')->whereNull('transaction_journals.deleted_at');
            })
            ->leftJoin('transactions', static function (JoinClause $join): void {
                $join->on('transaction_journals.id', '=', 'transactions.transaction_journal_id')->where('transactions.amount', '<', 0);
            })
            ->whereIn('transactions.account_id', $ids)
            ->whereNull('transaction_journals.deleted_at')
            ->orderBy('bills.active', 'DESC')
            ->orderBy('bills.name', 'ASC')
            ->groupBy($fields)
            ->get($fields)
        ;
    }

    /**
     * Get all bills with these ID's.
     *
     * @param list<int> $billIds Database IDs of bills to include; an empty list matches none.
     *
     * @return Collection<int, Bill> Bills whose IDs match and which are owned by the repository user.
     */
    #[Override]
    public function getByIds(array $billIds): Collection
    {
        return $this->user->bills()->whereIn('id', $billIds)->get();
    }

    /**
     * Get text or return empty string.
     *
     * @param Bill $bill Bill whose notes are queried.
     *
     * @return string Note text, or the empty string when no note exists.
     */
    #[Override]
    public function getNoteText(Bill $bill): string
    {
        /** @var null|Note $note */
        $note = $bill->notes()->first();

        return (string) $note?->text;
    }

    /**
     * Aggregate all linked bill payments by transaction currency.
     *
     * @param Bill $bill Bill whose linked journals and negative postings are used.
     *
     * @return array Currency-ID keyed rows with currency metadata, payment counts, signed sums and averages in transaction and primary currency.
     */
    #[Override]
    public function getOverallAverage(Bill $bill): array
    {
        /** @var JournalRepositoryInterface $repos */
        $repos    = app(JournalRepositoryInterface::class);
        $repos->setUser($this->user);

        // get and sort on currency
        $result   = [];
        $journals = $bill->transactionJournals()->get();

        /** @var TransactionJournal $journal */
        foreach ($journals as $journal) {
            /** @var Transaction $transaction */
            $transaction                   = $journal->transactions()->where('amount', '<', 0)->first();
            $currencyId                    = (int) $journal->transaction_currency_id;
            $currency                      = $journal->transactionCurrency;
            $result[$currencyId] ??= [
                'sum'                     => '0',
                'pc_sum'                  => '0',
                'count'                   => 0,
                'avg'                     => '0',
                'pc_avg'                  => '0',
                'currency_id'             => $currency->id,
                'currency_code'           => $currency->code,
                'currency_symbol'         => $currency->symbol,
                'currency_decimal_places' => $currency->decimal_places,
            ];
            $result[$currencyId]['sum']    = bcadd($result[$currencyId]['sum'], (string) $transaction->amount);
            $result[$currencyId]['pc_sum'] = bcadd($result[$currencyId]['pc_sum'], $transaction->native_amount ?? '0');
            if ($journal->foreign_currency_id === Amount::getPrimaryCurrency()->id) {
                $result[$currencyId]['pc_sum'] = bcadd($result[$currencyId]['pc_sum'], (string) $transaction->amount);
            }
            ++$result[$currencyId]['count'];
        }

        // after loop, re-loop for avg.
        /**
         * @var int   $currencyId
         * @var array $arr
         */
        foreach ($result as $currencyId => $arr) {
            $result[$currencyId]['avg']    = bcdiv((string) $arr['sum'], (string) $arr['count']);
            $result[$currencyId]['pc_avg'] = bcdiv((string) $arr['pc_sum'], (string) $arr['count']);
        }

        return $result;
    }

    /**
     * Paginate the repository user’s bills, active first and then by name.
     *
     * @param int $size Number of bill records per page.
     *
     * @return LengthAwarePaginator Paginator for the current page of user bills, with a total count and page metadata.
     */
    #[Override]
    public function getPaginator(int $size): LengthAwarePaginator
    {
        return $this->user->bills()->orderBy('active', 'DESC')->orderBy('name', 'ASC')->paginate($size);
    }

    /**
     * The "paid dates" list is a list of dates of transaction journals that are linked to this bill.
     *
     * @param Bill $bill Bill whose associated payment journals are searched.
     * @param Carbon $start Inclusive lower journal timestamp.
     * @param Carbon $end Inclusive upper journal timestamp.
     *
     * @return Collection<int, TransactionJournal> Projected journal rows for positive postings, with dates, group IDs, amounts and main/foreign currency information.
     */
    #[Override]
    public function getPaidDatesInRange(Bill $bill, Carbon $start, Carbon $end): Collection
    {
        // \Illuminate\Support\Facades\Log::debug('Now in getPaidDatesInRange()');

        Log::debug(sprintf('Search for linked journals between %s and %s', $start->toW3cString(), $end->toW3cString()));

        return $bill
            ->transactionJournals()
            ->leftJoin('transactions', 'transactions.transaction_journal_id', '=', 'transaction_journals.id')
            ->leftJoin('transaction_currencies AS currency', 'currency.id', '=', 'transactions.transaction_currency_id')
            ->leftJoin('transaction_currencies AS foreign_currency', 'foreign_currency.id', '=', 'transactions.foreign_currency_id')
            ->where('transactions.amount', '>', 0)
            ->before($end)
            ->after($start)
            ->get([
                'transaction_journals.id',
                'transaction_journals.date',
                'transaction_journals.transaction_group_id',
                'transactions.transaction_currency_id',
                'currency.code AS transaction_currency_code',
                'currency.decimal_places AS transaction_currency_decimal_places',
                'transactions.foreign_currency_id',
                'foreign_currency.code AS foreign_currency_code',
                'foreign_currency.decimal_places AS foreign_currency_decimal_places',
                'transactions.amount',
                'transactions.foreign_amount',
            ])
        ;
    }

    /**
     * Between start and end, tells you on which date(s) the bill is expected to hit.
     *
     * @param Bill $bill Bill supplying the recurrence anchor, frequency and skip interval.
     * @param Carbon $start Earliest scheduled timestamp to include.
     * @param Carbon $end Latest scheduled timestamp to include.
     *
     * @return Collection<int, Carbon> Scheduled payment dates in order; empty if no occurrence falls in the range.
     */
    #[Override]
    public function getPayDatesInRange(Bill $bill, Carbon $start, Carbon $end): Collection
    {
        $set          = new Collection();
        $currentStart = clone $start;
        // \Illuminate\Support\Facades\Log::debug(sprintf('Now at bill "%s" (%s)', $bill->name, $bill->repeat_freq));
        // \Illuminate\Support\Facades\Log::debug(sprintf('First currentstart is %s', $currentStart->format('Y-m-d')));

        while ($currentStart <= $end) {
            // \Illuminate\Support\Facades\Log::debug(sprintf('Currentstart is now %s.', $currentStart->format('Y-m-d')));
            $nextExpectedMatch = $this->nextDateMatch($bill, $currentStart);
            // \Illuminate\Support\Facades\Log::debug(sprintf('Next Date match after %s is %s', $currentStart->format('Y-m-d'), $nextExpectedMatch->format('Y-m-d')));
            if ($nextExpectedMatch > $end) {
                // If nextExpectedMatch is after end, we continue
                break;
            }
            $set->push(clone $nextExpectedMatch);
            // \Illuminate\Support\Facades\Log::debug(sprintf('Now %d dates in set.', $set->count()));
            $nextExpectedMatch->addDay();

            // \Illuminate\Support\Facades\Log::debug(sprintf('Currentstart (%s) has become %s.', $currentStart->format('Y-m-d'), $nextExpectedMatch->format('Y-m-d')));

            $currentStart      = clone $nextExpectedMatch;
        }

        return $set;
    }

    /**
     * Return all rules for one bill
     *
     * @param Bill $bill Bill providing the action value to match.
     *
     * @return Collection<int, Rule> User rules with an action matching the bill name.
     */
    #[Override]
    public function getRulesForBill(Bill $bill): Collection
    {
        return $this->user->rules()
            ->leftJoin('rule_actions', 'rule_actions.rule_id', '=', 'rules.id')
            ->where('rule_actions.action_type', 'link_to_bill')
            ->where('rule_actions.action_value', $bill->name)
            ->get(['rules.*'])
        ;
    }

    /**
     * Return all rules related to the bills in the collection, in an associative array:
     * 5= billid
     *
     * 5 => [['id' => 1, 'title' => 'Some rule'],['id' => 2, 'title' => 'Some other rule']]
     *
     * @param Collection<int, Bill> $collection Bills whose names identify the link actions.
     *
     * @return array Bill-ID keyed arrays of matching rule IDs, titles and active flags, with empty arrays for bills without links.
     */
    #[Override]
    public function getRulesForBills(Collection $collection): array
    {
        $rules  = $this->user->rules()
            ->leftJoin('rule_actions', 'rule_actions.rule_id', '=', 'rules.id')
            ->where('rule_actions.action_type', 'link_to_bill')
            ->get(['rules.id', 'rules.title', 'rule_actions.action_value', 'rules.active'])
        ;
        $array  = [];

        /** @var Rule $rule */
        foreach ($rules as $rule) {
            $array[$rule->action_value] ??= [];
            $array[$rule->action_value][] = ['id' => $rule->id, 'title' => $rule->title, 'active' => $rule->active];
        }
        $return = [];
        foreach ($collection as $bill) {
            $return[$bill->id] = $array[$bill->name] ?? [];
        }

        return $return;
    }

    /**
     * Aggregate a bill’s linked payments for a single calendar year.
     *
     * @param Bill $bill Bill whose linked payment journals are used.
     * @param Carbon $date Date whose calendar year determines the January-through-December range.
     *
     * @return array Currency-ID keyed rows with counts, currency metadata, and signed sums and averages in transaction and primary currency.
     */
    #[Override]
    public function getYearAverage(Bill $bill, Carbon $date): array
    {
        /** @var JournalRepositoryInterface $repos */
        $repos    = app(JournalRepositoryInterface::class);
        $repos->setUser($this->user);

        // get and sort on currency
        $result   = [];

        $journals = $bill
            ->transactionJournals()
            ->where('date', '>=', $date->year.'-01-01 00:00:00')
            ->where('date', '<=', $date->year.'-12-31 23:59:59')
            ->get()
        ;

        /** @var TransactionJournal $journal */
        foreach ($journals as $journal) {
            /** @var null|Transaction $transaction */
            $transaction                   = $journal->transactions()->where('amount', '<', 0)->first();
            if (null === $transaction) {
                continue;
            }
            $currencyId                    = (int) $journal->transaction_currency_id;
            $currency                      = $journal->transactionCurrency;
            $result[$currencyId] ??= [
                'sum'                     => '0',
                'pc_sum'                  => '0',
                'count'                   => 0,
                'avg'                     => '0',
                'currency_id'             => $currency->id,
                'currency_code'           => $currency->code,
                'currency_symbol'         => $currency->symbol,
                'currency_decimal_places' => $currency->decimal_places,
            ];
            $result[$currencyId]['sum']    = bcadd($result[$currencyId]['sum'], (string) $transaction->amount);
            $result[$currencyId]['pc_sum'] = bcadd($result[$currencyId]['pc_sum'], $transaction->native_amount ?? '0');
            if ($journal->foreign_currency_id === Amount::getPrimaryCurrency()->id) {
                $result[$currencyId]['pc_sum'] = bcadd($result[$currencyId]['pc_sum'], (string) $transaction->amount);
            }
            ++$result[$currencyId]['count'];
        }

        // after loop, re-loop for avg.
        /**
         * @var int   $currencyId
         * @var array $arr
         */
        foreach ($result as $currencyId => $arr) {
            $result[$currencyId]['avg']    = bcdiv((string) $arr['sum'], (string) $arr['count']);
            $result[$currencyId]['pc_avg'] = bcdiv((string) $arr['pc_sum'], (string) $arr['count']);
        }

        return $result;
    }

    /**
     * Link a set of journals to a bill.
     *
     * @param Bill $bill Bill to link to the journals.
     * @param list<array{transaction_journal_id: int|string, ...}> $transactions Transaction rows carrying the IDs of existing journals owned by the bill’s user.
     *
     * @return void No value; writes the bill ID onto each referenced journal.
     */
    #[Override]
    public function linkCollectionToBill(Bill $bill, array $transactions): void
    {
        /** @var Transaction $transaction */
        foreach ($transactions as $transaction) {
            $journal          = $bill->user->transactionJournals()->find((int) $transaction['transaction_journal_id']);
            $journal->bill_id = $bill->id;
            $journal->save();
            Log::debug(sprintf('Linked journal #%d to bill #%d', $journal->id, $bill->id));
        }
    }

    /**
     * Given a bill and a date, this method will tell you at which moment this bill expects its next
     * transaction. Whether or not it is there already, is not relevant.
     *
     * @param Bill $bill Bill supplying the schedule anchor, recurrence frequency and skipped intervals.
     * @param Carbon $date Earliest timestamp to accept in the recurrence.
     *
     * @return Carbon The matching scheduled date, even if the bill was already paid in that period.
     */
    #[Override]
    public function nextDateMatch(Bill $bill, Carbon $date): Carbon
    {
        $cache = new CacheProperties();
        $cache->addProperty($bill->id);
        $cache->addProperty('nextDateMatch');
        $cache->addProperty($date);
        if ($cache->has()) {
            return $cache->get();
        }
        // find the most recent date for this bill NOT in the future. Cache this date:
        $start = clone $bill->date;

        while ($start < $date) {
            $start = Navigation::addPeriod($start, $bill->repeat_freq, $bill->skip);
        }
        $cache->store($start);

        return $start;
    }

    /**
     * Given the date in $date, this method will return a moment in the future where the bill is expected to be paid.
     *
     * @param Bill $bill Bill supplying the recurrence schedule and linked payment journals.
     * @param Carbon $date Reference timestamp from which to look for an expected payment.
     *
     * @return Carbon Start of the matched period, or the end of that period if any payment journal is already linked inside it.
     */
    #[Override]
    public function nextExpectedMatch(Bill $bill, Carbon $date): Carbon
    {
        $cache        = new CacheProperties();
        $cache->addProperty($bill->id);
        $cache->addProperty('nextExpectedMatch');
        $cache->addProperty($date);
        if ($cache->has()) {
            return $cache->get();
        }
        // find the most recent date for this bill NOT in the future. Cache this date:
        $start        = clone $bill->date;
        $start->startOfDay();
        Log::debug('nextExpectedMatch: Start is '.$start->format('Y-m-d'));

        while ($start < $date) {
            Log::debug(sprintf('$start (%s) < $date (%s)', $start->format('Y-m-d H:i:s'), $date->format('Y-m-d H:i:s')));
            $start = Navigation::addPeriod($start, $bill->repeat_freq, $bill->skip);
            Log::debug('Start is now '.$start->format('Y-m-d H:i:s'));
        }

        $end          = Navigation::addPeriod($start, $bill->repeat_freq, $bill->skip);
        $end->endOfDay();

        // see if the bill was paid in this period.
        $journalCount = $bill->transactionJournals()->before($end)->after($start)->count();

        if ($journalCount > 0) {
            // this period had in fact a bill. The new start is the current end, and we create a new end.
            Log::debug(sprintf('Journal count is %d, so start becomes %s', $journalCount, $end->format('Y-m-d')));
            $start = clone $end;
            $end   = Navigation::addPeriod($start, $bill->repeat_freq, $bill->skip);
        }
        Log::debug('nextExpectedMatch: Final start is '.$start->format('Y-m-d'));
        Log::debug('nextExpectedMatch: Matching end is '.$end->format('Y-m-d'));

        $cache->store($start);

        return $start;
    }

    /**
     * Detach the bill from all object groups.
     *
     * @param Bill $bill Bill whose grouping links should be removed.
     *
     * @return Bill Same bill model after its group relationship has been cleared.
     */
    #[Override]
    public function removeObjectGroup(Bill $bill): Bill
    {
        $bill->objectGroups()->sync([]);

        return $bill;
    }

    /**
     * Find bills whose names contain the search text, regardless of activity.
     *
     * @param string $query Text placed between SQL LIKE wildcards to match within the name.
     * @param int $limit Maximum number of bills to fetch.
     *
     * @return Collection<int, Bill> Matching user bills sorted by name, including inactive bills.
     */
    #[Override]
    public function searchBill(string $query, int $limit): Collection
    {
        $query = sprintf('%%%s%%', $query);

        return $this->user->bills()
            ->orderBy('name', 'ASC')
            ->whereLike('name', $query)
            ->take($limit)
            ->get()
        ;
    }

    /**
     * Assign the bill to the named object group.
     *
     * @param Bill $bill Bill to associate with an object group.
     * @param string $objectGroupTitle Title of the group to find or create.
     *
     * @return Bill Same bill model, whose group links are replaced if a group was resolved.
     */
    #[Override]
    public function setObjectGroup(Bill $bill, string $objectGroupTitle): Bill
    {
        $objectGroup = $this->findOrCreateObjectGroup($objectGroupTitle);
        if ($objectGroup instanceof ObjectGroup) {
            $bill->objectGroups()->sync([$objectGroup->id]);
        }

        return $bill;
    }

    /**
     * Persist the bill’s display position without firing model events.
     *
     * @param Bill $bill Bill whose position is being adjusted.
     * @param int $order Integer display position to save.
     *
     * @return void No value; quietly saves the supplied order.
     */
    #[Override]
    public function setOrder(Bill $bill, int $order): void
    {
        $bill->order = $order;
        $bill->saveQuietly();
    }

    /**
     * Create a bill for the repository user through the bill factory.
     *
     * @throws FireflyException
     *
     * @param array<string, mixed> $data Bill attributes such as name, minimum and maximum payment, first due date, recurrence frequency, currency, and optional lifecycle dates, notes and object group.
     *
     * @return Bill Bill model returned by the factory.
     */
    #[Override]
    public function store(array $data): Bill
    {
        /** @var BillFactory $factory */
        $factory = app(BillFactory::class);
        $factory->setUser($this->user);

        return $factory->create($data);
    }

    /**
     * Sum journal amounts for active bills paid inside the date range.
     *
     * @param Carbon $start Inclusive lower bound for linked journal timestamps.
     * @param Carbon $end Inclusive upper bound for linked journal timestamps.
     *
     * @return array List of nonzero payment totals with currency ID, code, name, symbol and decimal places.
     */
    #[Override]
    public function sumPaidInRange(Carbon $start, Carbon $end): array
    {
        Log::debug(sprintf('sumPaidInRange from %s to %s', $start->toW3cString(), $end->toW3cString()));
        $bills            = $this->getActiveBills();
        $return           = [];
        $convertToPrimary = Amount::convertToPrimary($this->user);
        $primary          = Amount::getPrimaryCurrency();

        /** @var Bill $bill */
        foreach ($bills as $bill) {
            // Log::debug(sprintf('Bill #%d ("%s")', $bill->id, $bill->name));
            /** @var Collection $set */
            $set      = $bill->transactionJournals()->after($start)->before($end)->get(['transaction_journals.*']);
            $currency = $convertToPrimary && $bill->transactionCurrency->id !== $primary->id ? $primary : $bill->transactionCurrency;
            $return[(int) $currency->id] ??= [
                'id'             => (string) $currency->id,
                'name'           => $currency->name,
                'symbol'         => $currency->symbol,
                'code'           => $currency->code,
                'decimal_places' => $currency->decimal_places,
                'sum'            => '0',
            ];
            // Log::debug(sprintf('Created a new array for currency #%d', $currency->id));

            /** @var TransactionJournal $transactionJournal */
            foreach ($set as $transactionJournal) {
                // grab currency from journal.
                $transactionCurrency        = $transactionJournal->transactionCurrency;
                $currencyId                 = (int) $transactionCurrency->id;
                $return[$currencyId] ??= [
                    'id'             => (string) $transactionCurrency->id,
                    'name'           => $transactionCurrency->name,
                    'symbol'         => $transactionCurrency->symbol,
                    'code'           => $transactionCurrency->code,
                    'decimal_places' => $transactionCurrency->decimal_places,
                    'sum'            => '0',
                ];
                $amountFromJournal          = Amount::getAmountFromJournalObject($transactionJournal, true);
                //                Log::debug(sprintf('Created a (new) array for currency #%d', $currencyId));
                //                Log::debug(sprintf('Amount to add is %s', $amountFromJournal));
                // get currency from transaction as well.
                $return[$currencyId]['sum'] = bcadd($return[$currencyId]['sum'], $amountFromJournal);
            }
        }
        // remove empty sets
        $final            = [];
        foreach ($return as $entry) {
            if (0 === bccomp($entry['sum'], '0')) {
                continue;
            }
            $final[] = $entry;
        }

        return $final;
    }

    /**
     * Estimate outstanding payments from scheduled dates not covered by linked journals.
     *
     * @param Carbon $start Start of the expected-payment range.
     * @param Carbon $end End of the expected-payment range.
     *
     * @return array Currency-ID keyed estimates with currency metadata, based on missing payments and the midpoint of each bill’s configured amount range.
     */
    #[Override]
    public function sumUnpaidInRange(Carbon $start, Carbon $end): array
    {
        Log::debug(sprintf('Now in sumUnpaidInRange("%s", "%s")', $start->format('Y-m-d'), $end->format('Y-m-d')));
        $bills            = $this->getActiveBills();
        $return           = [];
        $convertToPrimary = Amount::convertToPrimary($this->user);
        $primary          = Amount::getPrimaryCurrency();

        /** @var Bill $bill */
        foreach ($bills as $bill) {
            //            \Illuminate\Support\Facades\Log::debug(sprintf('Processing bill #%d ("%s")', $bill->id, $bill->name));
            $dates    = $this->getPayDatesInRange($bill, $start, $end);
            $count    = $bill->transactionJournals()->after($start)->before($end)->count();
            $total    = $dates->count() - $count;
            // \Illuminate\Support\Facades\Log::debug(sprintf('Pay dates: %d, count: %d, left: %d', $dates->count(), $count, $total));
            // \Illuminate\Support\Facades\Log::debug('dates', $dates->toArray());

            $minField = $convertToPrimary && $bill->transactionCurrency->id !== $primary->id ? 'native_amount_min' : 'amount_min';
            $maxField = $convertToPrimary && $bill->transactionCurrency->id !== $primary->id ? 'native_amount_max' : 'amount_max';
            // Log::debug(sprintf('min field is %s, max field is %s', $minField, $maxField));

            if ($total > 0) {
                $currency                     = $convertToPrimary && $bill->transactionCurrency->id !== $primary->id ? $primary : $bill->transactionCurrency;
                $average                      = bcdiv(bcadd($bill->{$maxField} ?? '0', $bill->{$minField} ?? '0'), '2');
                Log::debug(sprintf('Amount to pay is %s %s (%d times)', $currency->code, $average, $total));
                $return[$currency->id] ??= [
                    'id'             => (string) $currency->id,
                    'name'           => $currency->name,
                    'symbol'         => $currency->symbol,
                    'code'           => $currency->code,
                    'decimal_places' => $currency->decimal_places,
                    'sum'            => '0',
                ];
                $return[$currency->id]['sum'] = bcadd($return[$currency->id]['sum'], bcmul($average, (string) $total));
            }
        }

        return $return;
    }

    /**
     * Clear the bill association on journals owned by the repository user.
     *
     * @param Bill $bill Bill whose ID identifies the journal links to clear.
     *
     * @return void No value; sets bill_id to null on the matching journals.
     */
    #[Override]
    public function unlinkAll(Bill $bill): void
    {
        $this->user->transactionJournals()->where('bill_id', $bill->id)->update(['bill_id' => null]);
    }

    /**
     * Apply changes to an existing bill through the bill update service.
     *
     * @throws FireflyException
     *
     * @param Bill $bill Bill to update.
     * @param array<string, mixed> $data Changes keyed by bill field, such as name, payment bounds, currency, schedule, activity, notes and group.
     *
     * @return Bill Bill model after the requested changes are applied.
     */
    #[Override]
    public function update(Bill $bill, array $data): Bill
    {
        /** @var BillUpdateService $service */
        $service = app(BillUpdateService::class);

        return $service->update($bill, $data);
    }
}
