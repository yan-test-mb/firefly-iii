<?php

/*
 * CurrencyCodeRequest.php
 * Copyright (c) 2026 james@firefly-iii.org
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

namespace FireflyIII\Api\V1\Requests\Models\TransactionCurrency;

use FireflyIII\Api\V1\Requests\ApiRequest;
use FireflyIII\Validation\FireflyValidator;

final class CurrencyCodeRequest extends ApiRequest
{
    /**
     * Validate the currency code used as a request filter.
     *
     * @return array Rules for the optional currency code.
     */
    public function rules(): array
    {
        return ['code' => sprintf('exists:transaction_currencies,code|%s', $this->required)];
    }

    /**
     * Store the converted currency code as an attribute for later handlers.
     *
     * @param FireflyValidator $validator Validator whose valid inputs determine whether to populate the currency code.
     *
     * @return void No value; the hook sets the code attribute, defaulting to the empty string.
     */
    public function withValidator(FireflyValidator $validator): void
    {
        $validator->after(function (FireflyValidator $validator): void {
            if (0 === count($validator->valid())) {
                return;
            }
            $code = $this->convertString('code', '');
            $this->attributes->set('code', $code);
        });
    }
}
