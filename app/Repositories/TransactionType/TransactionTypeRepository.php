<?php

/**
 * TransactionTypeRepository.php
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

namespace FireflyIII\Repositories\TransactionType;

use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\TransactionType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Override;

/**
 * Class TransactionTypeRepository
 */
final class TransactionTypeRepository implements TransactionTypeRepositoryInterface
{
    /**
     * Find by type.
     *
     * @param string $type Type.
     *
     * @return TransactionType|null The TransactionType by type, or null when there is none.
     */
    #[Override]
    public function findByType(string $type): ?TransactionType
    {
        $search = ucfirst($type);

        return TransactionType::whereType($search)->first();
    }

    /**
     * Find transaction type.
     *
     * @param TransactionType|null $type Type.
     * @param string|null $typeString Type string.
     *
     * @return TransactionType The transaction type.
     */
    #[Override]
    public function findTransactionType(?TransactionType $type, ?string $typeString): TransactionType
    {
        Log::debug('Now looking for a transaction type.');
        if ($type instanceof TransactionType) {
            Log::debug(sprintf('Found $type in parameters, its %s. Will return it.', $type->type));

            return $type;
        }
        $typeString ??= TransactionTypeEnum::WITHDRAWAL->value;
        $search = $this->findByType($typeString);
        if (!$search instanceof TransactionType) {
            $typeString = TransactionTypeEnum::WITHDRAWAL->value;
            $search     = $this->findByType($typeString);
        }
        if (null === $search) {
            throw new FireflyException(sprintf('Could not find a transaction type for "%s".', $typeString));
        }
        Log::debug(sprintf('Tried to search for "%s", came up with "%s". Will return it.', $typeString, $search->type));

        return $search;
    }

    /**
     * Search types.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The types.
     */
    #[Override]
    public function searchTypes(string $query, int $limit): Collection
    {
        if ('' === $query) {
            return TransactionType::get();
        }

        return TransactionType::whereLike('type', sprintf('%%%s%%', $query))->take($limit)->get();
    }
}
