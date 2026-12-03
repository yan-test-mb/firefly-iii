<?php

/**
 * TransactionTypeRepositoryInterface.php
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

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\TransactionType;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface TransactionTypeRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface TransactionTypeRepositoryInterface
{
    /**
     * Normalize the supplied name and look up the corresponding transaction type.
     *
     * @param string $type Transaction type name to normalize and look up.
     *
     * @return TransactionType|null Matching transaction type, or null if none matches.
     */
    public function findByType(string $type): ?TransactionType;

    /**
     * Use the supplied type model or resolve it from a name.
     *
     * @param TransactionType|null $type Already resolved type model, or null to look up the name.
     * @param string|null $typeString Type name used when no type model is supplied.
     *
     * @return TransactionType Supplied or looked-up transaction type; unresolved names cause an exception.
     */
    public function findTransactionType(?TransactionType $type, ?string $typeString): TransactionType;

    /**
     * Search stored transaction type names by substring.
     *
     * @param string $query Substring of a transaction type name, or an empty string to list all types.
     * @param int $limit Maximum number of matching types when a nonempty query is supplied.
     *
     * @return Collection<int, TransactionType> All transaction types if the query is empty, otherwise up to the limit of matches.
     */
    public function searchTypes(string $query, int $limit): Collection;
}
