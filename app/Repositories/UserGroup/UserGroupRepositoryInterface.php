<?php

/*
 * UserGroupRepositoryInterface.php
 * Copyright (c) 2023 james@firefly-iii.org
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

namespace FireflyIII\Repositories\UserGroup;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface UserGroupRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface UserGroupRepositoryInterface
{
    /**
     * Destroy.
     *
     * @param UserGroup $userGroup User group.
     *
     * @return void Nothing is returned.
     */
    public function destroy(UserGroup $userGroup): void;

    /**
     * Get.
     *
     * @return Collection The resulting Collection.
     */
    public function get(): Collection;

    /**
     * Get all.
     *
     * @return Collection The Collection all.
     */
    public function getAll(): Collection;

    /**
     * Get by ID.
     *
     * @param int $id ID.
     *
     * @return UserGroup|null The UserGroup by ID, or null when there is none.
     */
    public function getById(int $id): ?UserGroup;

    /**
     * Get memberships from group ID.
     *
     * @param int $groupId Group ID.
     *
     * @return Collection The memberships from group ID.
     */
    public function getMembershipsFromGroupId(int $groupId): Collection;

    /**
     * Store.
     *
     * @param array $data Data.
     *
     * @return UserGroup The resulting UserGroup.
     */
    public function store(array $data): UserGroup;

    /**
     * Update.
     *
     * @param UserGroup $userGroup User group.
     * @param array $data Data.
     *
     * @return UserGroup The resulting UserGroup.
     */
    public function update(UserGroup $userGroup, array $data): UserGroup;

    /**
     * Update membership.
     *
     * @param UserGroup $userGroup User group.
     * @param array $data Data.
     *
     * @return UserGroup The resulting UserGroup.
     */
    public function updateMembership(UserGroup $userGroup, array $data): UserGroup;

    /**
     * Use user group.
     *
     * @param UserGroup $userGroup User group.
     *
     * @return void Nothing is returned.
     */
    public function useUserGroup(UserGroup $userGroup): void;
}
