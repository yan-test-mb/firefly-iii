<?php

/*
 * UserGroupInterface.php
 * Copyright (c) 2025 james@firefly-iii.org.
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

namespace FireflyIII\Support\Repositories\UserGroup;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;

interface UserGroupInterface
{
    /**
     * Check user group access.
     *
     * @param UserRoleEnum $role Role.
     *
     * @return bool True on success, false otherwise.
     */
    public function checkUserGroupAccess(UserRoleEnum $role): bool;

    /**
     * Get user.
     *
     * @return User|null The user, or null when there is none.
     */
    public function getUser(): ?User;

    /**
     * Get user group.
     *
     * @return UserGroup|null The user group, or null when there is none.
     */
    public function getUserGroup(): ?UserGroup;

    /**
     * Set user.
     *
     * @param Authenticatable|User|null $user User.
     *
     * @return void Nothing is returned.
     */
    public function setUser(Authenticatable|User|null $user): void;

    /**
     * Set user group.
     *
     * @param UserGroup $userGroup User group.
     *
     * @return void Nothing is returned.
     */
    public function setUserGroup(UserGroup $userGroup): void;

    /**
     * Set user group by ID.
     *
     * @param int $userGroupId User group ID.
     *
     * @return void Nothing is returned.
     */
    public function setUserGroupById(int $userGroupId): void;
}
