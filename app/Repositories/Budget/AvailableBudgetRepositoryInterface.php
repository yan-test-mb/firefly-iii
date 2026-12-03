<?php

/**
 * AvailableBudgetRepositoryInterface.php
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
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\AvailableBudget;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface AvailableBudgetRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface AvailableBudgetRepositoryInterface
{
    /**
     * Remove duplicate available-budget periods and records for currencies no longer used by the user’s budget limits.
     *
     * @return void No value; keeps the first record for each currency and date pair, then deletes records for unused currencies.
     */
    public function cleanup(): void;

    /**
     * Delete all available budgets.
     *
     * @return void No value; deletes the records through the user’s available-budget relationship.
     */
    public function destroyAll(): void;

    /**
     * Delete a single available-budget period.
     *
     * @param AvailableBudget $availableBudget Persisted available-budget record to remove.
     *
     * @return void No value; deletes the supplied model.
     */
    public function destroyAvailableBudget(AvailableBudget $availableBudget): void;

    /**
     * Find existing AB.
     *
     * @param TransactionCurrency $currency Currency whose ID identifies the budget record.
     * @param Carbon $start Exact start date, compared as YYYY-MM-DD.
     * @param Carbon $end Exact end date, compared as YYYY-MM-DD.
     *
     * @return AvailableBudget|null User’s available-budget record for that combination, or null when no record matches.
     */
    public function find(TransactionCurrency $currency, Carbon $start, Carbon $end): ?AvailableBudget;

    /**
     * Resolve an available-budget ID among the repository user’s records.
     *
     * @param int $id Database ID of the available-budget record.
     *
     * @return AvailableBudget|null Matching user-owned record, or null if no such record exists.
     */
    public function findById(int $id): ?AvailableBudget;

    /**
     * Find existing ABs in this exact time range.
     *
     * @param TransactionCurrency $currency Currency whose available-budget records to query.
     * @param Carbon $start Inclusive lower bound for either period boundary.
     * @param Carbon $end Inclusive upper bound for either period boundary.
     *
     * @return Collection<int, AvailableBudget> User records in that currency whose start or end lies inside the interval; periods strictly enclosing it are not selected.
     */
    public function findInRange(TransactionCurrency $currency, Carbon $start, Carbon $end): Collection;

    /**
     * Return a list of all available budgets (in all currencies) (for the selected period).
     *
     * @param Carbon|null $start Exact opening date to match when both boundaries are given; null leaves all dates unfiltered.
     * @param Carbon|null $end Exact closing date to match when both boundaries are given; null leaves all dates unfiltered.
     *
     * @return Collection<int, AvailableBudget> User’s available-budget records, restricted to the exact period only when both dates are present.
     */
    public function get(?Carbon $start = null, ?Carbon $end = null): Collection;

    /**
     * Read the amount saved for an exact currency and period.
     *
     * @param TransactionCurrency $currency Currency of the amount to retrieve.
     * @param Carbon $start Exact opening date of the available-budget record.
     * @param Carbon $end Exact closing date of the available-budget record.
     *
     * @return string Stored decimal amount, or the string '0' if the record does not exist.
     */
    #[Deprecated]
    public function getAvailableBudget(TransactionCurrency $currency, Carbon $start, Carbon $end): string;

    /**
     * Returns all available budget objects.
     *
     * @param TransactionCurrency $currency Currency whose ID is used to filter periods.
     *
     * @return Collection<int, AvailableBudget> All user periods in that currency, independent of their dates.
     */
    public function getAvailableBudgetsByCurrency(TransactionCurrency $currency): Collection;

    /**
     * Returns all available budget objects.
     *
     * @param Carbon|null $start Earliest permitted period start; null does not restrict the start.
     * @param Carbon|null $end Latest permitted period end; null does not restrict the end.
     *
     * @return Collection<int, AvailableBudget> User records whose dates satisfy the supplied inclusive bounds, across all currencies.
     */
    public function getAvailableBudgetsByDate(?Carbon $start, ?Carbon $end): Collection;

    /**
     * Find all currencies’ available-budget records for an exact period.
     *
     * @param Carbon $start Exact opening date, compared as YYYY-MM-DD.
     * @param Carbon $end Exact closing date, compared as YYYY-MM-DD.
     *
     * @return Collection<int, AvailableBudget> User period records with both dates matching.
     */
    public function getAvailableBudgetsByExactDate(Carbon $start, Carbon $end): Collection;

    /**
     * Sum the available-budget amounts for the exact period, grouping by reporting currency.
     *
     * @param Carbon $start Exact period start date.
     * @param Carbon $end Exact period end date.
     *
     * @return array<int, string> Decimal totals keyed by currency ID; when enabled, non-primary amounts are taken from native_amount and merged into the primary currency.
     */
    public function getAvailableBudgetWithCurrency(Carbon $start, Carbon $end): array;

    /**
     * Get by transaction currency and date. Should always result in one entry or NULL.
     *
     * @param Carbon $start Exact period start date.
     * @param Carbon $end Exact period end date.
     * @param TransactionCurrency $currency Currency of the available-budget record.
     *
     * @return AvailableBudget|null Matching record owned by the repository user, or null if the exact combination is not present.
     */
    public function getByCurrencyDate(Carbon $start, Carbon $end, TransactionCurrency $currency): ?AvailableBudget;

    /**
     * Rebuild an available-budget amount from overlapping budget limits in the same currency.
     *
     * @param AvailableBudget $availableBudget Available-budget record supplying the calculation dates and currency.
     *
     * @return void No value; saves the calculated amount or deletes the record when the total is zero.
     */
    public function recalculateAmount(AvailableBudget $availableBudget): void;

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
    #[Deprecated]
    public function setAvailableBudget(TransactionCurrency $currency, Carbon $start, Carbon $end, string $amount): AvailableBudget;

    /**
     * Insert an available-budget period for the repository user and their administration.
     *
     * @param array{start: Carbon, end: Carbon, currency_id: int|string, amount: string} $data Period boundaries, transaction currency ID and decimal amount; the dates are normalized to the start and end of their days.
     *
     * @return AvailableBudget|null Newly persisted available-budget period.
     */
    public function store(array $data): ?AvailableBudget;

    /**
     * Apply an amount-only update to an available-budget record.
     *
     * @param AvailableBudget $availableBudget Persisted available-budget record to save.
     * @param array{amount?: string, ...} $data New decimal amount if supplied; other keys are ignored.
     *
     * @return AvailableBudget Same available-budget record after saving.
     */
    public function update(AvailableBudget $availableBudget, array $data): AvailableBudget;

    /**
     * Apply supplied period, currency or amount changes to an available-budget record.
     *
     * @param AvailableBudget $availableBudget Persisted available-budget record to update.
     * @param array<string, mixed> $data Optional start and end Carbon dates, currency_id and decimal amount; omitted keys leave their fields unchanged.
     *
     * @return AvailableBudget Same available-budget record after applying the changes.
     */
    public function updateAvailableBudget(AvailableBudget $availableBudget, array $data): AvailableBudget;
}
