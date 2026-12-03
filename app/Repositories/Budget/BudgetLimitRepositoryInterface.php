<?php

/**
 * BudgetLimitRepositoryInterface.php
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
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\Budget;
use FireflyIII\Models\BudgetLimit;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface BudgetLimitRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface BudgetLimitRepositoryInterface
{
    /**
     * Tells you which amount has been budgeted (for the given budgets)
     * in the selected query. Returns a positive amount as a string.
     *
     * @param Carbon $start First day of the inclusive allocation period.
     * @param Carbon $end Last day of the inclusive allocation period.
     * @param TransactionCurrency $currency Currency whose budget limits count toward the total.
     * @param Collection<int, Budget>|null $budgets Budgets to include; null or an empty collection includes all active user budgets.
     *
     * @return string Decimal budgeted total, using matching full-period limits and daily rates for other overlaps, adjusted for prior spending where applicable; '0' if nothing contributes.
     */
    public function budgeted(Carbon $start, Carbon $end, TransactionCurrency $currency, ?Collection $budgets = null): string;

    /**
     * Destroy all budget limits.
     *
     * @return void No value; deletes limits through each budget’s relationship without removing the budgets.
     */
    public function destroyAll(): void;

    /**
     * Destroy a budget limit.
     *
     * @param BudgetLimit $budgetLimit Limit to delete, supplying the owning budget and date range for the deletion event.
     *
     * @return void No value; deletes the record and dispatches the webhook sending request.
     */
    public function destroyBudgetLimit(BudgetLimit $budgetLimit): void;

    /**
     * Find a budget limit for an exact start, end and currency combination.
     *
     * @param Budget $budget Parent budget whose limits are searched.
     * @param TransactionCurrency $currency Currency whose ID identifies the limit.
     * @param Carbon $start Exact limit start date.
     * @param Carbon $end Exact limit end date.
     *
     * @return BudgetLimit|null Matching limit for that budget, or null if no limit matches all three fields.
     */
    public function find(Budget $budget, TransactionCurrency $currency, Carbon $start, Carbon $end): ?BudgetLimit;

    /**
     * TODO this method is not multi currency aware.
     *
     * @param Carbon|null $start Start bound; null omits it, and two bounds select overlapping limits.
     * @param Carbon|null $end End bound; null omits it, and two bounds select overlapping limits.
     *
     * @return Collection<int, BudgetLimit> User’s qualifying limits with their budgets loaded, without a currency filter.
     */
    public function getAllBudgetLimits(?Carbon $start = null, ?Carbon $end = null): Collection;

    /**
     * Read active user budget limits restricted to one currency.
     *
     * @param TransactionCurrency $currency Currency whose ID each returned limit must reference.
     * @param Carbon|null $start Optional start bound; used with the end bound to find overlapping limits.
     * @param Carbon|null $end Optional end bound; used with the start bound to find overlapping limits.
     *
     * @return Collection<int, BudgetLimit> Limits of active, non-deleted user budgets that match the currency and date criteria.
     */
    public function getAllBudgetLimitsByCurrency(TransactionCurrency $currency, ?Carbon $start = null, ?Carbon $end = null): Collection;

    /**
     * Read a single budget’s limits with currency information.
     *
     * @param Budget $budget Budget whose limit relationship to query.
     * @param Carbon|null $start Optional start bound; when both bounds are present, selects overlapping limits.
     * @param Carbon|null $end Optional end bound; when both bounds are present, selects overlapping limits.
     *
     * @return Collection<int, BudgetLimit> Matching limits for the budget, ordered by decreasing start date.
     */
    public function getBudgetLimits(Budget $budget, ?Carbon $start = null, ?Carbon $end = null): Collection;

    /**
     * Divide the limit amount by the number of calendar days in its inclusive date range.
     *
     * @param BudgetLimit $budgetLimit Budget limit supplying the amount and first and last dates.
     *
     * @return string Decimal amount per day to 12 fractional places.
     */
    public function getDailyAmount(BudgetLimit $budgetLimit): string;

    /**
     * Read the first note attached to a budget limit.
     *
     * @param BudgetLimit $budgetLimit Budget limit whose notes are queried.
     *
     * @return string Attached note text, or an empty string if there is no note.
     */
    public function getNoteText(BudgetLimit $budgetLimit): string;

    /**
     * Replace or delete the first note attached to a budget limit.
     *
     * @param BudgetLimit $budgetLimit Limit whose note will be changed.
     * @param string $text Replacement note, trimmed on save; an empty string deletes the note.
     *
     * @return void No value; creates, updates or deletes the associated note.
     */
    public function setNoteText(BudgetLimit $budgetLimit, string $text): void;

    /**
     * Create a limit for an owned budget and publish the creation event.
     *
     * @param array<string, mixed> $data Budget ID, start_date and end_date as Carbon dates, amount, optional currency ID or code, notes, generation flag, period and webhook preference.
     *
     * @return BudgetLimit Newly persisted budget limit; a missing budget or duplicate period and currency raises FireflyException.
     */
    public function store(array $data): BudgetLimit;

    /**
     * Apply supplied fields to an existing limit and dispatch the update events.
     *
     * @param BudgetLimit $budgetLimit Persisted budget limit to modify.
     * @param array<string, mixed> $data Optional amount, budget ID, start and end Carbon dates, currency ID or code, notes and webhook preference.
     *
     * @return BudgetLimit Same budget limit after updates and currency resolution.
     */
    public function update(BudgetLimit $budgetLimit, array $data): BudgetLimit;

    // public function updateLimitAmount(Budget $budget, Carbon $start, Carbon $end, string $amount): ?BudgetLimit;
}
