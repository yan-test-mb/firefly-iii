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
     * Checks that the repository user has a role in the current financial administration.
     *
     * @param UserRoleEnum $role The role required, such as read-only or full access.
     *
     * @return bool True when the user has that role, or the owner or full role, in the administration; false otherwise.
     */
    public function checkUserGroupAccess(UserRoleEnum $role): bool;

    /**
     * Returns the user the repository works for.
     *
     * @return User|null The user, or null when none is set.
     */
    public function getUser(): ?User;

    /**
     * Returns the financial administration the repository works in.
     *
     * @return UserGroup|null The administration, or null when none is set.
     */
    public function getUserGroup(): ?UserGroup;

    /**
     * Sets the user and their current financial administration.
     *
     * @param Authenticatable|User|null $user The user; a FireflyException is thrown when it is not a User or has no administration.
     *
     * @return void Nothing is returned.
     */
    public function setUser(Authenticatable|User|null $user): void;

    /**
     * Sets the financial administration the repository works in.
     *
     * @param UserGroup $userGroup The financial administration.
     *
     * @return void Nothing is returned.
     */
    public function setUserGroup(UserGroup $userGroup): void;

    /**
     * Sets the financial administration by ID after checking that the user is a member.
     *
     * @param int $userGroupId The ID of the administration; a FireflyException is thrown when the user is not a member or it does not exist.
     *
     * @return void Nothing is returned.
     */
    public function setUserGroupById(int $userGroupId): void;
}
