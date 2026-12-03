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
     * Find by type.
     *
     * @param string $type Type.
     *
     * @return TransactionType|null The TransactionType by type, or null when there is none.
     */
    public function findByType(string $type): ?TransactionType;

    /**
     * Find transaction type.
     *
     * @param TransactionType|null $type Type.
     * @param string|null $typeString Type string.
     *
     * @return TransactionType The transaction type.
     */
    public function findTransactionType(?TransactionType $type, ?string $typeString): TransactionType;

    /**
     * Search types.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The types.
     */
    public function searchTypes(string $query, int $limit): Collection;
}
