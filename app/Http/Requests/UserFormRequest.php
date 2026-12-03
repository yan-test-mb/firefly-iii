<?php

/**
 * UserFormRequest.php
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

namespace FireflyIII\Http\Requests;

use FireflyIII\Support\Request\ChecksLogin;
use FireflyIII\Support\Request\ConvertsDataTypes;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;

/**
 * Class UserFormRequest.
 */
final class UserFormRequest extends FormRequest
{
    use ChecksLogin;
    use ConvertsDataTypes;

    protected array $acceptedRoles = [];

    /**
     * Get data for controller.
     *
     * @return array Validated user administration attributes (email, blocked status/code, password, and is_owner flag).
     */
    public function getUserData(): array
    {
        return [
            'email'        => $this->convertString('email'),
            'blocked'      => 1 === $this->convertInteger('blocked'),
            'blocked_code' => $this->convertString('blocked_code'),
            'password'     => $this->convertString('password'),
            'is_owner'     => 1 === $this->convertInteger('is_owner'),
        ];
    }

    /**
     * Rules for this request.
     *
     * @return array Laravel validation rules for creating or updating a user in admin settings.
     */
    public function rules(): array
    {
        return [
            'id'           => ['required', 'exists:users,id'],
            'email'        => ['email', 'required'],
            'password'     => ['confirmed', 'secure_password'],
            'blocked_code' => ['min:0', 'max:32', 'nullable'],
            'blocked'      => ['min:0', 'max:1', 'numeric'],
            'is_owner'     => ['min:0', 'max:1', 'numeric'],
        ];
    }

    /**
     * Log validation errors to the audit channel when request validation fails.
     *
     * @param Validator $validator Laravel validator instance checked for validation failures.
     *
     * @return void
     */
    public function withValidator(Validator $validator): void
    {
        if ($validator->fails()) {
            Log::channel('audit')->error(sprintf('Validation errors in %s', self::class), $validator->errors()->toArray());
        }
    }
}
