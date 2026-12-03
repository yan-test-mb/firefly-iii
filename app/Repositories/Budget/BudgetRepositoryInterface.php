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
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The resulting array.
     */
    public function budgetedInPeriod(Carbon $start, Carbon $end): array;

    /**
     * Returns the amount that is budgeted in a period.
     *
     * @param Budget $budget Budget.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The resulting array.
     */
    public function budgetedInPeriodForBudget(Budget $budget, Carbon $start, Carbon $end): array;

    /**
     * Budget ends with.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The resulting Collection.
     */
    public function budgetEndsWith(string $query, int $limit): Collection;

    /**
     * Budget starts with.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The resulting Collection.
     */
    public function budgetStartsWith(string $query, int $limit): Collection;

    /**
     * Cleanup budgets.
     *
     * @return bool True on success, false otherwise.
     */
    public function cleanupBudgets(): bool;

    /**
     * Destroy.
     *
     * @param Budget $budget Budget.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroy(Budget $budget): bool;

    /**
     * Destroy all budgets.
     *
     * @return void Nothing is returned.
     */
    public function destroyAll(): void;

    /**
     * Destroy auto budget.
     *
     * @param Budget $budget Budget.
     *
     * @return void Nothing is returned.
     */
    public function destroyAutoBudget(Budget $budget): void;

    /**
     * Find.
     *
     * @param int|null $budgetId Budget ID.
     *
     * @return Budget|null The resulting Budget, or null when there is none.
     */
    public function find(?int $budgetId = null): ?Budget;

    /**
     * Find budget.
     *
     * @param int|null $budgetId Budget ID.
     * @param string|null $budgetName Budget name.
     *
     * @return Budget|null The budget, or null when there is none.
     */
    public function findBudget(?int $budgetId, ?string $budgetName): ?Budget;

    /**
     * Find budget by name.
     *
     * @param string|null $name Name.
     *
     * @return Budget|null The Budget by name, or null when there is none.
     */
    public function findByName(?string $name): ?Budget;

    /**
     * This method returns the oldest journal or transaction date known to this budget.
     * Will cache result.
     *
     * @param Budget $budget Budget.
     *
     * @return Carbon|null The use date, or null when there is none.
     */
    public function firstUseDate(Budget $budget): ?Carbon;

    /**
     * Get active budgets.
     *
     * @return Collection The active budgets.
     */
    public function getActiveBudgets(): Collection;

    /**
     * Get attachments.
     *
     * @param Budget $budget Budget.
     *
     * @return Collection The attachments.
     */
    public function getAttachments(Budget $budget): Collection;

    /**
     * Get auto budget.
     *
     * @param Budget $budget Budget.
     *
     * @return AutoBudget|null The auto budget, or null when there is none.
     */
    public function getAutoBudget(Budget $budget): ?AutoBudget;

    /**
     * Get budgets.
     *
     * @return Collection The budgets.
     */
    public function getBudgets(): Collection;

    /**
     * Get all budgets with these ID's.
     *
     * @param array $budgetIds Budget ids.
     *
     * @return Collection The Collection by ids.
     */
    public function getByIds(array $budgetIds): Collection;

    /**
     * Get inactive budgets.
     *
     * @return Collection The inactive budgets.
     */
    public function getInactiveBudgets(): Collection;

    /**
     * Get max order.
     *
     * @return int The max order.
     */
    public function getMaxOrder(): int;

    /**
     * Get note text.
     *
     * @param Budget $budget Budget.
     *
     * @return string|null The note text, or null when there is none.
     */
    public function getNoteText(Budget $budget): ?string;

    /**
     * Search budget.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The budget.
     */
    public function searchBudget(string $query, int $limit): Collection;

    /**
     * Set budget order.
     *
     * @param Budget $budget Budget.
     * @param int $order Order.
     *
     * @return void Nothing is returned.
     */
    public function setBudgetOrder(Budget $budget, int $order): void;

    /**
     * Used in the v2 API to calculate the amount of money spent in all active budgets.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The resulting array.
     */
    public function spentInPeriod(Carbon $start, Carbon $end): array;

    /**
     * Used in the v2 API to calculate the amount of money spent in a single budget..
     *
     * @param Budget $budget Budget.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The resulting array.
     */
    public function spentInPeriodForBudget(Budget $budget, Carbon $start, Carbon $end): array;

    /**
     * @throws FireflyException
     *
     * @param array $data Data.
     *
     * @return Budget The resulting Budget.
     */
    public function store(array $data): Budget;

    /**
     * Update.
     *
     * @param Budget $budget Budget.
     * @param array $data Data.
     *
     * @return Budget The resulting Budget.
     */
    public function update(Budget $budget, array $data): Budget;
}
