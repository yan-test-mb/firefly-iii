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
     * Normalize the supplied name and look up the corresponding transaction type.
     *
     * @param string $type Transaction type name to normalize and look up.
     *
     * @return TransactionType|null Matching transaction type, or null if none matches.
     */
    #[Override]
    public function findByType(string $type): ?TransactionType
    {
        $search = ucfirst($type);

        return TransactionType::whereType($search)->first();
    }

    /**
     * Use the supplied type model or resolve it from a name.
     *
     * @param TransactionType|null $type Already resolved type model, or null to look up the name.
     * @param string|null $typeString Type name used when no type model is supplied.
     *
     * @return TransactionType Supplied or looked-up transaction type; unresolved names cause an exception.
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
     * Search stored transaction type names by substring.
     *
     * @param string $query Substring of a transaction type name, or an empty string to list all types.
     * @param int $limit Maximum number of matching types when a nonempty query is supplied.
     *
     * @return Collection<int, TransactionType> All transaction types if the query is empty, otherwise up to the limit of matches.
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
