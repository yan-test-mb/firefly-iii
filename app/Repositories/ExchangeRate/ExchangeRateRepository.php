<?php

/*
 * ExchangeRateRepository.php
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
use FireflyIII\Models\CurrencyExchangeRate;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Override;

final class ExchangeRateRepository implements ExchangeRateRepositoryInterface, UserGroupInterface
{
    use UserGroupTrait;

    /**
     * Delete a single exchange rate from the current administration.
     *
     * @param CurrencyExchangeRate $rate Stored exchange rate whose ID should be deleted.
     *
     * @return void No value; the matching rate is removed if owned by the administration.
     */
    #[Override]
    public function deleteRate(CurrencyExchangeRate $rate): void
    {
        $this->userGroup->currencyExchangeRates()->where('id', $rate->id)->delete();
    }

    /**
     * Delete all stored rates for the specified direction within the current administration.
     *
     * @param TransactionCurrency $from Source currency of the conversion.
     * @param TransactionCurrency $to Target currency of the conversion.
     *
     * @return void No value; only rates from the source currency to the target are removed.
     */
    #[Override]
    public function deleteRates(TransactionCurrency $from, TransactionCurrency $to): void
    {
        $this->userGroup->currencyExchangeRates()->where('from_currency_id', $from->id)->where('to_currency_id', $to->id)->delete();
    }

    /**
     * List all exchange rates saved for the current administration.
     *
     * @return Collection<int, CurrencyExchangeRate> Administration exchange rates ordered from earliest date to latest.
     */
    #[Override]
    public function getAll(): Collection
    {
        return $this->userGroup->currencyExchangeRates()->orderBy('date', 'ASC')->get();
    }

    /**
     * Read rates between the two currencies in both directions.
     *
     * @param TransactionCurrency $from Source currency of the conversion.
     * @param TransactionCurrency $to Target currency of the conversion.
     *
     * @return Collection<int, CurrencyExchangeRate> Matching rates ordered newest first.
     */
    #[Override]
    public function getRates(TransactionCurrency $from, TransactionCurrency $to): Collection
    {
        // orderBy('date', 'DESC')->toRawSql();
        return $this->userGroup->currencyExchangeRates()
            ->where(static function (Builder $q1) use ($from, $to): void {
                $q1->where(static function (Builder $q) use ($from, $to): void {
                    $q->where('from_currency_id', $from->id)->where('to_currency_id', $to->id);
                })->orWhere(static function (Builder $q) use ($from, $to): void {
                    $q->where('from_currency_id', $to->id)->where('to_currency_id', $from->id);
                });
            })
            ->orderBy('date', 'DESC')
            ->get(['currency_exchange_rates.*'])
        ;
    }

    /**
     * Find the administration’s exchange rate for the exact direction and date.
     *
     * @param TransactionCurrency $from Source currency of the conversion.
     * @param TransactionCurrency $to Target currency of the conversion.
     * @param Carbon $date Calendar date for the rate lookup.
     *
     * @return CurrencyExchangeRate|null Stored directional rate, or null if no such row exists.
     */
    #[Override]
    public function getSpecificRateOnDate(TransactionCurrency $from, TransactionCurrency $to, Carbon $date): ?CurrencyExchangeRate
    {
        /** @var null|CurrencyExchangeRate */
        return $this->userGroup->currencyExchangeRates()
            ->where('from_currency_id', $from->id)
            ->where('to_currency_id', $to->id)
            ->where('date', $date->format('Y-m-d'))
            ->first()
        ;
    }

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
    #[Override]
    public function storeExchangeRate(TransactionCurrency $from, TransactionCurrency $to, string $rate, Carbon $date): CurrencyExchangeRate
    {
        $object                   = new CurrencyExchangeRate();
        $object->user_id          = auth()->user()->id;
        $object->user_group_id    = $this->userGroup->id;
        $object->from_currency_id = $from->id;
        $object->to_currency_id   = $to->id;
        $object->rate             = $rate;
        $object->date             = $date;
        $object->date_tz          = $date->format('e');
        $object->save();

        return $object;
    }

    /**
     * Replace the rate value and optionally change its date.
     *
     * @param CurrencyExchangeRate $object Existing exchange rate to update.
     * @param string $rate Decimal exchange multiplier from the source currency to the target.
     * @param Carbon|null $date New rate date, or null to keep the current date.
     *
     * @return CurrencyExchangeRate Saved exchange rate with the requested changes.
     */
    #[Override]
    public function updateExchangeRate(CurrencyExchangeRate $object, string $rate, ?Carbon $date = null): CurrencyExchangeRate
    {
        $object->rate = $rate;
        if ($date instanceof Carbon) {
            $object->date = $date;
        }
        $object->save();

        return $object;
    }
}
