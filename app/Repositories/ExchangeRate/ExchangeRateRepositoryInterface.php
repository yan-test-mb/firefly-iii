<?php

/*
 * ExchangeRateRepositoryInterface.php
 * Copyright (c) 2025 james@firefly-iii.org.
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
 * along with this program.  If not, see https://www.gnu.org/licenses/.
 */

declare(strict_types=1);

namespace FireflyIII\Repositories\ExchangeRate;

use Carbon\Carbon;
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\CurrencyExchangeRate;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface ExchangeRateRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface ExchangeRateRepositoryInterface
{
    /**
     * Delete a single exchange rate from the current administration.
     *
     * @param CurrencyExchangeRate $rate Stored exchange rate whose ID should be deleted.
     *
     * @return void No value; the matching rate is removed if owned by the administration.
     */
    public function deleteRate(CurrencyExchangeRate $rate): void;

    /**
     * Delete all stored rates for the specified direction within the current administration.
     *
     * @param TransactionCurrency $from Source currency of the conversion.
     * @param TransactionCurrency $to Target currency of the conversion.
     *
     * @return void No value; only rates from the source currency to the target are removed.
     */
    public function deleteRates(TransactionCurrency $from, TransactionCurrency $to): void;

    /**
     * List all exchange rates saved for the current administration.
     *
     * @return Collection<int, CurrencyExchangeRate> Administration exchange rates ordered from earliest date to latest.
     */
    public function getAll(): Collection;

    /**
     * Read rates between the two currencies in both directions.
     *
     * @param TransactionCurrency $from Source currency of the conversion.
     * @param TransactionCurrency $to Target currency of the conversion.
     *
     * @return Collection<int, CurrencyExchangeRate> Matching rates ordered newest first.
     */
    public function getRates(TransactionCurrency $from, TransactionCurrency $to): Collection;

    /**
     * Find the administration’s exchange rate for the exact direction and date.
     *
     * @param TransactionCurrency $from Source currency of the conversion.
     * @param TransactionCurrency $to Target currency of the conversion.
     * @param Carbon $date Calendar date for the rate lookup.
     *
     * @return CurrencyExchangeRate|null Stored directional rate, or null if no such row exists.
     */
    public function getSpecificRateOnDate(TransactionCurrency $from, TransactionCurrency $to, Carbon $date): ?CurrencyExchangeRate;

    /**
     * Save a new directional exchange rate for the authenticated user and current administration.
     *
     * @param TransactionCurrency $from Source currency of the conversion.
     * @param TransactionCurrency $to Target currency of the conversion.
     * @param string $rate Decimal exchange multiplier from the source currency to the target.
     * @param Carbon $date Effective date and timezone of the new rate.
     *
     * @return CurrencyExchangeRate Newly saved exchange rate.
     */
    public function storeExchangeRate(TransactionCurrency $from, TransactionCurrency $to, string $rate, Carbon $date): CurrencyExchangeRate;

    /**
     * Replace the rate value and optionally change its date.
     *
     * @param CurrencyExchangeRate $object Existing exchange rate to update.
     * @param string $rate Decimal exchange multiplier from the source currency to the target.
     * @param Carbon|null $date New rate date, or null to keep the current date.
     *
     * @return CurrencyExchangeRate Saved exchange rate with the requested changes.
     */
    public function updateExchangeRate(CurrencyExchangeRate $object, string $rate, ?Carbon $date = null): CurrencyExchangeRate;
}
