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
     * Collect withdrawals with categories in the requested period.
     *
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     * @param Collection|null $accounts Account models to match; null or an empty collection leaves accounts unrestricted.
     * @param Collection|null $categories Category models to include; null or an empty collection uses all the user’s categories.
     *
     * @return array Extracted withdrawal journal rows containing dates, amounts and currency fields.
     */
    public function collectExpenses(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * Collect deposits with categories in the requested period.
     *
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     * @param Collection|null $accounts Account models to match; null or an empty collection leaves accounts unrestricted.
     * @param Collection|null $categories Category models to include; null or an empty collection uses all the user’s categories.
     *
     * @return array Extracted deposit journal rows containing dates, amounts and currency fields.
     */
    public function collectIncome(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * Collect transfers with categories in the requested period.
     *
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     * @param Collection|null $accounts Account models to match; null or an empty collection leaves accounts unrestricted.
     * @param Collection|null $categories Category models to include; null or an empty collection uses all the user’s categories.
     *
     * @return array Extracted transfer journal rows containing dates, amounts and currency fields.
     */
    public function collectTransfers(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * This method returns a list of all the withdrawal transaction journals (as arrays) set in that period
     * which have the specified category set to them. It's grouped per currency, with as few details in the array
     * as possible. Amounts are always negative.
     *
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     * @param Collection|null $accounts Account models to match and exclude as destinations; null or empty leaves accounts unrestricted.
     * @param Collection|null $categories Category models to include; null or an empty collection uses all the user’s categories.
     *
     * @return array Withdrawals with negative amounts, nested by currency ID, category ID and journal ID.
     */
    public function listExpenses(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * This method returns a list of all the deposit transaction journals (as arrays) set in that period
     * which have the specified category set to them. It's grouped per currency, with as few details in the array
     * as possible. Amounts are always positive.
     *
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     * @param Collection|null $accounts Account models to match and exclude as sources; null or empty leaves accounts unrestricted.
     * @param Collection|null $categories Category models to include; null or an empty collection uses all the user’s categories.
     *
     * @return array Deposits with amounts, nested by currency ID, category ID and journal ID.
     */
    public function listIncome(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * This method returns a list of all the transfer transaction journals (as arrays) set in that period
     * which have the specified category set to them, transferred INTO the listed accounts.
     * It excludes any transfers between the listed accounts.
     * It's grouped per currency, with as few details in the array as possible. Amounts are always negative.
     *
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     * @param Collection $accounts Account models to include as destinations and exclude as sources.
     * @param Collection|null $categories Category models to include; null or an empty collection uses all the user’s categories.
     *
     * @return array Inbound transfers with positive amounts, nested by currency ID, category ID and journal ID.
     */
    public function listTransferredIn(Carbon $start, Carbon $end, Collection $accounts, ?Collection $categories = null): array;

    /**
     * This method returns a list of all the transfer transaction journals (as arrays) set in that period
     * which have the specified category set to them, transferred FROM the listed accounts.
     * It excludes any transfers between the listed accounts.
     * It's grouped per currency, with as few details in the array as possible. Amounts are always negative.
     *
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     * @param Collection $accounts Account models to include as sources and exclude as destinations.
     * @param Collection|null $categories Category models to include; null or an empty collection uses all the user’s categories.
     *
     * @return array Outbound transfers with negative amounts, nested by currency ID, category ID and journal ID.
     */
    public function listTransferredOut(Carbon $start, Carbon $end, Collection $accounts, ?Collection $categories = null): array;

    /**
     * Keep only rows in one category and total their amounts by currency.
     *
     * @param array $expenses Extracted transaction journal rows containing a category_id, amounts and currency data.
     * @param Category $category Category whose ID must match the journal rows.
     * @param string $method Amount normalization method name, such as negative or positive.
     * @param bool $convertToPrimary True to summarize in the primary currency; false to keep transaction currencies.
     *
     * @return array Currency ID map containing monetary totals for the selected category.
     */
    public function sumCollectedTransactionsByCategory(array $expenses, Category $category, string $method, bool $convertToPrimary = false): array;

    /**
     * Sum of withdrawal journals in period for a set of categories, grouped per currency. Amounts are always negative.
     *
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     * @param Collection|null $accounts Account models to match; null or an empty collection leaves accounts unrestricted.
     * @param Collection|null $categories Category models to include; null or an empty collection uses all the user’s categories.
     *
     * @return array Currency ID map with currency metadata and decimal withdrawal totals.
     */
    public function sumExpenses(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * Sum of income journals in period for a set of categories, grouped per currency. Amounts are always positive.
     *
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     * @param Collection|null $accounts Account models to match; null or an empty collection leaves accounts unrestricted.
     * @param Collection|null $categories Category models to include; null or an empty collection uses all the user’s categories.
     *
     * @return array Currency ID map with currency metadata and decimal deposit totals.
     */
    public function sumIncome(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;

    /**
     * Sum of transfers in period for a set of categories, grouped per currency. Amounts are always positive.
     *
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     * @param Collection|null $accounts Account models to match; null or an empty collection leaves accounts unrestricted.
     * @param Collection|null $categories Category models to include; null or an empty collection uses all the user’s categories.
     *
     * @return array Currency ID map with currency metadata and decimal transfer totals.
     */
    public function sumTransfers(Carbon $start, Carbon $end, ?Collection $accounts = null, ?Collection $categories = null): array;
}
