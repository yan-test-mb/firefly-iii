<?php

/*
 * UpdateRequest.php
 * Copyright (c) 2021 james@firefly-iii.org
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

namespace FireflyIII\Api\V1\Requests\Models\UserGroup;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Support\Request\ChecksLogin;
use FireflyIII\Support\Request\ConvertsDataTypes;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class UpdateRequest
 */
final class UpdateRequest extends FormRequest
{
    use ChecksLogin;
    use ConvertsDataTypes;

    // because the clankers keep complaining about this impossible to reach endpoint:
    protected array $acceptedRoles = [UserRoleEnum::FULL];

    /**
     * Normalize changes to a user group's title and primary currency.
     *
     * @return array Map of submitted title and primary currency ID or code changes.
     */
    public function getData(): array
    {
        $fields = [
            'title'                 => ['title', 'convertString'],
            'primary_currency_id'   => ['primary_currency_id', 'convertInteger'],
            'primary_currency_code' => ['primary_currency_code', 'convertString'],
        ];

        return $this->getAllData($fields);
    }

    /**
     * Validate the title and primary currency for a user group update.
     *
     * Rules for this request.
     *
     * @return array Field rules for title and the primary currency ID or code.
     */
    public function rules(): array
    {
        return [
            'title'                 => ['required', 'min:1', 'max:255'],
            'primary_currency_id'   => 'exists:transaction_currencies,id',
            'primary_currency_code' => 'exists:transaction_currencies,code',
        ];
    }
}
