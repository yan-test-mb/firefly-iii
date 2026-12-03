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
     * @return Collection<int, User> All users, including blocked accounts, ordered by descending ID.
     */
    public function all(): Collection;

    /**
     * All users that are not blocked.
     *
     * @return Collection<int, User> Unblocked users ordered by descending ID.
     */
    public function allAvailable(): Collection;

    /**
     * Gives a user a role.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param string $role Internal role name to match, such as owner or demo.
     *
     * @return bool False when the role is unknown; true when found, including if the attach query failed and was logged.
     */
    public function attachRole(User $user, string $role): bool;

    /**
     * This updates the users email address and records some things so it can be confirmed or undone later.
     * The user is blocked until the change is confirmed.
     *
     * @see updateEmail
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param string $newEmail Replacement email address to confirm.
     *
     * @return bool True after saving the email change and blocked status.
     */
    public function changeEmail(User $user, string $newEmail): bool;

    /**
     * Hash the supplied password and save it on the user account.
     *
     * @param User $user Account whose password hash will be replaced.
     * @param string $password New plaintext password to hash before storing.
     *
     * @return bool True after saving the new password hash.
     */
    public function changePassword(User $user, #[SensitiveParameter] string $password);

    /**
     * Persist a user’s blocked flag and associated reason.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param bool $isBlocked True to block the account; false to mark it unblocked.
     * @param string $code Reason code to store alongside the blocked flag.
     *
     * @return bool True after saving the flags.
     */
    public function changeStatus(User $user, bool $isBlocked, string $code): bool;

    /**
     * Returns a count of all users.
     *
     * @return int Number of accounts, including blocked users.
     */
    public function count(): int;

    /**
     * Create an installation-wide role definition.
     *
     * @param string $name Internal role key used for lookups.
     * @param string $displayName Human-readable label for the role.
     * @param string $description Text describing the role’s purpose.
     *
     * @return Role Newly persisted role record.
     */
    public function createRole(string $name, string $displayName, string $description): Role;

    /**
     * Remove administrations with no membership records.
     *
     * @return void No value; only administrations with zero memberships are deleted.
     */
    public function deleteEmptyGroups(): void;

    /**
     * Delete an invitation record.
     *
     * @param InvitedUser $invite Persisted invitation to delete.
     *
     * @return void No value; the invitation is removed.
     */
    public function deleteInvite(InvitedUser $invite): void;

    /**
     * Delete the user’s memberships and account, then remove administrations that have become empty.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     *
     * @return bool True after deletion and empty-administration cleanup.
     */
    public function destroy(User $user): bool;

    /**
     * Look up a user account by numeric ID.
     *
     * @param int $userId Primary key of the user account to retrieve.
     *
     * @return User|null Matching user or null if the ID is unknown.
     */
    public function find(int $userId): ?User;

    /**
     * Look up a user account by exact email address.
     *
     * @param string $email Full email address used to identify the user.
     *
     * @return User|null First matching user or null when no account matches.
     */
    public function findByEmail(string $email): ?User;

    /**
     * Returns the first user in the DB. Generally only works when there is just one.
     *
     * @return User|null First user by ascending ID, or null when no accounts exist.
     */
    public function first(): ?User;

    /**
     * Load invitation records and their inviting users.
     *
     * @return Collection<int, InvitedUser> All stored invitations with the user relation loaded.
     */
    public function getInvitedUsers(): Collection;

    /**
     * Look up an installation-wide role by its internal name.
     *
     * @param string $role Internal role name to match, such as owner or demo.
     *
     * @return Role|null Matching role definition, or null if the role does not exist.
     */
    public function getRole(string $role): ?Role;

    /**
     * Read the internal name of the first role assigned to the user.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     *
     * @return string|null Name of the first assigned role, or null when the user has no roles.
     */
    public function getRoleByUser(User $user): ?string;

    /**
     * Read all role titles for a user’s memberships in the specified administration.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param int $groupId Primary key of the administration in which to check memberships.
     *
     * @return array<string> Administration role titles, empty if the user has no membership; an unknown administration ID causes an exception.
     */
    public function getRolesInGroup(User $user, int $groupId): array;

    /**
     * Return basic user information.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     *
     * @return array Map of MFA, admin and blocking status, per-record counts, attachment size and count of budgets with positive limits.
     */
    public function getUserData(User $user): array;

    /**
     * Resolve the administrations in which the user has memberships.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     *
     * @return Collection<int, UserGroup> Distinct existing administrations reached through the user’s membership records.
     */
    public function getUserGroups(User $user): Collection;

    /**
     * Find users assigned the named role through the role membership table.
     *
     * @param string $role Internal role name to match, such as owner or demo.
     *
     * @return Collection<int, User> User rows joined to the requested role.
     */
    public function getUsersByRole(string $role): Collection;

    /**
     * Check whether an actual user model has the named role.
     *
     * @param Authenticatable|User|null $user Principal to check; null or a non-User principal does not have the role.
     * @param string $role Internal role name to match, such as owner or demo.
     *
     * @return bool True if a matching role is attached; false for a non-user input or when the role is not assigned.
     */
    public function hasRole(Authenticatable|User|null $user, string $role): bool;

    /**
     * Create an unredeemed email invitation with a generated code and a two-day expiry.
     *
     * @param Authenticatable|User|null $user User creating the invitation; a null or non-User principal causes an exception.
     * @param string $email Recipient’s full email address.
     *
     * @return InvitedUser Persisted invitation containing the recipient, inviter, code and expiry.
     */
    public function inviteUser(Authenticatable|User|null $user, string $email): InvitedUser;

    /**
     * Mark the matching unredeemed invitation as used.
     *
     * @param string $code Invitation code from the issued invitation.
     *
     * @return void No value; an unknown or already redeemed code changes nothing.
     */
    public function redeemCode(string $code): void;

    /**
     * Remove any role the user has.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param string $role Internal role name to match, such as owner or demo.
     *
     * @return void No value; an unknown role leaves the account unchanged.
     */
    public function removeRole(User $user, string $role): void;

    /**
     * Set MFA code.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param string|null $code MFA secret to persist, or null to clear it.
     *
     * @return void No value; the MFA setting is saved on the user.
     */
    public function setMFACode(User $user, ?string $code): void;

    /**
     * Create a user account and attach a role if requested.
     *
     * @param array $data Email address and optional blocked flag, blocked_code and role name.
     *
     * @return User Newly persisted user.
     */
    public function store(array $data): User;

    /**
     * Clear the user’s blocked flag and reason code.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     *
     * @return void No value; the updated account is saved.
     */
    public function unblockUser(User $user): void;

    /**
     * Update user info.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param array $data Optional email, blocked flag, blocked_code and role; an empty role removes owner and demo roles.
     *
     * @return User Updated user account.
     */
    public function update(User $user, array $data): User;

    /**
     * This updates the users email address. Same as changeEmail just without most logging. This makes sure that the
     * undo/confirm routine can't catch this one. The user is NOT blocked.
     *
     * @see changeEmail
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param string $newEmail Replacement email address, or an empty string to leave the current address unchanged.
     *
     * @return bool True after saving the replacement, or when no replacement was supplied.
     */
    public function updateEmail(User $user, string $newEmail): bool;

    /**
     * Check for an unredeemed invitation whose expiration is after the start of today.
     *
     * @param string $code Invitation code to look up.
     *
     * @return bool True if a matching unused code passes the expiration check; false otherwise.
     */
    public function validateInviteCode(string $code): bool;
}
