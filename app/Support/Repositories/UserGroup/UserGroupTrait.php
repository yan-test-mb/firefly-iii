<?php

/*
 * UserGroupTrait.php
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

namespace FireflyIII\Support\Repositories\UserGroup;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\GroupMembership;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Log;

/**
 * Trait UserGroupTrait
 */
trait UserGroupTrait
{
    protected ?User      $user      = null;
    protected ?UserGroup $userGroup = null;

    /**
     * Checks that the repository user has a role in the current financial administration.
     *
     * @param UserRoleEnum $role The role required, such as read-only or full access.
     *
     * @return bool True when the user has that role, or the owner or full role, in the administration; false otherwise.
     */
    public function checkUserGroupAccess(UserRoleEnum $role): bool
    {
        $result = $this->user->hasRoleInGroupOrOwner($this->userGroup, $role);
        if ($result) {
            Log::debug(sprintf('User #%d has role %s in group #%d or is owner/full.', $this->user->id, $role->value, $this->userGroup->id));

            return true;
        }
        Log::warning(sprintf('User #%d DOES NOT have role %s in group #%d.', $this->user->id, $role->value, $this->userGroup->id));

        return false;
    }

    /**
     * Returns the user the repository works for.
     *
     * @return User|null The user, or null when none is set.
     */
    public function getUser(): ?User
    {
        return $this->user;
    }

    /**
     * Returns the financial administration the repository works in.
     *
     * @return UserGroup|null The administration, or null when none is set.
     */
    public function getUserGroup(): ?UserGroup
    {
        return $this->userGroup;
    }

    /**
     * @throws FireflyException
     *
     * @param Authenticatable|User|null $user The user; a FireflyException is thrown when it is not a User or has no administration.
     *
     * @return void Nothing is returned.
     */
    public function setUser(Authenticatable|User|null $user): void
    {
        if ($user instanceof User) {
            $this->user      = $user;
            if (null === $user->userGroup) {
                throw new FireflyException(sprintf('User #%d ("%s") has no user group.', $user->id, $user->email));
            }
            $this->userGroup = $user->userGroup;

            return;
        }
        $class = $user instanceof Authenticatable ? $user::class : 'NULL';

        throw new FireflyException(sprintf('Object is %s, not User.', $class));
    }

    /**
     * TODO This method does not check if the user has access to this particular user group.
     *
     * @param UserGroup $userGroup The financial administration.
     *
     * @return void Nothing is returned.
     */
    public function setUserGroup(UserGroup $userGroup): void
    {
        if (null === $this->user) {
            Log::warning(sprintf('User is not set in repository %s. This does not have to be a problem.', static::class));
        }
        $this->userGroup = $userGroup;
    }

    /**
     * @throws FireflyException
     *
     * @param int $userGroupId The ID of the administration; a FireflyException is thrown when the user is not a member or it does not exist.
     *
     * @return void Nothing is returned.
     */
    public function setUserGroupById(int $userGroupId): void
    {
        $memberships = GroupMembership::query()->where('user_id', $this->user->id)->where('user_group_id', $userGroupId)->count();
        if (0 === $memberships) {
            throw new FireflyException(sprintf('User #%d has no access to administration #%d', $this->user->id, $userGroupId));
        }

        /** @var null|UserGroup $userGroup */
        $userGroup   = UserGroup::find($userGroupId);
        if (null === $userGroup) {
            throw new FireflyException(sprintf('Cannot find administration for user #%d', $this->user->id));
        }
        $this->setUserGroup($userGroup);
    }
}
