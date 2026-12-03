<?php

/**
 * BudgetRepositoryInterface.php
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
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\AutoBudget;
use FireflyIII\Models\Budget;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface BudgetRepositoryInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface BudgetRepositoryInterface
{
    /**
     * Returns the amount that is budgeted in a period.
     *
     * @param Carbon $start First day of the inclusive budget interval.
     * @param Carbon $end Last day of the inclusive budget interval and the date used to resolve exchange rates.
     *
     * @return array Currency-code keyed totals with currency and primary-currency metadata, allocated amount and converted amount.
     */
    public function budgetedInPeriod(Carbon $start, Carbon $end): array;

    /**
     * Returns the amount that is budgeted in a period.
     *
     * @param Budget $budget Budget whose limits to total.
     * @param Carbon $start First day to include in the budget interval.
     * @param Carbon $end Last day to include in the budget interval.
     *
     * @return array Currency-ID keyed allocations with currency metadata and a decimal sum for the applicable portion of the limits.
     */
    public function budgetedInPeriodForBudget(Budget $budget, Carbon $start, Carbon $end): array;

    /**
     * Find active budgets whose names match a suffix.
     *
     * @param string $query Suffix to compare with a SQL LIKE pattern; empty matches all active budgets.
     * @param int $limit Maximum number of matching budgets to fetch.
     *
     * @return Collection<int, Budget> Matching active user budgets in display order, then by name.
     */
    public function budgetEndsWith(string $query, int $limit): Collection;

    /**
     * Find active budgets whose names match a prefix.
     *
     * @param string $query Prefix to compare with a SQL LIKE pattern; empty matches all active budgets.
     * @param int $limit Maximum number of matching budgets to fetch.
     *
     * @return Collection<int, Budget> Matching active user budgets in display order, then by name.
     */
    public function budgetStartsWith(string $query, int $limit): Collection;

    /**
     * Remove zero-amount limits and normalize the repository user’s budget display order.
     *
     * @return true True after cleanup; it does not use false to represent an error.
     */
    public function cleanupBudgets(): bool;

    /**
     * Remove a budget with the budget destruction service.
     *
     * @param Budget $budget Persisted budget to remove.
     *
     * @return true True when the service finishes; failures can throw instead of returning false.
     */
    public function destroy(Budget $budget): bool;

    /**
     * Destroy all budgets.
     *
     * @return void No value; removes the matching references and budget records.
     */
    public function destroyAll(): void;

    /**
     * Delete all automatic allocation records for one budget.
     *
     * @param Budget $budget Budget whose auto-budget rules to remove.
     *
     * @return void No value; deletes the associated AutoBudget models.
     */
    public function destroyAutoBudget(Budget $budget): void;

    /**
     * Resolve a budget ID within the repository user’s budgets.
     *
     * @param int|null $budgetId Budget ID to look up, or null when no ID was supplied.
     *
     * @return Budget|null Matching user-owned budget, or null when the ID is absent or does not match.
     */
    public function find(?int $budgetId = null): ?Budget;

    /**
     * Resolve a budget by ID, falling back to a search by name.
     *
     * @param int|null $budgetId Preferred budget ID, or null when there is no ID to match.
     * @param string|null $budgetName Name fragment to search if the ID fails; null or empty skips the fallback.
     *
     * @return Budget|null Budget resolved by ID or by the first matching name, otherwise null.
     */
    public function findBudget(?int $budgetId, ?string $budgetName): ?Budget;

    /**
     * Find budget by name.
     *
     * @param string|null $name Search fragment wrapped in wildcards, or null to skip the lookup.
     *
     * @return Budget|null First matching budget, or null when the input is null or the search finds nothing.
     */
    public function findByName(?string $name): ?Budget;

    /**
     * This method returns the oldest journal or transaction date known to this budget.
     * Will cache result.
     *
     * @param Budget $budget Budget whose journal dates should be inspected.
     *
     * @return Carbon|null Earliest linked journal date as Carbon, or null if the budget has not been used.
     */
    public function firstUseDate(Budget $budget): ?Carbon;

    /**
     * List the repository user’s active budgets.
     *
     * @return Collection<int, Budget> Active user budgets in display order, breaking ties by name.
     */
    public function getActiveBudgets(): Collection;

    /**
     * Read a budget’s attachment records for display.
     *
     * @param Budget $budget Budget whose files are queried through the polymorphic relationship.
     *
     * @return Collection<int, Attachment> Budget attachments with upload-file existence and note text added.
     */
    public function getAttachments(Budget $budget): Collection;

    /**
     * Resolve the first automatic allocation rule associated with a budget.
     *
     * @param Budget $budget Budget whose automatic allocation records should be searched.
     *
     * @return AutoBudget|null First AutoBudget configuration, or null if none is attached.
     */
    public function getAutoBudget(Budget $budget): ?AutoBudget;

    /**
     * List all budgets for the repository user or, when no user is set, the financial administration.
     *
     * @return Collection<int, Budget> Active and inactive budgets for the selected scope, ordered by display position and name.
     */
    public function getBudgets(): Collection;

    /**
     * Get all budgets with these ID's.
     *
     * @param list<int> $budgetIds Database IDs of budgets to include; an empty list matches none.
     *
     * @return Collection<int, Budget> User-owned budgets with IDs in the input list.
     */
    public function getByIds(array $budgetIds): Collection;

    /**
     * List budgets marked inactive by the repository user.
     *
     * @return Collection<int, Budget> Inactive user budgets in display order, breaking ties by name.
     */
    public function getInactiveBudgets(): Collection;

    /**
     * Find the largest display position among the repository user’s budgets.
     *
     * @return int Highest stored order or zero if no budget contributes a value.
     */
    public function getMaxOrder(): int;

    /**
     * Read the budget’s first associated note.
     *
     * @param Budget $budget Budget whose notes relationship to query.
     *
     * @return string|null First note’s text, or null if no note is attached.
     */
    public function getNoteText(Budget $budget): ?string;

    /**
     * Find active budgets by a fragment of their name.
     *
     * @param string $query Text to match anywhere in the budget name; empty requests all active budgets.
     * @param int $limit Maximum number of budgets to return.
     *
     * @return Collection<int, Budget> Matching active user budgets in display order, then by name.
     */
    public function searchBudget(string $query, int $limit): Collection;

    /**
     * Set the budget’s display position without firing model events.
     *
     * @param Budget $budget Budget whose order will be changed.
     * @param int $order Display order value to save.
     *
     * @return void No value; quietly saves the new position on the budget.
     */
    public function setBudgetOrder(Budget $budget, int $order): void;

    /**
     * Used in the v2 API to calculate the amount of money spent in all active budgets.
     *
     * @param Carbon $start First day to include, normalized to the start of the day.
     * @param Carbon $end Last day to include, normalized to the end of the day.
     *
     * @return array Currency-ID keyed negative withdrawal totals with currency metadata, including foreign amounts where present.
     */
    public function spentInPeriod(Carbon $start, Carbon $end): array;

    /**
     * Used in the v2 API to calculate the amount of money spent in a single budget..
     *
     * @param Budget $budget Budget whose linked withdrawal journals to collect.
     * @param Carbon $start First day to include, normalized to the start of the day.
     * @param Carbon $end Last day to include, normalized to the end of the day.
     *
     * @return array Currency-ID keyed negative withdrawal totals for that budget, with currency metadata.
     */
    public function spentInPeriodForBudget(Budget $budget, Carbon $start, Carbon $end): array;

    /**
     * Create a budget, then create its automatic allocation and initial limit when configured.
     *
     * @throws FireflyException
     *
     * @param array<string, mixed> $data Required name; optional activity, notes and webhook flag; automatic budgets also use auto_budget_type, auto_budget_amount, auto_budget_period and currency ID or code.
     *
     * @return Budget Newly created user budget, optionally with an automatic budget rule and its current limit.
     */
    public function store(array $data): Budget;

    /**
     * Update a budget’s details and automatically adjust references to any renamed budget.
     *
     * @param Budget $budget Persisted budget to modify.
     * @param array<string, mixed> $data Optional name, active, notes and fire_webhooks values plus automatic-budget and currency fields passed to the auto-budget updater.
     *
     * @return Budget Saved budget after applying the supplied changes and updating its automatic allocation settings.
     */
    public function update(Budget $budget, array $data): Budget;
}
