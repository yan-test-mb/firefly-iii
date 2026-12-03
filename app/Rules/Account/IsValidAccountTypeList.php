<?php

/*
 * IsValidAccountType.php
 * Copyright (c) 2024 james@firefly-iii.org.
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

namespace FireflyIII\Rules\Account;

use Closure;
use FireflyIII\Support\Http\Api\AccountFilter;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;

final class IsValidAccountTypeList implements ValidationRule
{
    use AccountFilter;

    /**
     * Check each comma-separated account type against the supported account type keys.
     *
     * @param string $attribute Name of the field under validation (not used by this rule).
     * @param mixed $value Comma-separated account type keys; non-string inputs are not checked.
     * @param Closure $fail Laravel callback used to record a validation error for this field.
     *
     * @return void No value; validation errors are reported through the failure callback.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // only check the type.
        $values = [];
        if (is_string($value)) {
            $values = explode(',', $value);
        }
        $keys   = array_keys($this->types);
        foreach ($values as $entry) {
            if (!in_array($entry, $keys, true)) {
                $fail('validation.invalid_account_list')->translate(['value' => $entry]);
            }
        }
    }
}
