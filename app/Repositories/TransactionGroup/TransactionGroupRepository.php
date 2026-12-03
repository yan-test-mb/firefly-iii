<?php

/**
 * TransactionGroupRepository.php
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

namespace FireflyIII\Repositories\TransactionGroup;

use Carbon\Carbon;
use Exception;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Events\Model\TransactionGroup\CreatedSingleTransactionGroup;
use FireflyIII\Events\Model\TransactionGroup\TransactionGroupEventFlags;
use FireflyIII\Events\Model\TransactionGroup\TransactionGroupEventObjects;
use FireflyIII\Events\Model\Webhook\WebhookMessagesRequestSending;
use FireflyIII\Exceptions\DuplicateTransactionException;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Factory\TransactionGroupFactory;
use FireflyIII\Models\AccountMeta;
use FireflyIII\Models\Attachment;
use FireflyIII\Models\Location;
use FireflyIII\Models\Note;
use FireflyIII\Models\PiggyBankEvent;
use FireflyIII\Models\Transaction;
use FireflyIII\Models\TransactionGroup;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\TransactionJournalLink;
use FireflyIII\Repositories\Attachment\AttachmentRepositoryInterface;
use FireflyIII\Services\Internal\Destroy\TransactionGroupDestroyService;
use FireflyIII\Services\Internal\Update\GroupUpdateService;
use FireflyIII\Support\Facades\Amount;
use FireflyIII\Support\Facades\Preferences;
use FireflyIII\Support\Facades\Steam;
use FireflyIII\Support\NullArrayObject;
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Override;

use function Safe\json_decode;

/**
 * Class TransactionGroupRepository
 */
final class TransactionGroupRepository implements TransactionGroupRepositoryInterface, UserGroupInterface
{
    use UserGroupTrait;

    /**
     * Count attachments on the specified user-owned journal.
     *
     * @param int $journalId Primary key of an individual transaction journal.
     *
     * @return int Number of attachment records on the journal.
     */
    #[Override]
    public function countAttachments(int $journalId): int
    {
        /** @var TransactionJournal $journal */
        $journal = $this->user->transactionJournals()->find($journalId);

        return $journal->attachments()->count();
    }

    /**
     * Delete a transaction group through the transaction group deletion service.
     *
     * @param TransactionGroup $group Transaction group whose journals or related records are being accessed.
     *
     * @return void No value; the group and its transactions are removed.
     */
    #[Override]
    public function destroy(TransactionGroup $group): void
    {
        Log::debug(sprintf('Now in %s', __METHOD__));
        $service = new TransactionGroupDestroyService();
        $service->destroy($group);
    }

    /**
     * Serialize the group and expand each journal into its transaction details.
     *
     * @param TransactionGroup $group Transaction group whose journals or related records are being accessed.
     *
     * @return array Group fields with a transaction_journals array of expanded journal data.
     */
    #[Override]
    public function expandGroup(TransactionGroup $group): array
    {
        $result                         = $group->toArray();
        $result['transaction_journals'] = [];

        /** @var TransactionJournal $journal */
        foreach ($group->transactionJournals as $journal) {
            $result['transaction_journals'][] = $this->expandJournal($journal);
        }

        return $result;
    }

    /**
     * Find a transaction group by its ID.
     *
     * @param int $groupId Primary key of the group, not a journal or transaction leg ID.
     *
     * @return TransactionGroup|null Matching transaction group, or null if the ID is not found.
     */
    #[Override]
    public function find(int $groupId): ?TransactionGroup
    {
        /** @var null|TransactionGroup */
        return $this->user->transactionGroups()->find($groupId);
    }

    /**
     * Return all attachments for all journals in the group.
     *
     * @param TransactionGroup $group Transaction group whose journals or related records are being accessed.
     *
     * @return array Map from journal ID to attachment rows containing file status, notes and journal title.
     */
    #[Override]
    public function getAttachments(TransactionGroup $group): array
    {
        $repository = app(AttachmentRepositoryInterface::class);
        $repository->setUser($this->user);
        $journals   = $group->transactionJournals->pluck('id')->toArray();
        $set        = Attachment::query()
            ->whereIn('attachable_id', $journals)
            ->where('attachable_type', TransactionJournal::class)
            ->where('uploaded', true)
            ->whereNull('deleted_at')
            ->get()
        ;

        $result     = [];

        /** @var Attachment $attachment */
        foreach ($set as $attachment) {
            $journalId                = $attachment->attachable_id;
            $result[$journalId] ??= [];
            $current                  = $attachment->toArray();
            $current['file_exists']   = true;
            $current['notes']         = $repository->getNoteText($attachment);
            // already determined that this attachable is a TransactionJournal.
            $current['journal_title'] = $attachment->attachable->description;
            $result[$journalId][]     = $current;
        }

        return $result;
    }

    /**
     * Build a comparison fingerprint from journal timestamps, positive-leg account names and their total amount.
     *
     * @param TransactionGroup $group Transaction group whose journals or related records are being accessed.
     *
     * @return string Hexadecimal SHA-256 digest of the assembled comparison data.
     */
    #[Override]
    public function getCompareHash(TransactionGroup $group): string
    {
        $sum   = '0';
        $names = '';

        /** @var TransactionJournal $journal */
        foreach ($group->transactionJournals as $journal) {
            $names = sprintf('%s%s', $names, $journal->date->format('Y-m-d-H:i:s'));

            /** @var Transaction $transaction */
            foreach ($journal->transactions as $transaction) {
                if (-1 === bccomp('0', (string) $transaction->amount)) {
                    $sum   = bcadd($sum, (string) $transaction->amount);
                    $names = sprintf('%s%s', $names, $transaction->account->name);
                }
            }
        }

        return hash('sha256', sprintf('%s-%s', $names, $sum));
    }

    /**
     * Return all journal links for all journals in the group.
     *
     * @param TransactionGroup $group Transaction group whose journals or related records are being accessed.
     *
     * @return array Map from journal ID to link rows with counterpart group, description, formatted amounts and notes.
     */
    #[Override]
    public function getLinks(TransactionGroup $group): array
    {
        $return   = [];
        $journals = $group->transactionJournals->pluck('id')->toArray();
        $set      = TransactionJournalLink::query()
            ->where(static function (Builder $q) use ($journals): void {
                $q->whereIn('source_id', $journals);
                $q->orWhereIn('destination_id', $journals);
            })
            ->with(['source', 'notes', 'destination', 'source.transactions'])
            ->leftJoin('link_types', 'link_types.id', '=', 'journal_links.link_type_id')
            ->get([
                'journal_links.*',
                'link_types.inward',
                'link_types.outward',
                'link_types.editable',
            ])
        ;

        /** @var TransactionJournalLink $entry */
        foreach ($set as $entry) {
            $journalId = in_array($entry->source_id, $journals, true) ? $entry->source_id : $entry->destination_id;
            $return[$journalId] ??= [];

            // phpstan: the editable field is provided by the query.

            if ($journalId === $entry->source_id) {
                $amount               = $this->getFormattedAmount($entry->destination);
                $foreignAmount        = $this->getFormattedForeignAmount($entry->destination);
                $return[$journalId][] = [
                    'id'             => $entry->id,
                    'link'           => $entry->outward,
                    'group'          => $entry->destination->transaction_group_id,
                    'description'    => $entry->destination->description,
                    'editable'       => 1 === (int) $entry->editable,
                    'amount'         => $amount,
                    'foreign_amount' => $foreignAmount,
                    'notes'          => null === $entry->notes->first() ? '' : $entry->notes->first()->text,
                ];
            }
            if ($journalId === $entry->destination_id) {
                $amount               = $this->getFormattedAmount($entry->source);
                $foreignAmount        = $this->getFormattedForeignAmount($entry->source);
                $return[$journalId][] = [
                    'id'             => $entry->id,
                    'link'           => $entry->inward,
                    'group'          => $entry->source->transaction_group_id,
                    'description'    => $entry->source->description,
                    'editable'       => 1 === (int) $entry->editable,
                    'amount'         => $amount,
                    'foreign_amount' => $foreignAmount,
                    'notes'          => null === $entry->notes->first() ? '' : $entry->notes->first()->text,
                ];
            }
        }

        return $return;
    }

    /**
     * Read the first location attached to a user-owned journal.
     *
     * @param int $journalId Primary key of an individual transaction journal.
     *
     * @return Location|null Journal location, or null when the journal has no location.
     */
    #[Override]
    public function getLocation(int $journalId): ?Location
    {
        /** @var TransactionJournal $journal */
        $journal = $this->user->transactionJournals()->find($journalId);

        /** @var null|Location */
        return $journal->locations()->first();
    }

    /**
     * Return object with all found meta field things as Carbon objects.
     *
     * @throws Exception
     *
     * @param int $journalId Primary key of an individual transaction journal.
     * @param array<string> $fields Metadata keys whose stored values should be parsed as dates.
     *
     * @return NullArrayObject Map from metadata field name to Carbon date; missing keys read as null.
     */
    #[Override]
    public function getMetaDateFields(int $journalId, array $fields): NullArrayObject
    {
        $query  = DB::table('journal_meta')
            ->where('transaction_journal_id', $journalId)
            ->whereIn('name', $fields)
            ->whereNull('deleted_at')
            ->get(['name', 'data'])
        ;
        $return = [];

        foreach ($query as $row) {
            $return[$row->name] = new Carbon(json_decode((string) $row->data, true, 512, JSON_THROW_ON_ERROR));
        }

        return new NullArrayObject($return);
    }

    /**
     * Return object with all found meta field things.
     *
     * @param int $journalId Primary key of an individual transaction journal.
     * @param array<string> $fields Metadata keys to look up.
     *
     * @return NullArrayObject Map from metadata keys to decoded values; missing keys read as null.
     */
    #[Override]
    public function getMetaFields(int $journalId, array $fields): NullArrayObject
    {
        $query  = DB::table('journal_meta')
            ->where('transaction_journal_id', $journalId)
            ->whereIn('name', $fields)
            ->whereNull('deleted_at')
            ->get(['name', 'data'])
        ;
        $return = [];

        foreach ($query as $row) {
            $return[$row->name] = json_decode((string) $row->data);
        }

        return new NullArrayObject($return);
    }

    /**
     * Get the note text for a journal (by ID).
     *
     * @param int $journalId Primary key of an individual transaction journal.
     *
     * @return string|null Note text, or null when no journal note was found.
     */
    #[Override]
    public function getNoteText(int $journalId): ?string
    {
        /** @var null|Note $note */
        $note = Note::query()->where('noteable_id', $journalId)->where('noteable_type', TransactionJournal::class)->first();

        return $note?->text;
    }

    /**
     * Return all piggy bank events for all journals in the group.
     *
     * @throws FireflyException
     *
     * @param TransactionGroup $group Transaction group whose journals or related records are being accessed.
     *
     * @return array Map from journal ID to entries with piggy bank name, ID and formatted amount; missing piggy banks are skipped.
     */
    #[Override]
    public function getPiggyEvents(TransactionGroup $group): array
    {
        $return   = [];
        $journals = $group->transactionJournals->pluck('id')->toArray();
        $currency = Amount::getPrimaryCurrencyByUserGroup($this->user->userGroup);
        $data     = PiggyBankEvent::query()->whereIn('transaction_journal_id', $journals)->with('piggyBank', 'piggyBank.account')->get(['piggy_bank_events.*']);

        /** @var PiggyBankEvent $row */
        foreach ($data as $row) {
            if (null === $row->piggyBank) {
                continue;
            }
            // get currency preference of the connected account(s).
            $currencyPreference   = AccountMeta::query()->where('account_id', $row->piggyBank->accounts->first()->id)->where('name', 'currency_id')->first();
            if (null !== $currencyPreference) {
                $currency = Amount::getTransactionCurrencyById((int) $currencyPreference->data);
            }
            $journalId            = $row->transaction_journal_id;
            $return[$journalId] ??= [];

            $return[$journalId][] = [
                'piggy'    => $row->piggyBank->name,
                'piggy_id' => $row->piggy_bank_id,
                'amount'   => Amount::formatAnything($currency, $row->amount),
            ];
        }

        return $return;
    }

    /**
     * Load non-deleted tag models for the user’s journal.
     *
     * @param int $journalId Primary key of an individual transaction journal.
     *
     * @return Collection<int, \FireflyIII\Models\Tag> Journal tags, or an empty collection if the journal is not found.
     */
    #[Override]
    public function getTagObjects(int $journalId): Collection
    {
        /** @var null|TransactionJournal $journal */
        $journal = $this->user->transactionJournals()->find($journalId);
        if (null === $journal) {
            return new Collection();
        }

        return $journal->tags()->whereNull('deleted_at')->get();
    }

    /**
     * Get the tags for a journal (by ID).
     *
     * @param int $journalId Primary key of an individual transaction journal.
     *
     * @return array<string> Names assigned to the journal through the tag pivot table.
     */
    #[Override]
    public function getTags(int $journalId): array
    {
        $result = DB::table('tag_transaction_journal')
            ->leftJoin('tags', 'tag_transaction_journal.tag_id', '=', 'tags.id')
            ->where('tag_transaction_journal.transaction_journal_id', $journalId)
            ->orderBy('tags.tag', 'ASC')
            ->get(['tags.tag'])
        ;

        return $result->pluck('tag')->toArray();
    }

    /**
     * Create a transaction group and dispatch post-creation processing with the supplied flags.
     *
     * @throws DuplicateTransactionException
     * @throws FireflyException
     *
     * @param array $data Owning user and administration, transaction group and journal fields, and optional apply_rules, fire_webhooks and batch_submission flags.
     *
     * @return TransactionGroup New persisted group with its transaction journals.
     */
    #[Override]
    public function store(array $data): TransactionGroup
    {
        /** @var TransactionGroupFactory $factory */
        $factory                = app(TransactionGroupFactory::class);
        $factory->setUser($data['user']);
        $factory->setUserGroup($data['user_group']);

        try {
            $transactionGroup = $factory->create($data);
        } catch (DuplicateTransactionException $e) {
            Log::warning('Group repository caught group factory with a duplicate exception!');

            throw new DuplicateTransactionException($e->getMessage(), 0, $e);
        } catch (FireflyException $e) {
            Log::warning('Group repository caught group factory with an exception!');
            Log::error($e->getMessage());
            Log::error($e->getTraceAsString());

            throw new FireflyException($e->getMessage(), 0, $e);
        }

        Preferences::mark();
        $objects                = TransactionGroupEventObjects::collectFromTransactionGroup($transactionGroup);
        $flags                  = new TransactionGroupEventFlags();
        $flags->applyRules      = $data['apply_rules'] ?? true;
        $flags->fireWebhooks    = $data['fire_webhooks'] ?? true;
        $flags->batchSubmission = $data['batch_submission'] ?? false;
        event(new CreatedSingleTransactionGroup($flags, $objects));
        event(new WebhookMessagesRequestSending());

        return $transactionGroup;
    }

    /**
     * Apply changes to a group through the group update service.
     *
     * @throws DuplicateTransactionException
     * @throws FireflyException
     *
     * @param TransactionGroup $transactionGroup Existing group to modify.
     * @param array $data Group and transaction journal fields to update.
     *
     * @return TransactionGroup Updated transaction group.
     */
    #[Override]
    public function update(TransactionGroup $transactionGroup, array $data): TransactionGroup
    {
        /** @var GroupUpdateService $service */
        $service = app(GroupUpdateService::class);

        return $service->update($transactionGroup, $data);
    }

    private function expandJournal(TransactionJournal $journal): array
    {
        $array                      = $journal->toArray();
        $array['transactions']      = [];
        $array['meta']              = $journal->transactionJournalMeta->toArray();
        $array['tags']              = $journal->tags->toArray();
        $array['categories']        = $journal->categories->toArray();
        $array['budgets']           = $journal->budgets->toArray();
        $array['notes']             = $journal->notes->toArray();
        $array['locations']         = [];
        $array['attachments']       = $journal->attachments->toArray();
        $array['links']             = [];
        $array['piggy_bank_events'] = $journal->piggyBankEvents->toArray();

        /** @var Transaction $transaction */
        foreach ($journal->transactions as $transaction) {
            $array['transactions'][] = $this->expandTransaction($transaction);
        }

        return $array;
    }

    private function expandTransaction(Transaction $transaction): array
    {
        $array               = $transaction->toArray();
        $array['account']    = $transaction->account->toArray();
        $array['budgets']    = [];
        $array['categories'] = [];

        foreach ($transaction->categories as $category) {
            $array['categories'][] = $category->toArray();
        }

        foreach ($transaction->budgets as $budget) {
            $array['budgets'][] = $budget->toArray();
        }

        return $array;
    }

    private function getFormattedAmount(TransactionJournal $journal): string
    {
        /** @var Transaction $transaction */
        $transaction = $journal->transactions->first();
        $currency    = $transaction->transactionCurrency;
        $type        = $journal->transactionType->type;
        $amount      = Steam::positive($transaction->amount);
        if (TransactionTypeEnum::WITHDRAWAL->value === $type) {
            return Amount::formatAnything($currency, Steam::negative($amount));
        }

        return Amount::formatAnything($currency, $amount);
    }

    private function getFormattedForeignAmount(TransactionJournal $journal): string
    {
        /** @var Transaction $transaction */
        $transaction = $journal->transactions->first();
        if (null === $transaction->foreign_amount || '' === $transaction->foreign_amount) {
            return '';
        }

        if (0 === bccomp('0', (string) $transaction->foreign_amount)) {
            return '';
        }

        $currency    = $transaction->foreignCurrency;
        $type        = $journal->transactionType->type;
        $amount      = Steam::positive($transaction->foreign_amount);
        if (TransactionTypeEnum::WITHDRAWAL->value === $type) {
            return Amount::formatAnything($currency, Steam::negative($amount));
        }

        return Amount::formatAnything($currency, $amount);
    }
}
