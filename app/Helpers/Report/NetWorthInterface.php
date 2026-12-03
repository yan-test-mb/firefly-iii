<?php

/**
 * NetWorthInterface.php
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

use Carbon\Carbon;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface NetWorthInterface
 */
interface NetWorthInterface
{
    /**
     * Collect net worth based on the given set of accounts.
     *
     * Returns X arrays with the net worth in each given currency, and the net worth in
     * of that amount in the primary currency.
     *
     * Includes extra array with the total(!) net worth in the primary currency.
     *
     * @param Collection $accounts Accounts whose balances (minus virtual balances) are summed into net worth.
     * @param Carbon $date Date on which account balances are evaluated.
     *
     * @return array Net worth totals keyed by currency code, each with balance and currency metadata.
     */
    public function byAccounts(Collection $accounts, Carbon $date): array;

    /**
     * Scope account repository lookups to the user group of the given user.
     *
     * @param Authenticatable|User|null $user User to scope to; non-User values are ignored.
     *
     * @return void
     */
    public function setUser(Authenticatable|User|null $user): void;

    /**
     * Initialize and scope the internal account repository to the given user group.
     *
     * @param UserGroup $userGroup User group used to scope account lookups.
     *
     * @return void
     */
    public function setUserGroup(UserGroup $userGroup): void;
}
