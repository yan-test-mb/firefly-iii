<?php

/**
 * AttachmentHelperInterface.php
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

namespace FireflyIII\Helpers\Attachments;

use FireflyIII\Models\Attachment;
use Illuminate\Support\Collection;
use Illuminate\Support\MessageBag;

/**
 * Interface AttachmentHelperInterface.
 */
interface AttachmentHelperInterface
{
    /**
     * Retrieve the decoded bytes of a stored attachment.
     *
     * Get content of an attachment.
     *
     * @param Attachment $attachment Attachment record identifying the stored file.
     *
     * @return string Decrypted file bytes, or the stored bytes if decryption fails.
     */
    public function getAttachmentContent(Attachment $attachment): string;

    /**
     * Resolve an attachment's file path on the upload disk.
     *
     * Get the location of an attachment.
     *
     * @param Attachment $attachment Attachment record identifying the file on the upload disk.
     *
     * @return string Path rooted at the upload disk.
     */
    public function getAttachmentLocation(Attachment $attachment): string;

    /**
     * Retrieve records for attachments handled during upload processing.
     *
     * Get all attachments.
     *
     * @return Collection<int,Attachment> Attachment models recorded by the helper during uploads.
     */
    public function getAttachments(): Collection;

    /**
     * Retrieve errors reported during attachment processing.
     *
     * Get all errors.
     *
     * @return MessageBag Message bag of errors collected while processing uploads.
     */
    public function getErrors(): MessageBag;

    /**
     * Retrieve messages reported during attachment processing.
     *
     * Get all messages/
     *
     * @return MessageBag Message bag of messages collected while processing uploads.
     */
    public function getMessages(): MessageBag;

    /**
     * Store raw API upload bytes for an existing attachment record.
     *
     * Uploads a file as a string.
     *
     * @param Attachment $attachment Existing attachment record to update after writing the file.
     * @param string $content Raw file bytes from the API upload.
     *
     * @return bool True if the file is stored and the record is updated; false if the bytes are empty, the MIME type is disallowed, or preparing or writing the upload fails.
     */
    public function saveAttachmentFromApi(Attachment $attachment, string $content): bool;

    /**
     * Process uploaded files for an Eloquent record.
     *
     * Save attachments that got uploaded.
     *
     * @param object $model Eloquent record receiving the attachments; other objects are rejected.
     * @param array|null $files Uploaded files, with null entries skipped, or null when no files were submitted.
     *
     * @return bool True after processing an Eloquent record even if no files were submitted; false when the object is not an Eloquent model.
     */
    public function saveAttachmentsForModel(object $model, ?array $files): bool;
}
