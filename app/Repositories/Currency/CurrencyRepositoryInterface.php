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
     * Check if any currency usage or retention condition prevents removal.
     *
     * @throws FireflyException
     *
     * @param TransactionCurrency $currency Transaction currency whose status or stored record is being changed or checked.
     *
     * @return bool True if a use or retention reason exists; false if none was found.
     */
    public function currencyInUse(TransactionCurrency $currency): bool;

    /**
     * Find the first reason a currency is still required.
     *
     * @throws FireflyException
     *
     * @param TransactionCurrency $currency Transaction currency whose status or stored record is being changed or checked.
     *
     * @return string|null Reason code such as journals, bills, last_left or current_default, or null if no check found a use.
     */
    public function currencyInUseAt(TransactionCurrency $currency): ?string;

    /**
     * Invoke currency deletion only when the repository user has the owner role.
     *
     * @param TransactionCurrency $currency Transaction currency whose status or stored record is being changed or checked.
     *
     * @return bool True after the deletion service returns, or when deletion is skipped because the user is not an owner.
     */
    public function destroy(TransactionCurrency $currency): bool;

    /**
     * Detach the currency from the current administration and clear its enabled flag.
     *
     * @param TransactionCurrency $currency Transaction currency whose status or stored record is being changed or checked.
     *
     * @return void No value; the administration association and currency record are updated.
     */
    public function disable(TransactionCurrency $currency): void;

    /**
     * Attach the currency to the current administration without replacing other currencies.
     *
     * @param TransactionCurrency $currency Transaction currency whose status or stored record is being changed or checked.
     *
     * @return void No value; the currency is linked to the administration and its global enabled flag is saved as false.
     */
    public function enable(TransactionCurrency $currency): void;

    /**
     * Resolve a transaction currency by its numeric ID.
     *
     * @param int $currencyId Primary key of the currency to look up.
     *
     * @return TransactionCurrency|null Matched currency, or null if lookup fails.
     */
    public function find(int $currencyId): ?TransactionCurrency;

    /**
     * Find by currency code, return NULL if unfound.
     *
     * Used in the download exchange rates cron job. Does not require user object.
     *
     * @param string $currencyCode Currency code such as EUR or USD.
     *
     * @return TransactionCurrency|null Matched currency, or null if lookup fails.
     */
    public function findByCode(string $currencyCode): ?TransactionCurrency;

    /**
     * Look up the currency with the given full name.
     *
     * @param string $name Full currency name to match.
     *
     * @return TransactionCurrency|null First matching currency, or null if none exists.
     */
    public function findByName(string $name): ?TransactionCurrency;

    /**
     * Resolve the currency by ID and then code, falling back to the user’s primary currency.
     *
     * @param int|null $currencyId Currency ID to try first; null or zero skips ID lookup.
     * @param string|null $currencyCode Currency code to try if the ID fails; null or empty skips code lookup.
     *
     * @return TransactionCurrency Matched currency, or the user’s administration’s primary currency if neither input matches.
     */
    public function findCurrency(?int $currencyId, ?string $currencyCode): TransactionCurrency;

    /**
     * Resolve the currency by ID and then by code, without using a fallback currency.
     *
     * @param int|null $currencyId Currency ID to try first; null or zero skips ID lookup.
     * @param string|null $currencyCode Currency code to try if the ID fails; null or empty skips code lookup.
     *
     * @return TransactionCurrency|null Matched currency, or null if neither input resolves.
     */
    public function findCurrencyNull(?int $currencyId, ?string $currencyCode): ?TransactionCurrency;

    /**
     * Get the user group's currencies.
     *
     * @return Collection<TransactionCurrency>
     */
    public function get(): Collection;

    /**
     * List all transaction currencies and show which are enabled or primary for this administration.
     *
     * @return Collection<int, TransactionCurrency> All currencies ordered by code, with administration flags populated.
     */
    public function getAll(): Collection;

    /**
     * Returns the complete set of transactions but needs
     * no user object.
     *
     * Used by the download exchange rate cron job.
     *
     * @return Collection<int, TransactionCurrency> Globally enabled currencies ordered by code.
     */
    public function getCompleteSet(): Collection;

    /**
     * Get currency exchange rate.
     *
     * Used in the download exchange rate cron job. Needs the user object!
     *
     * @param TransactionCurrency $fromCurrency Source currency of the conversion.
     * @param TransactionCurrency $toCurrency Target currency of the conversion.
     * @param Carbon $date Calendar date for the exchange rate.
     *
     * @return CurrencyExchangeRate|null Stored rate, a synthetic rate of 1 for equal currencies, or null when the user has no matching rate.
     */
    public function getExchangeRate(TransactionCurrency $fromCurrency, TransactionCurrency $toCurrency, Carbon $date): ?CurrencyExchangeRate;

    /**
     * Check whether the currency is attached to the active administration.
     *
     * @param TransactionCurrency $currency Transaction currency whose status or stored record is being changed or checked.
     *
     * @return bool True if the administration has the currency; false if it does not.
     */
    public function isEnabled(TransactionCurrency $currency): bool;

    /**
     * Check whether the currency code is the system’s configured fallback.
     *
     * @param TransactionCurrency $currency Transaction currency whose status or stored record is being changed or checked.
     *
     * @return bool True for the configured fallback code, which defaults to EUR; false otherwise.
     */
    public function isFallbackCurrency(TransactionCurrency $currency): bool;

    /**
     * Set the currency as the current administration’s sole primary currency.
     *
     * @param TransactionCurrency $currency Transaction currency whose status or stored record is being changed or checked.
     *
     * @return void No value; the primary flags are updated and a change event is dispatched if the primary currency changes.
     */
    public function makePrimary(TransactionCurrency $currency): void;

    /**
     * Search currency codes, names and symbols by substring.
     *
     * @param string $search Substring to match, or an empty string to disable text filtering.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, TransactionCurrency> Up to the requested number of currency records ordered by code.
     */
    public function searchCurrency(string $search, int $limit): Collection;

    /**
     * Set currency exchange rate.
     *
     * Used in download exchange rate cron job. Needs the user object!
     *
     * @throws FireflyException
     *
     * @param TransactionCurrency $fromCurrency Source currency of the conversion.
     * @param TransactionCurrency $toCurrency Target currency of the conversion.
     * @param Carbon $date Calendar date for the exchange rate.
     * @param float $rate Numeric exchange multiplier from the source currency to the target.
     *
     * @return CurrencyExchangeRate Created or existing rate; an unsaved model can be returned if insertion fails for a different database query error.
     */
    public function setExchangeRate(TransactionCurrency $fromCurrency, TransactionCurrency $toCurrency, Carbon $date, float $rate): CurrencyExchangeRate;

    /**
     * Create a transaction currency and attach it to the administration if requested.
     *
     * @param array $data Currency code, name, symbol and decimal precision, plus the enabled flag for administration membership.
     *
     * @return TransactionCurrency Created transaction currency.
     */
    public function store(array $data): TransactionCurrency;

    /**
     * Save currency fields and apply any requested changes to administration membership or primary status.
     *
     * @param TransactionCurrency $currency Transaction currency whose status or stored record is being changed or checked.
     * @param array $data Mutable currency fields and optional enabled and default flags for the administration.
     *
     * @return TransactionCurrency Updated transaction currency.
     */
    public function update(TransactionCurrency $currency, array $data): TransactionCurrency;
}
