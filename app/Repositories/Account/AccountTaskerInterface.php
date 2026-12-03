<?php

/**
 * AccountTaskerInterface.php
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
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface AccountTaskerInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface AccountTaskerInterface
{
    /**
     * Compare account balances immediately before the period and at the end of its final day.
     *
     * @param Collection<int, Account> $accounts Accounts to include in the balance report.
     * @param Carbon $start First report day; the opening snapshot is taken at the end of the previous day.
     * @param Carbon $end Final report day; the method adjusts this Carbon instance to the end of that day.
     *
     * @return array Report with accounts keyed by account ID, and sums keyed by currency ID containing opening balance, closing balance and difference.
     */
    public function getAccountReport(Collection $accounts, Carbon $start, Carbon $end): array;

    /**
     * Report withdrawals and outgoing transfers from the selected accounts to accounts outside the selection.
     *
     * @param Carbon $start Lower bound of the reporting range.
     * @param Carbon $end Upper bound of the reporting range.
     * @param Collection<int, Account> $accounts Source accounts to include and to exclude as destinations.
     *
     * @return array Spending report with destination-account rows sorted by amount and aggregate totals by currency.
     */
    public function getExpenseReport(Carbon $start, Carbon $end, Collection $accounts): array;

    /**
     * Report deposits and incoming transfers into the selected accounts from accounts outside the selection.
     *
     * @param Carbon $start Lower bound of the reporting range.
     * @param Carbon $end Upper bound of the reporting range.
     * @param Collection<int, Account> $accounts Destination accounts to include and to exclude as sources.
     *
     * @return array Income report with source-account rows and aggregate totals by currency.
     */
    public function getIncomeReport(Carbon $start, Carbon $end, Collection $accounts): array;
}
