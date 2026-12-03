<?php

/**
 * AttachmentRepositoryInterface.php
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

namespace FireflyIII\Repositories\Attachment;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\Attachment;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface AttachmentRepositoryInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUserGroupById(int $userGroupId)
 * @method setUser(null|Authenticatable|User $user)
 */
interface AttachmentRepositoryInterface
{
    /**
     * Destroy.
     *
     * @param Attachment $attachment Attachment.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroy(Attachment $attachment): bool;

    /**
     * Exists.
     *
     * @param Attachment $attachment Attachment.
     *
     * @return bool True if "exists" applies, false otherwise.
     */
    public function exists(Attachment $attachment): bool;

    /**
     * Get.
     *
     * @return Collection The resulting Collection.
     */
    public function get(): Collection;

    /**
     * Get content.
     *
     * @param Attachment $attachment Attachment.
     *
     * @return string The content.
     */
    public function getContent(Attachment $attachment): string;

    /**
     * Get attachment note text or empty string.
     *
     * @param Attachment $attachment Attachment.
     *
     * @return string|null The note text, or null when there is none.
     */
    public function getNoteText(Attachment $attachment): ?string;

    /**
     * @throws FireflyException
     *
     * @param array $data Data.
     *
     * @return Attachment The resulting Attachment.
     */
    public function store(array $data): Attachment;

    /**
     * Update.
     *
     * @param Attachment $attachment Attachment.
     * @param array $attachmentData Attachment data.
     *
     * @return Attachment The resulting Attachment.
     */
    public function update(Attachment $attachment, array $attachmentData): Attachment;
}
