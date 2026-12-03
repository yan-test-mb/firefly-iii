<?php

/**
 * CurrencyRepositoryInterface.php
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

namespace FireflyIII\Repositories\Currency;

use Carbon\Carbon;
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\CurrencyExchangeRate;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface CurrencyRepositoryInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface CurrencyRepositoryInterface
{
    /**
     * @throws FireflyException
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return bool True on success, false otherwise.
     */
    public function currencyInUse(TransactionCurrency $currency): bool;

    /**
     * @throws FireflyException
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return string|null The resulting string, or null when there is none.
     */
    public function currencyInUseAt(TransactionCurrency $currency): ?string;

    /**
     * Destroy.
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroy(TransactionCurrency $currency): bool;

    /**
     * Disable.
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return void Nothing is returned.
     */
    public function disable(TransactionCurrency $currency): void;

    /**
     * Enable.
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return void Nothing is returned.
     */
    public function enable(TransactionCurrency $currency): void;

    /**
     * Find.
     *
     * @param int $currencyId Currency ID.
     *
     * @return TransactionCurrency|null The resulting TransactionCurrency, or null when there is none.
     */
    public function find(int $currencyId): ?TransactionCurrency;

    /**
     * Find by currency code, return NULL if unfound.
     *
     * Used in the download exchange rates cron job. Does not require user object.
     *
     * @param string $currencyCode Currency code.
     *
     * @return TransactionCurrency|null The TransactionCurrency by code, or null when there is none.
     */
    public function findByCode(string $currencyCode): ?TransactionCurrency;

    /**
     * Find by name.
     *
     * @param string $name Name.
     *
     * @return TransactionCurrency|null The TransactionCurrency by name, or null when there is none.
     */
    public function findByName(string $name): ?TransactionCurrency;

    /**
     * Find currency.
     *
     * @param int|null $currencyId Currency ID.
     * @param string|null $currencyCode Currency code.
     *
     * @return TransactionCurrency The currency.
     */
    public function findCurrency(?int $currencyId, ?string $currencyCode): TransactionCurrency;

    /**
     * Find currency null.
     *
     * @param int|null $currencyId Currency ID.
     * @param string|null $currencyCode Currency code.
     *
     * @return TransactionCurrency|null The currency null, or null when there is none.
     */
    public function findCurrencyNull(?int $currencyId, ?string $currencyCode): ?TransactionCurrency;

    /**
     * Get the user group's currencies.
     *
     * @return Collection<TransactionCurrency>
     */
    public function get(): Collection;

    /**
     * Get all.
     *
     * @return Collection The Collection all.
     */
    public function getAll(): Collection;

    /**
     * Returns the complete set of transactions but needs
     * no user object.
     *
     * Used by the download exchange rate cron job.
     *
     * @return Collection The complete set.
     */
    public function getCompleteSet(): Collection;

    /**
     * Get currency exchange rate.
     *
     * Used in the download exchange rate cron job. Needs the user object!
     *
     * @param TransactionCurrency $fromCurrency From currency.
     * @param TransactionCurrency $toCurrency To currency.
     * @param Carbon $date Date.
     *
     * @return CurrencyExchangeRate|null The exchange rate, or null when there is none.
     */
    public function getExchangeRate(TransactionCurrency $fromCurrency, TransactionCurrency $toCurrency, Carbon $date): ?CurrencyExchangeRate;

    /**
     * Is enabled.
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return bool True if "is enabled" applies, false otherwise.
     */
    public function isEnabled(TransactionCurrency $currency): bool;

    /**
     * Is fallback currency.
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return bool True if "is fallback currency" applies, false otherwise.
     */
    public function isFallbackCurrency(TransactionCurrency $currency): bool;

    /**
     * Make primary.
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return void Nothing is returned.
     */
    public function makePrimary(TransactionCurrency $currency): void;

    /**
     * Search currency.
     *
     * @param string $search Search.
     * @param int $limit Limit.
     *
     * @return Collection The currency.
     */
    public function searchCurrency(string $search, int $limit): Collection;

    /**
     * Set currency exchange rate.
     *
     * Used in download exchange rate cron job. Needs the user object!
     *
     * @throws FireflyException
     *
     * @param TransactionCurrency $fromCurrency From currency.
     * @param TransactionCurrency $toCurrency To currency.
     * @param Carbon $date Date.
     * @param float $rate Rate.
     *
     * @return CurrencyExchangeRate The resulting CurrencyExchangeRate.
     */
    public function setExchangeRate(TransactionCurrency $fromCurrency, TransactionCurrency $toCurrency, Carbon $date, float $rate): CurrencyExchangeRate;

    /**
     * Store.
     *
     * @param array $data Data.
     *
     * @return TransactionCurrency The resulting TransactionCurrency.
     */
    public function store(array $data): TransactionCurrency;

    /**
     * Update.
     *
     * @param TransactionCurrency $currency Currency.
     * @param array $data Data.
     *
     * @return TransactionCurrency The resulting TransactionCurrency.
     */
    public function update(TransactionCurrency $currency, array $data): TransactionCurrency;
}
