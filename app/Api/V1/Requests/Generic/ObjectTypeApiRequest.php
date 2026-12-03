<?php

/*
 * ObjectTypeApiRequest.php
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

namespace FireflyIII\Api\V1\Requests\Generic;

use FireflyIII\Api\V1\Requests\ApiRequest;
use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Models\Account;
use FireflyIII\Models\Transaction;
use FireflyIII\Rules\Account\IsValidAccountTypeList;
use FireflyIII\Rules\TransactionType\IsValidTransactionTypeList;
use FireflyIII\Support\Http\Api\AccountFilter;
use FireflyIII\Support\Http\Api\TransactionFilter;
use Illuminate\Contracts\Validation\Validator;
use Override;
use RuntimeException;

final class ObjectTypeApiRequest extends ApiRequest
{
    use AccountFilter;
    use TransactionFilter;

    private ?string $objectType = null;

    /**
     * Configure whether the types parameter refers to accounts or transactions.
     *
     * @param array $config Subrequest options containing object_type and any inherited required setting.
     *
     * @return void No value; the object type is stored on the request.
     */
    #[Override]
    public function handleConfig(array $config): void
    {
        parent::handleConfig($config);

        $this->objectType = $config['object_type'] ?? null;

        if (null === $this->objectType) {
            throw new RuntimeException('ObjectTypeApiRequest requires a object_type config');
        }
    }

    /**
     * Select a types validator appropriate to the configured object class.
     *
     * @return array Types field rules for accounts or transactions, or an empty map when the class has no corresponding rule.
     */
    public function rules(): array
    {
        $rule  = null;
        if (Account::class === $this->objectType) {
            $rule = new IsValidAccountTypeList();
        }
        if (Transaction::class === $this->objectType) {
            $rule = new IsValidTransactionTypeList();
        }
        $rules = ['types' => [$rule]];
        if ('' !== $this->required) {
            $rules['types'][] = $this->required;
        }

        return $rules;
    }

    /**
     * Convert the type selector into a list of account or transaction types usable by the API.
     *
     * @param Validator $validator Validator that controls whether to parse the types selector after field validation.
     *
     * @return void No value; the hook populates the raw type and expanded types attributes.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (count($validator->failed()) > 0) {
                return;
            }
            $type = $this->convertString('types', 'all');
            $this->attributes->set('type', $type);

            switch ($this->objectType) {
                default:
                    $this->attributes->set('types', []);

                    // no break
                case Account::class:
                    $types = $this->mapAccountTypes($type);

                    // remove system account types because autocomplete doesn't need them.
                    $types = array_values(array_diff($types, [
                        AccountTypeEnum::INITIAL_BALANCE->value,
                        AccountTypeEnum::RECONCILIATION->value,
                        AccountTypeEnum::LIABILITY_CREDIT->value,
                    ]));
                    $this->attributes->set('types', $types);

                    break;

                case Transaction::class:
                    $this->attributes->set('types', $this->mapTransactionTypes($type));

                    break;
            }
        });
    }
}
