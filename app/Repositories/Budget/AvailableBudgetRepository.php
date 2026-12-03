<?php

/**
 * AvailableBudgetRepository.php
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

namespace FireflyIII\Repositories\Budget;

use Carbon\Carbon;
use Deprecated;
use FireflyIII\Models\AvailableBudget;
use FireflyIII\Models\BudgetLimit;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Support\Facades\Amount;
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Override;
use Spatie\Period\Boundaries;
use Spatie\Period\Period;
use Spatie\Period\Precision;

/**
 * Class AvailableBudgetRepository
 */
final class AvailableBudgetRepository implements AvailableBudgetRepositoryInterface, UserGroupInterface
{
    use UserGroupTrait;

    /**
     * Remove duplicate available-budget periods and records for currencies no longer used by the user’s budget limits.
     *
     * @return void No value; keeps the first record for each currency and date pair, then deletes records for unused currencies.
     */
    #[Override]
    public function cleanup(): void
    {
        $exists           = [];
        $availableBudgets = $this->user->availableBudgets()->get();

        /** @var AvailableBudget $availableBudget */
        foreach ($availableBudgets as $availableBudget) {
            $start        = $availableBudget->start_date->format('Y-m-d');
            $end          = $availableBudget->end_date->format('Y-m-d');
            $key          = sprintf('%s-%s-%s', $availableBudget->transaction_currency_id, $start, $end);
            if (array_key_exists($key, $exists)) {
                Log::debug(sprintf(
                    'Found duplicate AB: %s %s, %s-%s. Has been deleted',
                    $availableBudget->transaction_currency_id,
                    $availableBudget->amount,
                    $start,
                    $end
                ));
                $availableBudget->delete();
            }
            $exists[$key] = true;
        }

        // grab budget limit currencies.
        $currencies       = BudgetLimit::leftJoin('budgets', 'budgets.id', '=', 'budget_limits.budget_id') // @phpstan-ignore larastan.noUnnecessaryCollectionCall
            ->where('budgets.user_id', $this->user->id)
            ->distinct()
            ->get(['budget_limits.transaction_currency_id'])
            ->pluck('transaction_currency_id')
            ->toArray()
        ;
        // delete available budgets without these currencies.
        $this->user->availableBudgets()->whereNotIn('transaction_currency_id', $currencies)->delete();
    }

    /**
     * Delete all available budgets.
     *
     * @return void No value; deletes the records through the user’s available-budget relationship.
     */
    #[Override]
    public function destroyAll(): void
    {
        Log::channel('audit')->info('Delete all available budgets through destroyAll');
        $this->user->availableBudgets()->delete();
    }

    /**
     * Delete a single available-budget period.
     *
     * @param AvailableBudget $availableBudget Persisted available-budget record to remove.
     *
     * @return void No value; deletes the supplied model.
     */
    #[Override]
    public function destroyAvailableBudget(AvailableBudget $availableBudget): void
    {
        $availableBudget->delete();
    }

    /**
     * Find existing AB.
     *
     * @param TransactionCurrency $currency Currency whose ID identifies the budget record.
     * @param Carbon $start Exact start date, compared as YYYY-MM-DD.
     * @param Carbon $end Exact end date, compared as YYYY-MM-DD.
     *
     * @return AvailableBudget|null User’s available-budget record for that combination, or null when no record matches.
     */
    #[Override]
    public function find(TransactionCurrency $currency, Carbon $start, Carbon $end): ?AvailableBudget
    {
        /** @var null|AvailableBudget */
        return $this->user->availableBudgets()
            ->where('transaction_currency_id', $currency->id)
            ->where('start_date', $start->format('Y-m-d'))
            ->where('end_date', $end->format('Y-m-d'))
            ->first()
        ;
    }

    /**
     * Resolve an available-budget ID among the repository user’s records.
     *
     * @param int $id Database ID of the available-budget record.
     *
     * @return AvailableBudget|null Matching user-owned record, or null if no such record exists.
     */
    #[Override]
    public function findById(int $id): ?AvailableBudget
    {
        /** @var null|AvailableBudget */
        return $this->user->availableBudgets->find($id);
    }

    /**
     * Find available-budget periods with either boundary inside the requested interval.
     *
     * @param TransactionCurrency $currency Currency whose available-budget records to query.
     * @param Carbon $start Inclusive lower bound for either period boundary.
     * @param Carbon $end Inclusive upper bound for either period boundary.
     *
     * @return Collection<int, AvailableBudget> User records in that currency whose start or end lies inside the interval; periods strictly enclosing it are not selected.
     */
    #[Override]
    public function findInRange(TransactionCurrency $currency, Carbon $start, Carbon $end): Collection
    {
        /** @var Collection */
        return $this->user->availableBudgets()
            ->where('transaction_currency_id', $currency->id)
            // start date OR end date must be the same or equal to start or END respectively.
            ->where(function ($q1) use ($start, $end): void {
                $q1->whereBetween('start_date', [$start, $end]);
                $q1->orWhereBetween('end_date', [$start, $end]);
            })
            ->get(['available_budgets.*'])
        ;
    }

    /**
     * Return a list of all available budgets (in all currencies) (for the selected period).
     *
     * @param Carbon|null $start Exact opening date to match when both boundaries are given; null leaves all dates unfiltered.
     * @param Carbon|null $end Exact closing date to match when both boundaries are given; null leaves all dates unfiltered.
     *
     * @return Collection<int, AvailableBudget> User’s available-budget records, restricted to the exact period only when both dates are present.
     */
    #[Override]
    public function get(?Carbon $start = null, ?Carbon $end = null): Collection
    {
        $query  = $this->user->availableBudgets()->with(['transactionCurrency']);
        if ($start instanceof Carbon && $end instanceof Carbon) {
            $query->where(static function (Builder $q1) use ($start, $end): void {
                $q1->where('start_date', '=', $start->format('Y-m-d'));
                $q1->where('end_date', '=', $end->format('Y-m-d'));
            });
        }
        $result = $query->get(['available_budgets.*']);
        Log::debug(sprintf('Found %d available budgets between %s and %s', $result->count(), $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')));

        return $result;
    }

    /**
     * Read the amount saved for an exact currency and period.
     *
     * @param TransactionCurrency $currency Currency of the amount to retrieve.
     * @param Carbon $start Exact opening date of the available-budget record.
     * @param Carbon $end Exact closing date of the available-budget record.
     *
     * @return string Stored decimal amount, or the string '0' if the record does not exist.
     */
    #[Override]
    #[Deprecated]
    public function getAvailableBudget(TransactionCurrency $currency, Carbon $start, Carbon $end): string
    {
        $amount          = '0';

        /** @var null|AvailableBudget $availableBudget */
        $availableBudget = $this->user->availableBudgets()
            ->where('transaction_currency_id', $currency->id)
            ->where('start_date', $start->format('Y-m-d'))
            ->where('end_date', $end->format('Y-m-d'))
            ->first()
        ;
        if (null !== $availableBudget) {
            return $availableBudget->amount;
        }

        return $amount;
    }

    /**
     * Returns all available budget objects.
     *
     * @param TransactionCurrency $currency Currency whose ID is used to filter periods.
     *
     * @return Collection<int, AvailableBudget> All user periods in that currency, independent of their dates.
     */
    #[Override]
    public function getAvailableBudgetsByCurrency(TransactionCurrency $currency): Collection
    {
        return $this->user->availableBudgets()->where('transaction_currency_id', $currency->id)->get();
    }

    /**
     * Returns all available budget objects.
     *
     * @param Carbon|null $start Earliest permitted period start; null does not restrict the start.
     * @param Carbon|null $end Latest permitted period end; null does not restrict the end.
     *
     * @return Collection<int, AvailableBudget> User records whose dates satisfy the supplied inclusive bounds, across all currencies.
     */
    #[Override]
    public function getAvailableBudgetsByDate(?Carbon $start, ?Carbon $end): Collection
    {
        $query = $this->user->availableBudgets();

        if ($start instanceof Carbon) {
            $query->where('start_date', '>=', $start->format('Y-m-d'));
        }
        if ($end instanceof Carbon) {
            $query->where('end_date', '<=', $end->format('Y-m-d'));
        }

        return $query->get();
    }

    /**
     * Returns all available budget objects.
     *
     * @param Carbon $start Exact opening date, compared as YYYY-MM-DD.
     * @param Carbon $end Exact closing date, compared as YYYY-MM-DD.
     *
     * @return Collection<int, AvailableBudget> User period records with both dates matching.
     */
    #[Override]
    public function getAvailableBudgetsByExactDate(Carbon $start, Carbon $end): Collection
    {
        return $this->user->availableBudgets()->where('start_date', '=', $start->format('Y-m-d'))->where('end_date', '=', $end->format('Y-m-d'))->get();
    }

    /**
     * Sum the available-budget amounts for the exact period, grouping by reporting currency.
     *
     * @param Carbon $start Exact period start date.
     * @param Carbon $end Exact period end date.
     *
     * @return array<int, string> Decimal totals keyed by currency ID; when enabled, non-primary amounts are taken from native_amount and merged into the primary currency.
     */
    #[Override]
    public function getAvailableBudgetWithCurrency(Carbon $start, Carbon $end): array
    {
        Log::debug(sprintf('Now in %s(%s, %s)', __METHOD__, $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')));
        $return           = [];
        $availableBudgets = $this->user->availableBudgets()->where('start_date', $start->format('Y-m-d'))->where('end_date', $end->format('Y-m-d'))->get();

        Log::debug(sprintf('Found %d available budgets (already converted)', $availableBudgets->count()));

        // use primary amount if necessary?
        $convertToPrimary = Amount::convertToPrimary($this->user);
        $primary          = Amount::getPrimaryCurrency();

        /** @var AvailableBudget $availableBudget */
        foreach ($availableBudgets as $availableBudget) {
            $currencyId          = $convertToPrimary && $availableBudget->transaction_currency_id !== $primary->id
                ? $primary->id
                : $availableBudget->transaction_currency_id;
            $field               = $convertToPrimary && $availableBudget->transaction_currency_id !== $primary->id ? 'native_amount' : 'amount';
            $return[$currencyId] ??= '0';
            $amount              = '' === (string) $availableBudget->{$field} ? '0' : (string) $availableBudget->{$field};
            $return[$currencyId] = bcadd($return[$currencyId], $amount);
            Log::debug(sprintf('Add #%d %s (%s) for a total of %s', $currencyId, $amount, $field, $return[$currencyId]));
        }

        return $return;
    }

    /**
     * Find one available-budget record by the period and currency combination.
     *
     * @param Carbon $start Exact period start date.
     * @param Carbon $end Exact period end date.
     * @param TransactionCurrency $currency Currency of the available-budget record.
     *
     * @return AvailableBudget|null Matching record owned by the repository user, or null if the exact combination is not present.
     */
    #[Override]
    public function getByCurrencyDate(Carbon $start, Carbon $end, TransactionCurrency $currency): ?AvailableBudget
    {
        /** @var null|AvailableBudget */
        return $this->user->availableBudgets()
            ->where('transaction_currency_id', $currency->id)
            ->where('start_date', $start->format('Y-m-d'))
            ->where('end_date', $end->format('Y-m-d'))
            ->first()
        ;
    }

    /**
     * Rebuild an available-budget amount from overlapping budget limits in the same currency.
     *
     * @param AvailableBudget $availableBudget Available-budget record supplying the calculation dates and currency.
     *
     * @return void No value; saves the calculated amount or deletes the record when the total is zero.
     */
    #[Override]
    public function recalculateAmount(AvailableBudget $availableBudget): void
    {
        Log::debug(sprintf('Now in recalculateAmount(#%d)', $availableBudget->id));
        $newAmount    = '0';
        $period       = Period::make($availableBudget->start_date, $availableBudget->end_date, Precision::DAY());
        Log::debug(sprintf(
            'Now recalculating available budget #%d, (%s to %s)',
            $availableBudget->id,
            $availableBudget->start_date->format('Y-m-d'),
            $availableBudget->end_date->format('Y-m-d')
        ));
        // have to recalculate everything just in case.
        $blRepository = app(BudgetLimitRepositoryInterface::class);
        $blRepository->setUser($this->user);
        $set          = $blRepository->getAllBudgetLimitsByCurrency($availableBudget->transactionCurrency, $availableBudget->start_date, $availableBudget->end_date);
        Log::debug(sprintf('Found %d interesting budget limit(s).', $set->count()));

        /** @var BudgetLimit $budgetLimit */
        foreach ($set as $budgetLimit) {
            $newAmount = bcadd($newAmount, $this->getAmountFromBudgetLimit($budgetLimit, $period));
        }
        if (0 === bccomp('0', $newAmount)) {
            Log::debug('New amount is zero, deleting AB.');
            $availableBudget->delete();

            return;
        }
        Log::debug(sprintf('Concluded new amount for this AB must be %s', $newAmount));
        $this->update($availableBudget, ['amount' => $newAmount]);
    }

    /**
     * Create or update the amount for an exact available-budget period and currency.
     *
     * @param TransactionCurrency $currency Currency in which the available amount is stated.
     * @param Carbon $start Opening date used to identify or create the period.
     * @param Carbon $end Closing date used to identify or create the period.
     * @param string $amount Decimal amount to persist in the supplied currency.
     *
     * @return AvailableBudget Existing or newly created available-budget record with the saved amount.
     */
    #[Override]
    #[Deprecated]
    public function setAvailableBudget(TransactionCurrency $currency, Carbon $start, Carbon $end, string $amount): AvailableBudget
    {
        /** @var null|AvailableBudget $availableBudget */
        $availableBudget         = $this->user->availableBudgets()
            ->where('transaction_currency_id', $currency->id)
            ->where('start_date', $start->format('Y-m-d'))
            ->where('end_date', $end->format('Y-m-d'))
            ->first()
        ;
        if (null === $availableBudget) {
            $availableBudget                = new AvailableBudget();
            $availableBudget->user()->associate($this->user);
            $availableBudget->transactionCurrency()->associate($currency);
            $availableBudget->start_date    = $start->startOfDay();
            $availableBudget->start_date_tz = $start->format('e');
            $availableBudget->end_date      = $end->endOfDay();
            $availableBudget->end_date_tz   = $end->format('e');
        }
        $availableBudget->amount = $amount;
        $availableBudget->save();

        return $availableBudget;
    }

    /**
     * Insert an available-budget period for the repository user and their administration.
     *
     * @param array{start: Carbon, end: Carbon, currency_id: int|string, amount: string} $data Period boundaries, transaction currency ID and decimal amount; the dates are normalized to the start and end of their days.
     *
     * @return AvailableBudget Newly persisted available-budget period.
     */
    #[Override]
    public function store(array $data): AvailableBudget
    {
        $start = $data['start'];
        if ($start instanceof Carbon) {
            $start = $data['start']->startOfDay();
        }
        $end   = $data['end'];
        if ($end instanceof Carbon) {
            $end = $data['end']->endOfDay();
        }

        return AvailableBudget::create([
            'user_id'                 => $this->user->id,
            'user_group_id'           => $this->user->user_group_id,
            'transaction_currency_id' => $data['currency_id'],
            'amount'                  => $data['amount'],
            'start_date'              => $start,
            'start_date_tz'           => $start->format('e'),
            'end_date'                => $end,
            'end_date_tz'             => $end->format('e'),
        ]);
    }

    /**
     * Apply an amount-only update to an available-budget record.
     *
     * @param AvailableBudget $availableBudget Persisted available-budget record to save.
     * @param array{amount?: string, ...} $data New decimal amount if supplied; other keys are ignored.
     *
     * @return AvailableBudget Same available-budget record after saving.
     */
    #[Override]
    public function update(AvailableBudget $availableBudget, array $data): AvailableBudget
    {
        if (array_key_exists('amount', $data)) {
            $availableBudget->amount = $data['amount'];
        }
        $availableBudget->save();

        return $availableBudget;
    }

    /**
     * Apply supplied period, currency or amount changes to an available-budget record.
     *
     * @param AvailableBudget $availableBudget Persisted available-budget record to update.
     * @param array<string, mixed> $data Optional start and end Carbon dates, currency_id and decimal amount; omitted keys leave their fields unchanged.
     *
     * @return AvailableBudget Same available-budget record after applying the changes.
     */
    #[Override]
    public function updateAvailableBudget(AvailableBudget $availableBudget, array $data): AvailableBudget
    {
        if (array_key_exists('start', $data)) {
            $start = $data['start'];
            if ($start instanceof Carbon) {
                $start                          = $data['start']->startOfDay();
                $availableBudget->start_date    = $start;
                $availableBudget->start_date_tz = $start->format('e');
                $availableBudget->save();
            }
        }

        if (array_key_exists('end', $data)) {
            $end = $data['end'];
            if ($end instanceof Carbon) {
                $end                          = $data['end']->endOfDay();
                $availableBudget->end_date    = $end;
                $availableBudget->end_date_tz = $end->format('e');
                $availableBudget->save();
            }
        }
        if (array_key_exists('currency_id', $data)) {
            $availableBudget->transaction_currency_id = $data['currency_id'];
            $availableBudget->save();
        }
        if (array_key_exists('amount', $data)) {
            $availableBudget->amount = $data['amount'];
            $availableBudget->save();
        }

        return $availableBudget;
    }

    private function getAmountFromBudgetLimit(BudgetLimit $budgetLimit, Period $availableBudgetPeriod): string
    {
        $blRepository = app(BudgetLimitRepositoryInterface::class);
        $blRepository->setUser($this->user);

        Log::debug(sprintf(
            'Found interesting budget limit #%d (%s to %s)',
            $budgetLimit->id,
            $budgetLimit->start_date->format('Y-m-d'),
            $budgetLimit->end_date->format('Y-m-d')
        ));
        // overlap in days:
        $limitPeriod  = Period::make($budgetLimit->start_date, $budgetLimit->end_date, precision: Precision::DAY(), boundaries: Boundaries::EXCLUDE_NONE());
        // if both equal each other, amount from this BL must be added to the AB
        if ($limitPeriod->equals($availableBudgetPeriod)) {
            Log::debug('This budget limit is equal to the available budget period.');

            return (string) $budgetLimit->amount;
        }
        // if budget limit period is inside AB period, it can be added in full.
        if ($availableBudgetPeriod->contains($limitPeriod)) {
            Log::debug('This budget limit is smaller than the available budget period.');

            return (string) $budgetLimit->amount;
        }
        $ogAmount     = $budgetLimit->amount;
        if ($availableBudgetPeriod->overlapsWith($limitPeriod)) {
            Log::debug('This budget limit is something else entirely!');
            $overlap = $availableBudgetPeriod->overlap($limitPeriod);
            if ($overlap instanceof Period) {
                // TODO if you want to correct for existing expenses, uncomment this block:

                //                if ($availableBudgetPeriod->startsAfter($budgetLimit->start_date)) {
                //                    // expenses in the period $budgetLimit->start_date to (but not including!) $availableBudgetPeriod->start()
                //                    // must be removed from the amount.
                //                    $opsRepository = app(OperationsRepositoryInterface::class);
                //                    $opsRepository->setUser($this->user);
                //                    $end = new Carbon(clone $availableBudgetPeriod->start());
                //                    $end->subDay()->endOfDay();
                //                    $sum = $opsRepository->sumExpenses($budgetLimit->start_date, $end, null, collect([$budgetLimit->budget]), $budgetLimit->transactionCurrency);
                //                    if(0 === count($sum)) {
                //                        Log::debug('NO expenses found');
                //                    }
                //                    if(count($sum) > 0) {
                //                        $spentAmount = $sum[(int)$budgetLimit->transactionCurrency->id]['sum'] ?? '0';
                //                        Log::debug(sprintf('Expenses between %s and %s', $budgetLimit->start_date->format('Y-m-d'), $end->format('Y-m-d')), $sum);
                //                        $budgetLimit->amount = bcadd($budgetLimit->amount, $spentAmount);
                //                    }
                //                    Log::debug(sprintf('Budget limit started before available budget period: %s - %s', $budgetLimit->start_date->format('Y-m-d'), $availableBudgetPeriod->start()->format('Y-m-d')));
                //                }

                $length              = $overlap->length();
                $dailyAmount         = bcmul($blRepository->getDailyAmount($budgetLimit), (string) $length);
                $budgetLimit->amount = $ogAmount;

                return $dailyAmount;
            }
        }

        return '0';
    }
}
