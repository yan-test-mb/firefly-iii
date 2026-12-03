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
     * Move members away from the administration and delete its financial records and group record.
     *
     * @param UserGroup $userGroup Administration whose records, settings or memberships are being changed.
     *
     * @return void No value; memberships are removed and the administration and its records are deleted.
     */
    public function destroy(UserGroup $userGroup): void;

    /**
     * List the distinct administrations associated with the repository user’s memberships.
     *
     * @return Collection<int, UserGroup> Existing administrations the current user belongs to.
     */
    public function get(): Collection;

    /**
     * List all administrations regardless of user membership.
     *
     * @return Collection<int, UserGroup> All administration records.
     */
    public function getAll(): Collection;

    /**
     * Look up an administration directly by its ID.
     *
     * @param int $id Primary key of the administration to retrieve.
     *
     * @return UserGroup|null Matching administration, or null if the ID does not exist.
     */
    public function getById(int $id): ?UserGroup;

    /**
     * Load the current user’s membership records for a particular administration.
     *
     * @param int $groupId Administration ID used to filter the current user’s memberships.
     *
     * @return Collection<int, \FireflyIII\Models\GroupMembership> The current user’s role memberships in that administration, or an empty collection if none match.
     */
    public function getMembershipsFromGroupId(int $groupId): Collection;

    /**
     * Create an administration for the repository user through the group factory.
     *
     * @param array $data Administration settings such as its title and primary currency; the repository supplies the user.
     *
     * @return UserGroup Newly created administration.
     */
    public function store(array $data): UserGroup;

    /**
     * Save the administration’s title and resolve any requested primary currency.
     *
     * @param UserGroup $userGroup Administration whose records, settings or memberships are being changed.
     * @param array $data New title and optional primary_currency_code or primary_currency_id.
     *
     * @return UserGroup Saved administration with the supplied settings applied.
     */
    public function update(UserGroup $userGroup, array $data): UserGroup;

    /**
     * Replace a member’s roles while preventing removal of the last owner or member.
     *
     * @param UserGroup $userGroup Administration whose records, settings or memberships are being changed.
     * @param array $data Member user ID or email and a list of role names; an empty list requests removal.
     *
     * @return UserGroup The administration, unchanged if no user resolves; invalid removal of the last owner or member throws.
     */
    public function updateMembership(UserGroup $userGroup, array $data): UserGroup;

    /**
     * Persist the selected administration as the repository user’s active group.
     *
     * @param UserGroup $userGroup Administration whose records, settings or memberships are being changed.
     *
     * @return void No value; the user’s active administration ID is saved.
     */
    public function useUserGroup(UserGroup $userGroup): void;
}
