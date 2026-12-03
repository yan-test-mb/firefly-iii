<?php

/**
 * NoBudgetRepositoryInterface.php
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
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface NoBudgetRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface NoBudgetRepositoryInterface
{
    /**
     * Collect withdrawal journals that are not assigned to a budget.
     *
     * @param Carbon $start Start of the journal date range.
     * @param Carbon $end End of the journal date range.
     * @param Collection<int, Account>|null $accounts Accounts to match on either side; null or an empty collection leaves account selection unrestricted.
     * @param TransactionCurrency|null $currency Currency passed to the journal collector, or null to leave currency unrestricted.
     *
     * @return array Extracted unbudgeted journal arrays containing amounts, dates and budget information.
     */
    public function collectExpenses(Carbon $start, Carbon $end, ?Collection $accounts = null, ?TransactionCurrency $currency = null): array;

    /**
     * Group withdrawals without a budget by currency and a display date bucket.
     *
     * @param Collection<int, Account> $accounts Accounts whose withdrawal journals to include.
     * @param Carbon $start Start of the query range, also used to select the date-bucket format.
     * @param Carbon $end End of the query range, also used to select the date-bucket format.
     *
     * @return array Currency-ID keyed no-budget report rows with currency metadata and signed withdrawal amounts accumulated by formatted date.
     */
    #[Deprecated]
    public function getNoBudgetPeriodReport(Collection $accounts, Carbon $start, Carbon $end): array;

    /**
     * Total withdrawals without a budget for the date range.
     *
     * @param Carbon $start Start of the journal date range.
     * @param Carbon $end End of the journal date range.
     * @param Collection<int, Account>|null $accounts Accounts to match on either side; null or empty omits that filter.
     * @param TransactionCurrency|null $currency Currency to pass to the journal collector, or null to omit the filter.
     *
     * @return array Currency-ID keyed withdrawal totals with currency metadata for unbudgeted journals.
     */
    public function sumExpenses(Carbon $start, Carbon $end, ?Collection $accounts = null, ?TransactionCurrency $currency = null): array;
}
