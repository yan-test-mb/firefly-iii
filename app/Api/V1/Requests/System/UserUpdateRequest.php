<?php

/*
 * UserUpdateRequest.php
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

namespace FireflyIII\Api\V1\Requests\System;

use FireflyIII\Rules\IsBoolean;
use FireflyIII\Support\Request\ChecksLogin;
use FireflyIII\Support\Request\ConvertsDataTypes;
use FireflyIII\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;

/**
 * Class UserUpdateRequest
 */
final class UserUpdateRequest extends FormRequest
{
    use ChecksLogin;
    use ConvertsDataTypes;

    protected array $acceptedRoles = [];

    /**
     * Require authentication before validating a user update.
     *
     * Logged in + owner
     *
     * @return bool True when signed in; false for a guest. Ownership checks are performed by the validation hook.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Normalize email, role, and block information submitted for a user update.
     *
     * Get all data from the request.
     *
     * @return array Submitted email, role, blocked flag, and reason code.
     */
    public function getAll(): array
    {
        $blocked = false;
        if (null !== $this->get('blocked')) {
            $blocked = $this->boolean('blocked');
        }

        return [
            'email'        => $this->convertString('email'),
            'blocked'      => $blocked,
            'blocked_code' => $this->convertString('blocked_code'),
            'role'         => $this->convertString('role'),
        ];
    }

    /**
     * Validate edits to the selected user's account settings.
     *
     * The rules that the incoming request must be matched against.
     *
     * @return array Field rules for updated email, blocked flag, block reason code, and role.
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route()->parameter('user');

        return [
            'email'        => sprintf('email|unique:users,email,%d', $user->id),
            'blocked'      => [new IsBoolean()],
            'blocked_code' => 'in:email_changed',
            'role'         => 'in:owner,demo,',
        ];
    }

    /**
     * Reject a non-owner's attempt to update someone else's user account.
     *
     * Configure the validator instance.
     *
     * @param Validator $validator Validator receiving an error when the selected account does not belong to the authenticated non-owner.
     *
     * @return void No value; the account access check is registered.
     */
    public function withValidator(Validator $validator): void
    {
        /** @var null|User $current */
        $current = $this->route()->parameter('user');
        $validator->after(static function (Validator $validator) use ($current): void {
            $isAdmin = auth()->user()->hasRole('owner');
            // not admin, and not own user?
            if (auth()->check() && false === $isAdmin && $current?->id !== auth()->user()->id) {
                $validator->errors()->add('email', (string) trans('validation.invalid_selection'));
            }
        });
        if ($validator->fails()) {
            Log::channel('audit')->error(sprintf('Validation errors in %s', self::class), $validator->errors()->toArray());
        }
    }
}
