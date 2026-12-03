<?php

/**
 * AvailableBudgetRepositoryInterface.php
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
use FireflyIII\Models\AvailableBudget;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface AvailableBudgetRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface AvailableBudgetRepositoryInterface
{
    /**
     * Cleanup.
     *
     * @return void Nothing is returned.
     */
    public function cleanup(): void;

    /**
     * Delete all available budgets.
     *
     * @return void Nothing is returned.
     */
    public function destroyAll(): void;

    /**
     * Destroy available budget.
     *
     * @param AvailableBudget $availableBudget Available budget.
     *
     * @return void Nothing is returned.
     */
    public function destroyAvailableBudget(AvailableBudget $availableBudget): void;

    /**
     * Find existing AB.
     *
     * @param TransactionCurrency $currency Currency.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return AvailableBudget|null The resulting AvailableBudget, or null when there is none.
     */
    public function find(TransactionCurrency $currency, Carbon $start, Carbon $end): ?AvailableBudget;

    /**
     * Find by ID.
     *
     * @param int $id ID.
     *
     * @return AvailableBudget|null The AvailableBudget by ID, or null when there is none.
     */
    public function findById(int $id): ?AvailableBudget;

    /**
     * Find existing ABs in this exact time range.
     *
     * @param TransactionCurrency $currency Currency.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return Collection The Collection in range.
     */
    public function findInRange(TransactionCurrency $currency, Carbon $start, Carbon $end): Collection;

    /**
     * Return a list of all available budgets (in all currencies) (for the selected period).
     *
     * @param Carbon|null $start Start.
     * @param Carbon|null $end End.
     *
     * @return Collection The resulting Collection.
     */
    public function get(?Carbon $start = null, ?Carbon $end = null): Collection;

    /**
     * Get available budget.
     *
     * @param TransactionCurrency $currency Currency.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return string The available budget.
     */
    #[Deprecated]
    public function getAvailableBudget(TransactionCurrency $currency, Carbon $start, Carbon $end): string;

    /**
     * Returns all available budget objects.
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return Collection The available budgets by currency.
     */
    public function getAvailableBudgetsByCurrency(TransactionCurrency $currency): Collection;

    /**
     * Returns all available budget objects.
     *
     * @param Carbon|null $start Start.
     * @param Carbon|null $end End.
     *
     * @return Collection The available budgets by date.
     */
    public function getAvailableBudgetsByDate(?Carbon $start, ?Carbon $end): Collection;

    /**
     * Get available budgets by exact date.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return Collection The available budgets by exact date.
     */
    public function getAvailableBudgetsByExactDate(Carbon $start, Carbon $end): Collection;

    /**
     * Get available budget with currency.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The available budget with currency.
     */
    public function getAvailableBudgetWithCurrency(Carbon $start, Carbon $end): array;

    /**
     * Get by transaction currency and date. Should always result in one entry or NULL.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param TransactionCurrency $currency Currency.
     *
     * @return AvailableBudget|null The AvailableBudget by currency date, or null when there is none.
     */
    public function getByCurrencyDate(Carbon $start, Carbon $end, TransactionCurrency $currency): ?AvailableBudget;

    /**
     * Recalculate amount.
     *
     * @param AvailableBudget $availableBudget Available budget.
     *
     * @return void Nothing is returned.
     */
    public function recalculateAmount(AvailableBudget $availableBudget): void;

    /**
     * Set available budget.
     *
     * @param TransactionCurrency $currency Currency.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param string $amount Amount.
     *
     * @return AvailableBudget The resulting AvailableBudget.
     */
    #[Deprecated]
    public function setAvailableBudget(TransactionCurrency $currency, Carbon $start, Carbon $end, string $amount): AvailableBudget;

    /**
     * Store.
     *
     * @param array $data Data.
     *
     * @return AvailableBudget|null The resulting AvailableBudget, or null when there is none.
     */
    public function store(array $data): ?AvailableBudget;

    /**
     * Update.
     *
     * @param AvailableBudget $availableBudget Available budget.
     * @param array $data Data.
     *
     * @return AvailableBudget The resulting AvailableBudget.
     */
    public function update(AvailableBudget $availableBudget, array $data): AvailableBudget;

    /**
     * Update available budget.
     *
     * @param AvailableBudget $availableBudget Available budget.
     * @param array $data Data.
     *
     * @return AvailableBudget The resulting AvailableBudget.
     */
    public function updateAvailableBudget(AvailableBudget $availableBudget, array $data): AvailableBudget;
}
