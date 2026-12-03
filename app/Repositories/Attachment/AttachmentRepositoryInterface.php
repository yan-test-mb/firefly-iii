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
     * Remove a stored attachment file and delete its record.
     *
     * @param Attachment $attachment Attachment whose storage path and database record should be removed.
     *
     * @return true True after deleting the model; failure to delete the upload file is caught without changing the return value.
     */
    public function destroy(Attachment $attachment): bool;

    /**
     * Check the upload disk for the attachment’s stored file.
     *
     * @param Attachment $attachment Attachment whose generated storage filename is checked.
     *
     * @return bool True if the file exists on the upload disk, false if it does not.
     */
    public function exists(Attachment $attachment): bool;

    /**
     * List attachment records belonging to the repository user.
     *
     * @return Collection<int, Attachment> User-owned attachment records, regardless of whether the upload is present on disk.
     */
    public function get(): Collection;

    /**
     * Read the upload and decrypt it when it was stored encrypted.
     *
     * @param Attachment $attachment Attachment identifying the file to open on the upload disk.
     *
     * @return string File bytes, decrypted when possible, as originally stored if decryption fails, or an empty string when the file is absent.
     */
    public function getContent(Attachment $attachment): string;

    /**
     * Get attachment note text or empty string.
     *
     * @param Attachment $attachment Attachment whose notes relationship is queried.
     *
     * @return string|null Text of the first note, or null if the attachment has no note.
     */
    public function getNoteText(Attachment $attachment): ?string;

    /**
     * Create the metadata record for an attachment owned by the repository user.
     *
     * @throws FireflyException
     *
     * @param array<string, mixed> $data Attachment metadata including title, filename, attachable model type and ID, and optional notes.
     *
     * @return Attachment Newly saved attachment record; the file contents are not returned.
     */
    public function store(array $data): Attachment;

    /**
     * Update attachment metadata and its optional note.
     *
     * @param Attachment $attachment Persisted attachment to change.
     * @param array<string, mixed> $attachmentData Changes to title, nonempty filename, attachable_type and attachable_id together, or notes.
     *
     * @return Attachment Refreshed attachment after saving the supplied fields.
     */
    public function update(Attachment $attachment, array $attachmentData): Attachment;
}
