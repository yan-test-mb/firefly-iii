<?php

/**
 * ObjectGroupRepositoryInterface.php
 * Copyright (c) 2020 james@firefly-iii.org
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

namespace FireflyIII\Repositories\ObjectGroup;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\ObjectGroup;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface ObjectGroupRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface ObjectGroupRepositoryInterface
{
    /**
     * Delete all.
     *
     * @return void No value; groups and their memberships are removed.
     */
    public function deleteAll(): void;

    /**
     * Delete empty ones.
     *
     * @return void No value; groups with memberships remain.
     */
    public function deleteEmpty(): void;

    /**
     * Remove an object group after clearing its piggy bank memberships.
     *
     * @param ObjectGroup $objectGroup Object group whose fields or memberships to access.
     *
     * @return void No value; the group is deleted.
     */
    public function destroy(ObjectGroup $objectGroup): void;

    /**
     * List the current user’s ordered object groups.
     *
     * @return Collection<int, ObjectGroup> Object groups belonging to the current user.
     */
    public function get(): Collection;

    /**
     * Read the bills attached to an object group.
     *
     * @param ObjectGroup $objectGroup Object group whose fields or memberships to access.
     *
     * @return Collection<int, \FireflyIII\Models\Bill> Bills currently assigned to the group.
     */
    public function getBills(ObjectGroup $objectGroup): Collection;

    /**
     * Read the piggy banks attached to an object group.
     *
     * @param ObjectGroup $objectGroup Object group whose fields or memberships to access.
     *
     * @return Collection<int, \FireflyIII\Models\PiggyBank> Piggy banks currently assigned to the group.
     */
    public function getPiggyBanks(ObjectGroup $objectGroup): Collection;

    /**
     * Delete all.
     *
     * @return void No value; ordering is saved on the groups.
     */
    public function resetOrder(): void;

    /**
     * Search the user’s object groups by title.
     *
     * @param string $query Title substring to match, or an empty string to skip title filtering.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, ObjectGroup> Up to the requested number of matching object groups.
     */
    public function search(string $query, int $limit): Collection;

    /**
     * Move an object group and shift groups between its old and new positions.
     *
     * @param ObjectGroup $objectGroup Object group whose fields or memberships to access.
     * @param int $newOrder New display position for the group.
     *
     * @return ObjectGroup Saved object group at its new position.
     */
    public function setOrder(ObjectGroup $objectGroup, int $newOrder): ObjectGroup;

    /**
     * Apply a new title or position to an existing object group.
     *
     * @param ObjectGroup $objectGroup Object group whose fields or memberships to access.
     * @param array $data Optional title and order fields.
     *
     * @return ObjectGroup Updated and saved object group.
     */
    public function update(ObjectGroup $objectGroup, array $data): ObjectGroup;
}
