<?php

/**
 * OperationsRepositoryInterface.php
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
use FireflyIII\Models\Budget;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface OperationsRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface OperationsRepositoryInterface
{
    /**
     * A method that returns the amount of money budgeted per day for this budget,
     * on average.
     *
     * @param Budget $budget Budget.
     *
     * @return string The resulting string.
     */
    public function budgetedPerDay(Budget $budget): string;

    /**
     * Collect expenses.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection|null $accounts Accounts.
     * @param Collection|null $budgets Budgets.
     * @param TransactionCurrency|null $currency Currency.
     *
     * @return array The expenses.
     */
    public function collectExpenses(
        Carbon $start,
        Carbon $end,
        ?Collection $accounts = null,
        ?Collection $budgets = null,
        ?TransactionCurrency $currency = null
    ): array;

    /**
     * Get budget period report.
     *
     * @param Collection $budgets Budgets.
     * @param Collection $accounts Accounts.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The budget period report.
     */
    #[Deprecated]
    public function getBudgetPeriodReport(Collection $budgets, Collection $accounts, Carbon $start, Carbon $end): array;

    /**
     * This method returns a list of all the withdrawal transaction journals (as arrays) set in that period
     * which have the specified budget set to them. It's grouped per currency, with as few details in the array
     * as possible. Amounts are always negative.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection|null $accounts Accounts.
     * @param Collection|null $budgets Budgets.
     *
     * @return array The expenses.
     */
    public function listExpenses(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $budgets = null): array;

    /**
     * Sum collected expenses.
     *
     * @param array $expenses Expenses.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param TransactionCurrency $transactionCurrency Transaction currency.
     * @param bool $convertToPrimary Convert to primary.
     *
     * @return array The resulting array.
     */
    public function sumCollectedExpenses(
        array $expenses,
        Carbon $start,
        Carbon $end,
        TransactionCurrency $transactionCurrency,
        bool $convertToPrimary = false
    ): array;

    /**
     * Sum collected expenses by budget.
     *
     * @param array $expenses Expenses.
     * @param Budget $budget Budget.
     * @param bool $convertToPrimary Convert to primary.
     *
     * @return array The resulting array.
     */
    public function sumCollectedExpensesByBudget(array $expenses, Budget $budget, bool $convertToPrimary = false): array;

    /**
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection|null $accounts Accounts.
     * @param Collection|null $budgets Budgets.
     * @param TransactionCurrency|null $currency Currency.
     * @param bool $convertToPrimary Convert to primary.
     *
     * @return array The resulting array.
     */
    public function sumExpenses(
        Carbon $start,
        Carbon $end,
        ?Collection $accounts = null,
        ?Collection $budgets = null,
        ?TransactionCurrency $currency = null,
        bool $convertToPrimary = false
    ): array;
}
