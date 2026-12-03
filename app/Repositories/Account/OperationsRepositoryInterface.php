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

namespace FireflyIII\Repositories\Account;

use Carbon\Carbon;
use FireflyIII\Enums\UserRoleEnum;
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
     * This method returns a list of all the withdrawal transaction journals (as arrays) set in that period
     * which have the specified accounts. It's grouped per currency, with as few details in the array
     * as possible. Amounts are always negative.
     *
     * @param Carbon $start Start of the withdrawal query range.
     * @param Carbon $end End of the withdrawal query range.
     * @param Collection<int, Account> $accounts Accounts passed to the collector’s two-sided account filter.
     *
     * @return array Currency-ID keyed groups containing currency details and journal-ID keyed withdrawal rows with negative amounts and account, budget, category and tag information.
     */
    public function listExpenses(Carbon $start, Carbon $end, Collection $accounts): array;

    /**
     * This method returns a list of all the deposit transaction journals (as arrays) set in that period
     * which have the specified accounts. It's grouped per currency, with as few details in the array
     * as possible. Amounts are always positive.
     *
     * @param Carbon $start Start of the deposit query range.
     * @param Carbon $end End of the deposit query range.
     * @param Collection<int, Account> $accounts Accounts passed to the collector’s two-sided account filter; the current implementation requires a collection despite the nullable signature.
     *
     * @return array Currency-ID keyed groups containing currency details and journal-ID keyed deposit rows with positive amounts and account, budget, category and tag information.
     */
    public function listIncome(Carbon $start, Carbon $end, ?Collection $accounts = null): array;

    /**
     * Sum of withdrawal journals in period for a set of accounts, grouped per currency. Amounts are always negative.
     *
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     *
     * @param Carbon $start First day to include, adjusted to its start.
     * @param Carbon $end Last day to include, adjusted to its end.
     * @param Collection<int, Account>|null $accounts Source accounts to restrict withdrawals to; null does not restrict the source.
     * @param Collection<int, Account>|null $expense Expense destination accounts to include; null does not restrict the destination.
     * @param TransactionCurrency|null $currency Currency to match against the main or foreign currency, or null to include all currencies.
     *
     * @return array Currency-ID keyed totals of negative withdrawal amounts with currency metadata.
     */
    public function sumExpenses(
        Carbon $start,
        Carbon $end,
        ?Collection $accounts = null,
        ?Collection $expense = null,
        ?TransactionCurrency $currency = null
    ): array;

    /**
     * Sum of withdrawal journals in period for a set of accounts, grouped per destination / currency. Amounts are
     * always negative.
     *
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     *
     * @param Carbon $start First day to include, adjusted to its start.
     * @param Carbon $end Last day to include, adjusted to its end.
     * @param Collection<int, Account>|null $accounts Source accounts to include, or null for unrestricted sources.
     * @param Collection<int, Account>|null $expense Expense destination accounts to include, or null for unrestricted destinations.
     * @param TransactionCurrency|null $currency Currency to match against the main or foreign currency, or null for all currencies.
     *
     * @return array Negative totals grouped by expense destination account and currency, with account names and currency details.
     */
    public function sumExpensesByDestination(
        Carbon $start,
        Carbon $end,
        ?Collection $accounts = null,
        ?Collection $expense = null,
        ?TransactionCurrency $currency = null
    ): array;

    /**
     * Sum of withdrawal journals in period for a set of accounts, grouped per source / currency. Amounts are always
     * negative.
     *
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     *
     * @param Carbon $start First day to include, adjusted to its start.
     * @param Carbon $end Last day to include, adjusted to its end.
     * @param Collection<int, Account>|null $accounts Source accounts to include, or null for unrestricted sources.
     * @param Collection<int, Account>|null $expense Expense destination accounts to include, or null for unrestricted destinations.
     * @param TransactionCurrency|null $currency Currency to match against the main or foreign currency, or null for all currencies.
     *
     * @return array Negative totals grouped by source account and currency, with account names and currency details.
     */
    public function sumExpensesBySource(
        Carbon $start,
        Carbon $end,
        ?Collection $accounts = null,
        ?Collection $expense = null,
        ?TransactionCurrency $currency = null
    ): array;

    /**
     * Sum of income journals in period for a set of accounts, grouped per currency. Amounts are always positive.
     *
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     *
     * @param Carbon $start First day to include, adjusted to its start.
     * @param Carbon $end Last day to include, adjusted to its end.
     * @param Collection<int, Account>|null $accounts Destination accounts to include, or null for unrestricted destinations.
     * @param Collection<int, Account>|null $revenue Revenue source accounts to include, or null for unrestricted sources.
     * @param TransactionCurrency|null $currency Currency to match against the main or foreign currency, or null for all currencies.
     *
     * @return array Currency-ID keyed totals of positive deposit amounts with currency metadata.
     */
    public function sumIncome(
        Carbon $start,
        Carbon $end,
        ?Collection $accounts = null,
        ?Collection $revenue = null,
        ?TransactionCurrency $currency = null
    ): array;

    /**
     * Sum of income journals in period for a set of accounts, grouped per destination + currency. Amounts are always
     * positive.
     *
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     *
     * @param Carbon $start First day to include, adjusted to its start.
     * @param Carbon $end Last day to include, adjusted to its end.
     * @param Collection<int, Account>|null $accounts Destination accounts to include, or null for unrestricted destinations.
     * @param Collection<int, Account>|null $revenue Revenue source accounts to include, or null for unrestricted sources.
     * @param TransactionCurrency|null $currency Currency to match against the main or foreign currency, or null for all currencies.
     *
     * @return array Positive totals grouped by destination account and currency, with account names and currency details.
     */
    public function sumIncomeByDestination(
        Carbon $start,
        Carbon $end,
        ?Collection $accounts = null,
        ?Collection $revenue = null,
        ?TransactionCurrency $currency = null
    ): array;

    /**
     * Sum of income journals in period for a set of accounts, grouped per source + currency. Amounts are always
     * positive.
     *
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     *
     * @param Carbon $start First day to include, adjusted to its start.
     * @param Carbon $end Last day to include, adjusted to its end.
     * @param Collection<int, Account>|null $accounts Destination accounts to include, or null for unrestricted destinations.
     * @param Collection<int, Account>|null $revenue Revenue source accounts to include, or null for unrestricted sources.
     * @param TransactionCurrency|null $currency Currency to match against the main or foreign currency, or null for all currencies.
     *
     * @return array Positive totals grouped by revenue source account and currency, with account names and currency details.
     */
    public function sumIncomeBySource(
        Carbon $start,
        Carbon $end,
        ?Collection $accounts = null,
        ?Collection $revenue = null,
        ?TransactionCurrency $currency = null
    ): array;

    /**
     * Sum of transfers in period for a set of accounts, grouped per currency. Amounts are always positive.
     *
     * @param Carbon $start First day to include, adjusted to its start.
     * @param Carbon $end Last day to include, adjusted to its end.
     * @param Collection<int, Account>|null $accounts Accounts to match on either side of the main-currency lookup; null omits that filter.
     * @param TransactionCurrency|null $currency Currency to match against main or foreign currency, or null to leave the currency unrestricted.
     *
     * @return array List of account/currency rows containing deposit-side in, withdrawal-side out, net difference and float versions of those amounts.
     */
    public function sumTransfers(Carbon $start, Carbon $end, ?Collection $accounts = null, ?TransactionCurrency $currency = null): array;
}
