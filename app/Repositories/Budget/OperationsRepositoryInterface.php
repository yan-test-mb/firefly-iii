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
     * @param Budget $budget Budget whose limits supply amounts and date spans.
     *
     * @return string Decimal average of the daily amounts, using a day span of at least one for each limit; '0' if there are no limits.
     */
    public function budgetedPerDay(Budget $budget): string;

    /**
     * Extract budgeted withdrawal journals matching the supplied dates, accounts, budgets and normal currency.
     *
     * @param Carbon $start Start of the withdrawal date range.
     * @param Carbon $end End of the withdrawal date range.
     * @param Collection<int, Account>|null $accounts Accounts to match on either side, or null to leave account selection unrestricted.
     * @param Collection<int, Budget>|null $budgets Budgets to include; null loads active user budgets and an empty selection applies no budget filter.
     * @param TransactionCurrency|null $currency Main transaction currency to require, or null for no currency filter.
     *
     * @return array Extracted withdrawal journal arrays with the amounts, dates and budget fields required for later aggregation.
     */
    public function collectExpenses(
        Carbon $start,
        Carbon $end,
        ?Collection $accounts = null,
        ?Collection $budgets = null,
        ?TransactionCurrency $currency = null
    ): array;

    /**
     * Aggregate selected budgets’ withdrawals into date buckets for each budget and currency.
     *
     * @param Collection<int, Budget> $budgets Budgets whose withdrawals to include.
     * @param Collection<int, Account> $accounts Accounts to select in the journal query.
     * @param Carbon $start Start of the report range, used in choosing the date-bucket format.
     * @param Carbon $end End of the report range, used in choosing the date-bucket format.
     *
     * @return array Budget-and-currency keyed rows with budget and currency details and withdrawal amounts by formatted date.
     */
    #[Deprecated]
    public function getBudgetPeriodReport(Collection $budgets, Collection $accounts, Carbon $start, Carbon $end): array;

    /**
     * This method returns a list of all the withdrawal transaction journals (as arrays) set in that period
     * which have the specified budget set to them. It's grouped per currency, with as few details in the array
     * as possible. Amounts are always negative.
     *
     * @param Carbon $start Start of the date range passed to the journal collector.
     * @param Carbon $end End of the date range passed to the journal collector.
     * @param Collection<int, Account>|null $accounts Accounts to match on either side, or null to omit the account filter.
     * @param Collection<int, Budget>|null $budgets Budgets to select, or null to use active user budgets.
     *
     * @return array Currency-ID keyed groups containing budget-ID keyed groups and journal-ID keyed rows with amount, account, date and category details.
     */
    public function listExpenses(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $budgets = null): array;

    /**
     * Total pre-collected withdrawals for a date interval and main currency.
     *
     * @param array<int, array<string, mixed>> $expenses Extracted journal rows with date, currency_id and amounts, as returned by collectExpenses().
     * @param Carbon $start Earliest included journal timestamp.
     * @param Carbon $end Latest included journal timestamp.
     * @param TransactionCurrency $transactionCurrency Main currency the journal must already have before any conversion.
     * @param bool $convertToPrimary Whether to report using the user’s primary-currency amounts where applicable.
     *
     * @return array Currency-ID keyed negative totals for qualifying journals, with currency metadata.
     */
    public function sumCollectedExpenses(
        array $expenses,
        Carbon $start,
        Carbon $end,
        TransactionCurrency $transactionCurrency,
        bool $convertToPrimary = false
    ): array;

    /**
     * Total pre-collected withdrawals assigned to a particular budget.
     *
     * @param array<int, array<string, mixed>> $expenses Extracted journal rows with budget_id, currency details and monetary amounts, as returned by collectExpenses().
     * @param Budget $budget Budget whose ID must match the journal’s budget_id.
     * @param bool $convertToPrimary Whether to use the user’s primary-currency amounts where applicable.
     *
     * @return array Currency-ID keyed negative withdrawal totals for that budget, with currency metadata.
     */
    public function sumCollectedExpensesByBudget(array $expenses, Budget $budget, bool $convertToPrimary = false): array;

    /**
     * Total matching withdrawals by currency, with optional primary-currency conversion.
     *
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     *
     * @param Carbon $start First day to include, normalized to its start.
     * @param Carbon $end Last day to include, normalized to its end.
     * @param Collection<int, Account>|null $accounts Accounts to match on either side, or null to omit that filter.
     * @param Collection<int, Budget>|null $budgets Budgets to include; null loads active user budgets and an empty selection applies no budget filter.
     * @param TransactionCurrency|null $currency Main transaction currency to require, or null for unrestricted currency.
     * @param bool $convertToPrimary Whether to use primary-currency amounts in the aggregate where applicable.
     *
     * @return array Currency-ID keyed negative totals with currency metadata for the selected journals.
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
