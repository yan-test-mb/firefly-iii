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
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param TransactionCurrency $currency Currency.
     * @param Collection|null $budgets Budgets.
     *
     * @return string The resulting string.
     */
    public function budgeted(Carbon $start, Carbon $end, TransactionCurrency $currency, ?Collection $budgets = null): string;

    /**
     * Destroy all budget limits.
     *
     * @return void Nothing is returned.
     */
    public function destroyAll(): void;

    /**
     * Destroy a budget limit.
     *
     * @param BudgetLimit $budgetLimit Budget limit.
     *
     * @return void Nothing is returned.
     */
    public function destroyBudgetLimit(BudgetLimit $budgetLimit): void;

    /**
     * Find.
     *
     * @param Budget $budget Budget.
     * @param TransactionCurrency $currency Currency.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return BudgetLimit|null The resulting BudgetLimit, or null when there is none.
     */
    public function find(Budget $budget, TransactionCurrency $currency, Carbon $start, Carbon $end): ?BudgetLimit;

    /**
     * TODO this method is not multi currency aware.
     *
     * @param Carbon|null $start Start.
     * @param Carbon|null $end End.
     *
     * @return Collection The Collection all budget limits.
     */
    public function getAllBudgetLimits(?Carbon $start = null, ?Carbon $end = null): Collection;

    /**
     * Get all budget limits by currency.
     *
     * @param TransactionCurrency $currency Currency.
     * @param Carbon|null $start Start.
     * @param Carbon|null $end End.
     *
     * @return Collection The Collection all budget limits by currency.
     */
    public function getAllBudgetLimitsByCurrency(TransactionCurrency $currency, ?Carbon $start = null, ?Carbon $end = null): Collection;

    /**
     * Get budget limits.
     *
     * @param Budget $budget Budget.
     * @param Carbon|null $start Start.
     * @param Carbon|null $end End.
     *
     * @return Collection The budget limits.
     */
    public function getBudgetLimits(Budget $budget, ?Carbon $start = null, ?Carbon $end = null): Collection;

    /**
     * Get daily amount.
     *
     * @param BudgetLimit $budgetLimit Budget limit.
     *
     * @return string The daily amount.
     */
    public function getDailyAmount(BudgetLimit $budgetLimit): string;

    /**
     * Get note text.
     *
     * @param BudgetLimit $budgetLimit Budget limit.
     *
     * @return string The note text.
     */
    public function getNoteText(BudgetLimit $budgetLimit): string;

    /**
     * Set note text.
     *
     * @param BudgetLimit $budgetLimit Budget limit.
     * @param string $text Text.
     *
     * @return void Nothing is returned.
     */
    public function setNoteText(BudgetLimit $budgetLimit, string $text): void;

    /**
     * Store.
     *
     * @param array $data Data.
     *
     * @return BudgetLimit The resulting BudgetLimit.
     */
    public function store(array $data): BudgetLimit;

    /**
     * Update.
     *
     * @param BudgetLimit $budgetLimit Budget limit.
     * @param array $data Data.
     *
     * @return BudgetLimit The resulting BudgetLimit.
     */
    public function update(BudgetLimit $budgetLimit, array $data): BudgetLimit;

    // public function updateLimitAmount(Budget $budget, Carbon $start, Carbon $end, string $amount): ?BudgetLimit;
}
