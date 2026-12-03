<?php

/**
 * IsTransferAccount.php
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

namespace FireflyIII\Rules;

use Closure;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Validation\AccountValidator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Log;
use Override;

/**
 * Class IsTransferAccount
 */
final class IsTransferAccount implements ValidationRule
{
    /**
     * Check whether the current user can use the named or numbered account as a transfer source.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param string $attribute Name of the field under validation (not used by this rule).
     * @param mixed $value Account name to try first, or account ID to try if lookup by name fails.
     * @param Closure $fail Laravel callback used to record a validation error for this field.
     *
     * @return void No value; validation errors are reported through the failure callback.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        Log::debug(sprintf('Now in %s(%s)', __METHOD__, $value));

        /** @var AccountValidator $validator */
        $validator    = app(AccountValidator::class);
        $validator->setTransactionType(TransactionTypeEnum::TRANSFER->value);
        $validator->setUser(auth()->user());

        $validAccount = $validator->validateSource(['name' => (string) $value]);
        if (true === $validAccount) {
            Log::debug('Found account based on name. Return true.');

            // found by name, use repos to return.
            return;
        }
        $validAccount = $validator->validateSource(['id' => (int) $value]);
        Log::debug(sprintf('Search by id (%d), result is %s.', (int) $value, var_export($validAccount, true)));

        if (false === $validAccount) {
            $fail('validation.not_transfer_account')->translate();
        }
    }
}
