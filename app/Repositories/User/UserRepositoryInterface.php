<?php

/**
 * UserRepositoryInterface.php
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

namespace FireflyIII\Repositories\User;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\InvitedUser;
use FireflyIII\Models\Role;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use SensitiveParameter;

/**
 * Interface UserRepositoryInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface UserRepositoryInterface
{
    /**
     * Returns a collection of all users.
     *
     * @return Collection The resulting Collection.
     */
    public function all(): Collection;

    /**
     * All users that are not blocked.
     *
     * @return Collection The resulting Collection.
     */
    public function allAvailable(): Collection;

    /**
     * Gives a user a role.
     *
     * @param User $user User.
     * @param string $role Role.
     *
     * @return bool True on success, false otherwise.
     */
    public function attachRole(User $user, string $role): bool;

    /**
     * This updates the users email address and records some things so it can be confirmed or undone later.
     * The user is blocked until the change is confirmed.
     *
     * @see updateEmail
     *
     * @param User $user User.
     * @param string $newEmail New email.
     *
     * @return bool True on success, false otherwise.
     */
    public function changeEmail(User $user, string $newEmail): bool;

    /**
     * @return mixed
     *
     * @param User $user User.
     */
    public function changePassword(User $user, #[SensitiveParameter] string $password);

    /**
     * Change status.
     *
     * @param User $user User.
     * @param bool $isBlocked Is blocked.
     * @param string $code Code.
     *
     * @return bool True on success, false otherwise.
     */
    public function changeStatus(User $user, bool $isBlocked, string $code): bool;

    /**
     * Returns a count of all users.
     *
     * @return int The resulting int.
     */
    public function count(): int;

    /**
     * Create role.
     *
     * @param string $name Name.
     * @param string $displayName Display name.
     * @param string $description Description.
     *
     * @return Role The role.
     */
    public function createRole(string $name, string $displayName, string $description): Role;

    /**
     * Delete empty groups.
     *
     * @return void Nothing is returned.
     */
    public function deleteEmptyGroups(): void;

    /**
     * Delete invite.
     *
     * @param InvitedUser $invite Invite.
     *
     * @return void Nothing is returned.
     */
    public function deleteInvite(InvitedUser $invite): void;

    /**
     * Destroy.
     *
     * @param User $user User.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroy(User $user): bool;

    /**
     * Find.
     *
     * @param int $userId User ID.
     *
     * @return User|null The resulting User, or null when there is none.
     */
    public function find(int $userId): ?User;

    /**
     * Find by email.
     *
     * @param string $email Email.
     *
     * @return User|null The User by email, or null when there is none.
     */
    public function findByEmail(string $email): ?User;

    /**
     * Returns the first user in the DB. Generally only works when there is just one.
     *
     * @return User|null The resulting User, or null when there is none.
     */
    public function first(): ?User;

    /**
     * Get invited users.
     *
     * @return Collection The invited users.
     */
    public function getInvitedUsers(): Collection;

    /**
     * Get role.
     *
     * @param string $role Role.
     *
     * @return Role|null The role, or null when there is none.
     */
    public function getRole(string $role): ?Role;

    /**
     * Get role by user.
     *
     * @param User $user User.
     *
     * @return string|null The role by user, or null when there is none.
     */
    public function getRoleByUser(User $user): ?string;

    /**
     * Get roles in group.
     *
     * @param User $user User.
     * @param int $groupId Group ID.
     *
     * @return array The roles in group.
     */
    public function getRolesInGroup(User $user, int $groupId): array;

    /**
     * Return basic user information.
     *
     * @param User $user User.
     *
     * @return array The user data.
     */
    public function getUserData(User $user): array;

    /**
     * Get user groups.
     *
     * @param User $user User.
     *
     * @return Collection The user groups.
     */
    public function getUserGroups(User $user): Collection;

    /**
     * Get users by role.
     *
     * @param string $role Role.
     *
     * @return Collection The users by role.
     */
    public function getUsersByRole(string $role): Collection;

    /**
     * Has role.
     *
     * @param Authenticatable|User|null $user User.
     * @param string $role Role.
     *
     * @return bool True if "has role" applies, false otherwise.
     */
    public function hasRole(Authenticatable|User|null $user, string $role): bool;

    /**
     * Invite user.
     *
     * @param Authenticatable|User|null $user User.
     * @param string $email Email.
     *
     * @return InvitedUser The resulting InvitedUser.
     */
    public function inviteUser(Authenticatable|User|null $user, string $email): InvitedUser;

    /**
     * Redeem code.
     *
     * @param string $code Code.
     *
     * @return void Nothing is returned.
     */
    public function redeemCode(string $code): void;

    /**
     * Remove any role the user has.
     *
     * @param User $user User.
     * @param string $role Role.
     *
     * @return void Nothing is returned.
     */
    public function removeRole(User $user, string $role): void;

    /**
     * Set MFA code.
     *
     * @param User $user User.
     * @param string|null $code Code.
     *
     * @return void Nothing is returned.
     */
    public function setMFACode(User $user, ?string $code): void;

    /**
     * Store.
     *
     * @param array $data Data.
     *
     * @return User The resulting User.
     */
    public function store(array $data): User;

    /**
     * Unblock user.
     *
     * @param User $user User.
     *
     * @return void Nothing is returned.
     */
    public function unblockUser(User $user): void;

    /**
     * Update user info.
     *
     * @param User $user User.
     * @param array $data Data.
     *
     * @return User The resulting User.
     */
    public function update(User $user, array $data): User;

    /**
     * This updates the users email address. Same as changeEmail just without most logging. This makes sure that the
     * undo/confirm routine can't catch this one. The user is NOT blocked.
     *
     * @see changeEmail
     *
     * @param User $user User.
     * @param string $newEmail New email.
     *
     * @return bool True on success, false otherwise.
     */
    public function updateEmail(User $user, string $newEmail): bool;

    /**
     * Validate invite code.
     *
     * @param string $code Code.
     *
     * @return bool True on success, false otherwise.
     */
    public function validateInviteCode(string $code): bool;
}
