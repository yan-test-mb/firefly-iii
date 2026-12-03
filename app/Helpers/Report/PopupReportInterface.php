<?php

/**
 * PopupReportInterface.php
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

namespace FireflyIII\Helpers\Report;

use FireflyIII\Models\Account;
use FireflyIII\Models\Budget;
use FireflyIII\Models\Category;

/**
 * Interface PopupReportInterface.
 */
interface PopupReportInterface
{
    /**
     * Get balances for budget.
     *
     * @param Budget $budget Budget to filter transactions by.
     * @param Account $account Account whose transactions are collected.
     * @param array $attributes Report parameters containing 'startDate' and 'endDate' Carbon instances.
     *
     * @return array Extracted transaction journal arrays matching the account, budget, and date range.
     */
    public function balanceForBudget(Budget $budget, Account $account, array $attributes): array;

    /**
     * Get balances for transactions without a budget.
     *
     * @param Account $account Account whose unbudgeted withdrawal transactions are collected.
     * @param array $attributes Report parameters containing 'startDate', 'endDate', and optional 'currencyId'.
     *
     * @return array Extracted withdrawal journal arrays without a budget for the account and date range.
     */
    public function balanceForNoBudget(Account $account, array $attributes): array;

    /**
     * Group by budget.
     *
     * @param Budget $budget Budget to filter by; an unsaved or zero-ID budget selects unbudgeted withdrawals.
     * @param array $attributes Report parameters containing 'accounts', 'startDate', 'endDate', and optional 'currencyId'.
     *
     * @return array Extracted transaction journal arrays for the budget (or unbudgeted withdrawals) in the date range.
     */
    public function byBudget(Budget $budget, array $attributes): array;

    /**
     * Group by category.
     *
     * @param Category|null $category Category to filter by, or null to collect transactions without a category.
     * @param array $attributes Report parameters containing 'accounts', 'startDate', 'endDate', and optional 'currencyId'.
     *
     * @return array Extracted withdrawal, transfer, and deposit journal arrays for the category and date range.
     */
    public function byCategory(?Category $category, array $attributes): array;

    /**
     * Do something with expense. Sorry, I am not very inspirational here.
     *
     * @param Account $account Destination (expense) account to filter transactions by.
     * @param array $attributes Report parameters containing 'startDate', 'endDate', optional 'accounts' (source accounts), and optional 'currencyId'.
     *
     * @return array Extracted withdrawal and transfer journal arrays sent to the given destination account.
     */
    public function byExpenses(Account $account, array $attributes): array;

    /**
     * Do something with income. Sorry, I am not very inspirational here.
     *
     * @param Account $account Source (revenue) account to filter transactions by.
     * @param array $attributes Report parameters containing 'accounts' (destination accounts), 'startDate', and 'endDate'.
     *
     * @return array Extracted deposit and transfer journal arrays received from the given source account.
     */
    public function byIncome(Account $account, array $attributes): array;
}
