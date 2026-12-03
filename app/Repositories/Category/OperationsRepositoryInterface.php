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

namespace FireflyIII\Repositories\Category;

use Carbon\Carbon;
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\Category;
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
     * Collect expenses.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection|null $accounts Accounts.
     * @param Collection|null $categories Categories.
     *
     * @return array The expenses.
     */
    public function collectExpenses(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * Collect income.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection|null $accounts Accounts.
     * @param Collection|null $categories Categories.
     *
     * @return array The income.
     */
    public function collectIncome(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * Collect transfers.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection|null $accounts Accounts.
     * @param Collection|null $categories Categories.
     *
     * @return array The transfers.
     */
    public function collectTransfers(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * This method returns a list of all the withdrawal transaction journals (as arrays) set in that period
     * which have the specified category set to them. It's grouped per currency, with as few details in the array
     * as possible. Amounts are always negative.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection|null $accounts Accounts.
     * @param Collection|null $categories Categories.
     *
     * @return array The expenses.
     */
    public function listExpenses(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * This method returns a list of all the deposit transaction journals (as arrays) set in that period
     * which have the specified category set to them. It's grouped per currency, with as few details in the array
     * as possible. Amounts are always positive.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection|null $accounts Accounts.
     * @param Collection|null $categories Categories.
     *
     * @return array The income.
     */
    public function listIncome(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * This method returns a list of all the transfer transaction journals (as arrays) set in that period
     * which have the specified category set to them, transferred INTO the listed accounts.
     * It excludes any transfers between the listed accounts.
     * It's grouped per currency, with as few details in the array as possible. Amounts are always negative.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection $accounts Accounts.
     * @param Collection|null $categories Categories.
     *
     * @return array The transferred in.
     */
    public function listTransferredIn(Carbon $start, Carbon $end, Collection $accounts, ?Collection $categories = null): array;

    /**
     * This method returns a list of all the transfer transaction journals (as arrays) set in that period
     * which have the specified category set to them, transferred FROM the listed accounts.
     * It excludes any transfers between the listed accounts.
     * It's grouped per currency, with as few details in the array as possible. Amounts are always negative.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection $accounts Accounts.
     * @param Collection|null $categories Categories.
     *
     * @return array The transferred out.
     */
    public function listTransferredOut(Carbon $start, Carbon $end, Collection $accounts, ?Collection $categories = null): array;

    /**
     * Sum collected transactions by category.
     *
     * @param array $expenses Expenses.
     * @param Category $category Category.
     * @param string $method Method.
     * @param bool $convertToPrimary Convert to primary.
     *
     * @return array The resulting array.
     */
    public function sumCollectedTransactionsByCategory(array $expenses, Category $category, string $method, bool $convertToPrimary = false): array;

    /**
     * Sum of withdrawal journals in period for a set of categories, grouped per currency. Amounts are always negative.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection|null $accounts Accounts.
     * @param Collection|null $categories Categories.
     *
     * @return array The resulting array.
     */
    public function sumExpenses(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * Sum of income journals in period for a set of categories, grouped per currency. Amounts are always positive.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection|null $accounts Accounts.
     * @param Collection|null $categories Categories.
     *
     * @return array The resulting array.
     */
    public function sumIncome(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * Sum of transfers in period for a set of categories, grouped per currency. Amounts are always positive.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param Collection|null $accounts Accounts.
     * @param Collection|null $categories Categories.
     *
     * @return array The resulting array.
     */
    public function sumTransfers(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;
}
