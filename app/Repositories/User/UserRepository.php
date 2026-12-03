<?php

/**
 * UserRepository.php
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

use Carbon\Carbon;
use Exception;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\BudgetLimit;
use FireflyIII\Models\GroupMembership;
use FireflyIII\Models\InvitedUser;
use FireflyIII\Models\Role;
use FireflyIII\Models\UserGroup;
use FireflyIII\Support\Facades\Preferences;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Override;
use SensitiveParameter;

/**
 * Class UserRepository.
 */
final class UserRepository implements UserRepositoryInterface
{
    /**
     * List user accounts across the installation, newest IDs first.
     *
     * @return Collection<int, User> All users, including blocked accounts, ordered by descending ID.
     */
    #[Override]
    public function all(): Collection
    {
        return User::query()->orderBy('id', 'DESC')->get(['users.*']);
    }

    /**
     * List unblocked user accounts across the installation.
     *
     * @return Collection<int, User> Unblocked users ordered by descending ID.
     */
    #[Override]
    public function allAvailable(): Collection
    {
        return User::query()->orderBy('id', 'DESC')->where('users.blocked', false)->get(['users.*']);
    }

    /**
     * Resolve the named role and attempt to attach it to the user.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param string $role Internal role name to match, such as owner or demo.
     *
     * @return bool False when the role is unknown; true when found, including if the attach query failed and was logged.
     */
    #[Override]
    public function attachRole(User $user, string $role): bool
    {
        $roleObject = Role::query()->where('name', $role)->first();
        if (null === $roleObject) {
            Log::error(sprintf('Could not find role "%s" in attachRole()', $role));

            return false;
        }

        try {
            $user->roles()->attach($roleObject);
        } catch (QueryException $e) {
            // don't care
            Log::error(sprintf('Query exception when giving user a role: %s', $e->getMessage()));
        }

        return true;
    }

    /**
     * This updates the users email address and records some things so it can be confirmed or undone later.
     * The user is blocked until the change is confirmed.
     *
     * @throws Exception
     *
     * @see updateEmail
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param string $newEmail Replacement email address to confirm.
     *
     * @return bool True after saving the email change and blocked status.
     */
    #[Override]
    public function changeEmail(User $user, string $newEmail): bool
    {
        $oldEmail           = $user->email;

        // save old email as pref
        Preferences::setForUser($user, 'previous_email_latest', $oldEmail, true);
        Preferences::setForUser($user, 'previous_email_'.Carbon::now()->format('Y-m-d-H-i-s'), $oldEmail, true);

        // set undo and confirm token:
        Preferences::setForUser($user, 'email_change_undo_token', bin2hex(random_bytes(16)), true);
        Preferences::setForUser($user, 'email_change_confirm_token', bin2hex(random_bytes(16)), true);
        // update user

        $user->email        = $newEmail;
        $user->blocked      = true;
        $user->blocked_code = 'email_changed';
        $user->save();

        return true;
    }

    /**
     * Hash the supplied password and save it on the user account.
     *
     * @param User $user Account whose password hash will be replaced.
     * @param string $password New plaintext password to hash before storing.
     *
     * @return bool True after saving the new password hash.
     */
    #[Override]
    public function changePassword(User $user, #[SensitiveParameter] string $password): bool
    {
        $user->password = bcrypt($password);
        $user->save();

        return true;
    }

    /**
     * Persist a user’s blocked flag and associated reason.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param bool $isBlocked True to block the account; false to mark it unblocked.
     * @param string $code Reason code to store alongside the blocked flag.
     *
     * @return bool True after saving the flags.
     */
    #[Override]
    public function changeStatus(User $user, bool $isBlocked, string $code): bool
    {
        // change blocked status and code:
        $user->blocked      = $isBlocked;
        $user->blocked_code = $code;
        $user->save();

        return true;
    }

    /**
     * Count user accounts in the installation.
     *
     * @return int Number of accounts, including blocked users.
     */
    #[Override]
    public function count(): int
    {
        return $this->all()->count();
    }

    /**
     * Create an installation-wide role definition.
     *
     * @param string $name Internal role key used for lookups.
     * @param string $displayName Human-readable label for the role.
     * @param string $description Text describing the role’s purpose.
     *
     * @return Role Newly persisted role record.
     */
    #[Override]
    public function createRole(string $name, string $displayName, string $description): Role
    {
        return Role::create(['name' => $name, 'display_name' => $displayName, 'description' => $description]);
    }

    /**
     * Remove administrations with no membership records.
     *
     * @return void No value; only administrations with zero memberships are deleted.
     */
    #[Override]
    public function deleteEmptyGroups(): void
    {
        $groups = UserGroup::get();

        /** @var UserGroup $group */
        foreach ($groups as $group) {
            $count = $group->groupMemberships()->count();
            if (0 === $count) {
                Log::info(sprintf('Deleted empty group #%d ("%s")', $group->id, $group->title));
                $group->delete();
            }
        }
    }

    /**
     * Delete an invitation record.
     *
     * @param InvitedUser $invite Persisted invitation to delete.
     *
     * @return void No value; the invitation is removed.
     */
    #[Override]
    public function deleteInvite(InvitedUser $invite): void
    {
        Log::debug(sprintf('Deleting invite #%d', $invite->id));
        $invite->delete();
    }

    /**
     * Delete the user’s memberships and account, then remove administrations that have become empty.
     *
     * @throws Exception
     *
     * @param User $user User account whose fields or memberships are being accessed.
     *
     * @return bool True after deletion and empty-administration cleanup.
     */
    #[Override]
    public function destroy(User $user): bool
    {
        Log::debug(sprintf('Calling delete() on user %d', $user->id));

        $user->groupMemberships()->delete();
        $user->delete();
        $this->deleteEmptyGroups();

        return true;
    }

    /**
     * Look up a user account by numeric ID.
     *
     * @param int $userId Primary key of the user account to retrieve.
     *
     * @return User|null Matching user or null if the ID is unknown.
     */
    #[Override]
    public function find(int $userId): ?User
    {
        return User::find($userId);
    }

    /**
     * Look up a user account by exact email address.
     *
     * @param string $email Full email address used to identify the user.
     *
     * @return User|null First matching user or null when no account matches.
     */
    #[Override]
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    /**
     * Returns the first user in the DB. Generally only works when there is just one.
     *
     * @return User|null First user by ascending ID, or null when no accounts exist.
     */
    #[Override]
    public function first(): ?User
    {
        return User::query()->orderBy('id', 'ASC')->first();
    }

    /**
     * Load invitation records and their inviting users.
     *
     * @return Collection<int, InvitedUser> All stored invitations with the user relation loaded.
     */
    #[Override]
    public function getInvitedUsers(): Collection
    {
        return InvitedUser::query()->with('user')->get();
    }

    /**
     * Look up an installation-wide role by its internal name.
     *
     * @param string $role Internal role name to match, such as owner or demo.
     *
     * @return Role|null Matching role definition, or null if the role does not exist.
     */
    #[Override]
    public function getRole(string $role): ?Role
    {
        return Role::query()->where('name', $role)->first();
    }

    /**
     * Read the internal name of the first role assigned to the user.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     *
     * @return string|null Name of the first assigned role, or null when the user has no roles.
     */
    #[Override]
    public function getRoleByUser(User $user): ?string
    {
        /** @var null|Role $role */
        $role = $user->roles()->first();

        return $role?->name;
    }

    /**
     * Read all role titles for a user’s memberships in the specified administration.
     *
     * @throws FireflyException
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param int $groupId Primary key of the administration in which to check memberships.
     *
     * @return array<string> Administration role titles, empty if the user has no membership; an unknown administration ID causes an exception.
     */
    #[Override]
    public function getRolesInGroup(User $user, int $groupId): array
    {
        /** @var null|UserGroup $group */
        $group       = UserGroup::find($groupId);
        if (null === $group) {
            throw new FireflyException(sprintf('Could not find group #%d', $groupId));
        }
        $memberships = $group->groupMemberships()->where('user_id', $user->id)->get();
        $roles       = [];

        /** @var GroupMembership $membership */
        foreach ($memberships as $membership) {
            $role    = $membership->userRole;
            $roles[] = $role->title;
        }

        return $roles;
    }

    /**
     * Return basic user information.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     *
     * @return array Map of MFA, admin and blocking status, per-record counts, attachment size and count of budgets with positive limits.
     */
    #[Override]
    public function getUserData(User $user): array
    {
        return [
            'has_2fa'             => null !== $user->mfa_secret,
            'is_admin'            => $this->hasRole($user, 'owner'),
            'blocked'             => 1 === (int) $user->blocked,
            'blocked_code'        => $user->blocked_code,
            'accounts'            => $user->accounts()->count(),
            'journals'            => $user->transactionJournals()->count(),
            'transactions'        => $user->transactions()->count(),
            'attachments'         => $user->attachments()->count(),
            'attachments_size'    => $user->attachments()->sum('size'),
            'bills'               => $user->bills()->count(),
            'categories'          => $user->categories()->count(),
            'budgets'             => $user->budgets()->count(),
            'budgets_with_limits' => BudgetLimit::query()
                ->distinct()
                ->leftJoin('budgets', 'budgets.id', '=', 'budget_limits.budget_id')
                ->where('amount', '>', 0)
                ->whereNull('budgets.deleted_at')
                ->where('budgets.user_id', $user->id)
                ->count('budget_limits.budget_id'),
            'rule_groups'         => $user->ruleGroups()->count(),
            'rules'               => $user->rules()->count(),
            'tags'                => $user->tags()->count(),
        ];
    }

    /**
     * Resolve the administrations in which the user has memberships.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     *
     * @return Collection<int, UserGroup> Distinct existing administrations reached through the user’s membership records.
     */
    #[Override]
    public function getUserGroups(User $user): Collection
    {
        $memberships = $user->groupMemberships()->get();
        $set         = [];
        $collection  = new Collection();

        /** @var GroupMembership $membership */
        foreach ($memberships as $membership) {
            /** @var null|UserGroup $group */
            $group = $membership->userGroup()->first();
            if (null !== $group) {
                $groupId       = $group->id;
                if (in_array($groupId, array_keys($set), true)) {
                    continue;
                }
                $set[$groupId] = $group;
            }
        }
        $collection->push(...$set);

        return $collection;
    }

    /**
     * Find users assigned the named role through the role membership table.
     *
     * @param string $role Internal role name to match, such as owner or demo.
     *
     * @return Collection<int, User> User rows joined to the requested role.
     */
    #[Override]
    public function getUsersByRole(string $role): Collection
    {
        return User::leftJoin('role_user', 'role_user.user_id', '=', 'users.id')
            ->leftJoin('roles', 'roles.id', 'role_user.role_id')
            ->where('roles.name', $role)
            ->get()
        ;
    }

    /**
     * Check whether an actual user model has the named role.
     *
     * @param Authenticatable|User|null $user Principal to check; null or a non-User principal does not have the role.
     * @param string $role Internal role name to match, such as owner or demo.
     *
     * @return bool True if a matching role is attached; false for a non-user input or when the role is not assigned.
     */
    #[Override]
    public function hasRole(Authenticatable|User|null $user, string $role): bool
    {
        if (!$user instanceof Authenticatable) {
            return false;
        }
        if ($user instanceof User) {
            /** @var Role $userRole */
            foreach ($user->roles as $userRole) {
                if ($userRole->name === $role) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Create an unredeemed email invitation with a generated code and a two-day expiry.
     *
     * @param Authenticatable|User|null $user User creating the invitation; a null or non-User principal causes an exception.
     * @param string $email Recipient’s full email address.
     *
     * @return InvitedUser Persisted invitation containing the recipient, inviter, code and expiry.
     */
    #[Override]
    public function inviteUser(Authenticatable|User|null $user, string $email): InvitedUser
    {
        if (!$user instanceof User) {
            throw new FireflyException('User is not a User object.');
        }
        $now                  = now(config('app.timezone'));
        $now->addDays(2);
        $invitee              = new InvitedUser();
        $invitee->user()->associate($user);
        $invitee->invite_code = Str::random(64);
        $invitee->email       = $email;
        $invitee->redeemed    = false;
        $invitee->expires     = $now;
        $invitee->expires_tz  = $now->format('e');
        $invitee->save();

        return $invitee;
    }

    /**
     * Mark the matching unredeemed invitation as used.
     *
     * @param string $code Invitation code from the issued invitation.
     *
     * @return void No value; an unknown or already redeemed code changes nothing.
     */
    #[Override]
    public function redeemCode(string $code): void
    {
        $obj = InvitedUser::query()->where('invite_code', $code)->where('redeemed', 0)->first();
        if (null !== $obj) {
            $obj->redeemed = true;
            $obj->save();
        }
    }

    /**
     * Remove any role the user has.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param string $role Internal role name to match, such as owner or demo.
     *
     * @return void No value; an unknown role leaves the account unchanged.
     */
    #[Override]
    public function removeRole(User $user, string $role): void
    {
        $roleObj = $this->getRole($role);
        if (!$roleObj instanceof Role) {
            return;
        }
        $user->roles()->detach($roleObj->id);
    }

    /**
     * Set MFA code.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param string|null $code MFA secret to persist, or null to clear it.
     *
     * @return void No value; the MFA setting is saved on the user.
     */
    #[Override]
    public function setMFACode(User $user, ?string $code): void
    {
        $user->mfa_secret = $code;
        $user->save();
    }

    /**
     * Create a user account and attach a role if requested.
     *
     * @param array $data Email address and optional blocked flag, blocked_code and role name.
     *
     * @return User Newly persisted user.
     */
    #[Override]
    public function store(array $data): User
    {
        $user = User::create([
            'blocked'      => $data['blocked'] ?? false,
            'blocked_code' => $data['blocked_code'] ?? null,
            'email'        => $data['email'],
            'password'     => Str::random(24),
        ]);
        $role = $data['role'] ?? '';
        if ('' !== $role) {
            $this->attachRole($user, $role);
        }

        return $user;
    }

    /**
     * Clear the user’s blocked flag and reason code.
     *
     * @param User $user User account whose fields or memberships are being accessed.
     *
     * @return void No value; the updated account is saved.
     */
    #[Override]
    public function unblockUser(User $user): void
    {
        $user->blocked      = false;
        $user->blocked_code = '';
        $user->save();
    }

    /**
     * Update user info.
     *
     * @throws FireflyException
     *
     * @param User $user User account whose fields or memberships are being accessed.
     * @param array $data Optional email, blocked flag, blocked_code and role; an empty role removes owner and demo roles.
     *
     * @return User Updated user account.
     */
    #[Override]
    public function update(User $user, array $data): User
    {
        $this->updateEmail($user, $data['email'] ?? '');
        if (array_key_exists('blocked', $data) && is_bool($data['blocked'])) {
            $user->blocked = $data['blocked'];
        }
        if (array_key_exists('blocked_code', $data) && '' !== $data['blocked_code'] && is_string($data['blocked_code'])) {
            $user->blocked_code = $data['blocked_code'];
        }
        if (array_key_exists('role', $data) && '' === $data['role']) {
            $this->removeRole($user, 'owner');
            $this->removeRole($user, 'demo');
        }

        $user->save();

        return $user;
    }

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
    #[Override]
    public function updateEmail(User $user, string $newEmail): bool
    {
        if ('' === $newEmail) {
            return true;
        }
        $oldEmail    = $user->email;

        // save old email as pref
        Preferences::setForUser($user, 'admin_previous_email_latest', $oldEmail, true);
        Preferences::setForUser($user, 'admin_previous_email_'.Carbon::now()->format('Y-m-d-H-i-s'), $oldEmail, true);

        $user->email = $newEmail;
        $user->save();

        return true;
    }

    /**
     * Check for an unredeemed invitation whose expiration is after the start of today.
     *
     * @param string $code Invitation code to look up.
     *
     * @return bool True if a matching unused code passes the expiration check; false otherwise.
     */
    #[Override]
    public function validateInviteCode(string $code): bool
    {
        $now     = today(config('app.timezone'));
        $invitee = InvitedUser::query()->where('invite_code', $code)->where('expires', '>', $now->format('Y-m-d H:i:s'))->where('redeemed', 0)->first();

        return null !== $invitee;
    }
}
