<?php

/**
 * AutocompleteRequest.php
 * Copyright (c) 2020 james@firefly-iii.org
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

namespace FireflyIII\Api\V1\Requests\Autocomplete;

use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Support\Request\ChecksLogin;
use FireflyIII\Support\Request\ConvertsDataTypes;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class AutocompleteRequest
 *
 * @deprecated
 */
final class AutocompleteRequest extends FormRequest
{
    use ChecksLogin;
    use ConvertsDataTypes;

    protected array $acceptedRoles = [];

    /**
     * Parse the search text, comma-separated account type filters, and date used for autocomplete.
     *
     * @return array Map with account type tokens, search text, and the balance date at end of day, defaulting to today.
     */
    public function getData(): array
    {
        $types = $this->convertString('types');
        $array = [];
        if ('' !== $types) {
            $array = explode(',', $types);
        }

        // remove 'initial balance' from allowed types. its internal
        $array = array_diff($array, [AccountTypeEnum::INITIAL_BALANCE->value, AccountTypeEnum::RECONCILIATION->value]);

        $date  = $this->getCarbonDate('date') ?? today(config('app.timezone'));

        return ['types' => $array, 'query' => $this->convertString('query'), 'date' => $date->endOfDay()];
    }

    /**
     * Restrict the optional autocomplete balance date to the supported date range.
     *
     * @return array Rules requiring the date, when supplied, to be after January 2, 1970 and before January 17, 2038.
     */
    public function rules(): array
    {
        return ['date' => ['date', 'after:1970-01-02', 'before:2038-01-17']];
    }
}
