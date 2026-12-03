<?php

/**
 * IsTransferAccount.php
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

namespace FireflyIII\Rules;

use Closure;
use FireflyIII\Models\UserGroup;
use FireflyIII\Repositories\User\UserRepositoryInterface;
use FireflyIII\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Log;
use Override;

/**
 * Class IsDefaultUserGroupName
 */
final class IsDefaultUserGroupName implements ValidationRule
{
    /**
     * Select the administration whose current title and ownership will be checked.
     *
     * @param UserGroup $userGroup Administration the authenticated user is trying to rename.
     */
    public function __construct(
        private readonly UserGroup $userGroup
    ) {}

    /**
     * Prevent an owner from renaming their administration while its title matches their email address.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param string $attribute Name of the field under validation (not used by this rule).
     * @param mixed $value Proposed administration title, unused because the rule checks the existing title.
     * @param Closure $fail Laravel callback used to record a validation error for this field.
     *
     * @return void No value; validation errors are reported through the failure callback.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        Log::debug(sprintf('Now in %s(%s)', __METHOD__, $value));

        // are you owner of this group and the name is the same? fail.
        /** @var User $user */
        $user      = auth()->user();

        /** @var UserRepositoryInterface $userRepos */
        $userRepos = app(UserRepositoryInterface::class);

        $roles     = $userRepos->getRolesInGroup($user, $this->userGroup->id);
        if ($this->userGroup->title === $user->email && in_array('owner', $roles, true)) {
            $fail('validation.administration_owner_rename')->translate();
        }
    }
}
