<?php

/*
 * StoreRequest.php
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

namespace FireflyIII\Api\V1\Requests\Models\CurrencyExchangeRate;

use Carbon\Carbon;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Support\Facades\Amount;
use FireflyIII\Support\Request\ChecksLogin;
use FireflyIII\Support\Request\ConvertsDataTypes;
use Illuminate\Foundation\Http\FormRequest;

final class StoreRequest extends FormRequest
{
    use ChecksLogin;
    use ConvertsDataTypes;

    protected array $acceptedRoles = [];

    /**
     * Parse the effective date of a new exchange rate.
     *
     * @return Carbon|null Submitted rate date, or null when no date could be parsed.
     */
    public function getDate(): ?Carbon
    {
        return $this->getCarbonDate('date');
    }

    /**
     * Resolve the exchange rate's source currency by its code.
     *
     * @return TransactionCurrency Currency model identified by the from field.
     */
    public function getFromCurrency(): TransactionCurrency
    {
        return Amount::getTransactionCurrencyByCode((string) $this->get('from'));
    }

    /**
     * Read the submitted conversion multiplier without converting it to a float.
     *
     * @return string Decimal exchange rate as a string.
     */
    public function getRate(): string
    {
        return (string) $this->get('rate');
    }

    /**
     * Resolve the exchange rate's target currency by its code.
     *
     * @return TransactionCurrency Currency model identified by the to field.
     */
    public function getToCurrency(): TransactionCurrency
    {
        return Amount::getTransactionCurrencyByCode((string) $this->get('to'));
    }

    /**
     * Validate the details needed to store one exchange rate.
     *
     * The rules that the incoming request must be matched against.
     *
     * @return array Field rules for the effective date, conversion rate, and source and target currency codes.
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date', 'after:1970-01-02', 'before:2038-01-17'],
            'rate' => ['required', 'numeric', 'gt:0'],
            'from' => ['required', 'exists:transaction_currencies,code'],
            'to'   => ['required', 'exists:transaction_currencies,code'],
        ];
    }
}
