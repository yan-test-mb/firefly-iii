<?php

/**
 * AttachmentRepository.php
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

use Exception;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Factory\AttachmentFactory;
use FireflyIII\Helpers\Attachments\AttachmentHelperInterface;
use FireflyIII\Models\Attachment;
use FireflyIII\Models\Note;
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use FireflyIII\Support\System\SafeDecrypter;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToDeleteFile;
use LogicException;
use Override;

/**
 * Class AttachmentRepository.
 */
final class AttachmentRepository implements AttachmentRepositoryInterface, UserGroupInterface
{
    use UserGroupTrait;

    /**
     * Remove a stored attachment file and delete its record.
     *
     * @throws Exception
     *
     * @param Attachment $attachment Attachment whose storage path and database record should be removed.
     *
     * @return true True after deleting the model; failure to delete the upload file is caught without changing the return value.
     */
    #[Override]
    public function destroy(Attachment $attachment): bool
    {
        /** @var AttachmentHelperInterface $helper */
        $helper = app(AttachmentHelperInterface::class);

        $path   = $helper->getAttachmentLocation($attachment);

        try {
            Storage::disk('upload')->delete($path);
        } catch (UnableToDeleteFile $e) {
            Log::error(sprintf('Unable to delete file "%s": %s', $path, $e->getMessage()));
        }
        $attachment->delete();

        return true;
    }

    /**
     * Check the upload disk for the attachment’s stored file.
     *
     * @param Attachment $attachment Attachment whose generated storage filename is checked.
     *
     * @return bool True if the file exists on the upload disk, false if it does not.
     */
    #[Override]
    public function exists(Attachment $attachment): bool
    {
        /** @var Storage $disk */
        $disk = Storage::disk('upload');

        return $disk->exists($attachment->fileName());
    }

    /**
     * List attachment records belonging to the repository user.
     *
     * @return Collection<int, Attachment> User-owned attachment records, regardless of whether the upload is present on disk.
     */
    #[Override]
    public function get(): Collection
    {
        return $this->user->attachments()->get();
    }

    /**
     * Read the upload and decrypt it when it was stored encrypted.
     *
     * @param Attachment $attachment Attachment identifying the file to open on the upload disk.
     *
     * @return string File bytes, decrypted when possible, as originally stored if decryption fails, or an empty string when the file is absent.
     */
    #[Override]
    public function getContent(Attachment $attachment): string
    {
        // create a disk.
        $disk               = Storage::disk('upload');
        $file               = $attachment->fileName();
        $unencryptedContent = '';

        if ($disk->exists($file)) {
            $encryptedContent = (string) $disk->get($file);

            try {
                $unencryptedContent = SafeDecrypter::decryptString($encryptedContent); // verified
            } catch (DecryptException $e) {
                Log::debug(sprintf('Could not decrypt attachment #%d but this is fine: %s', $attachment->id, $e->getMessage()));
                $unencryptedContent = $encryptedContent;
            }
        }

        return $unencryptedContent;
    }

    /**
     * Get attachment note text or empty string.
     *
     * @param Attachment $attachment Attachment whose notes relationship is queried.
     *
     * @return string|null Text of the first note, or null if the attachment has no note.
     */
    #[Override]
    public function getNoteText(Attachment $attachment): ?string
    {
        $note = $attachment->notes()->first();
        if (null !== $note) {
            return (string) $note->text;
        }

        return null;
    }

    /**
     * Create the metadata record for an attachment owned by the repository user.
     *
     * @throws FireflyException
     *
     * @param array<string, mixed> $data Attachment metadata including title, filename, attachable model type and ID, and optional notes.
     *
     * @return Attachment Newly saved attachment record; the file contents are not returned.
     */
    #[Override]
    public function store(array $data): Attachment
    {
        /** @var AttachmentFactory $factory */
        $factory = app(AttachmentFactory::class);
        $factory->setUser($this->user);

        return $factory->create($data);
    }

    /**
     * Update attachment metadata and its optional note.
     *
     * @param Attachment $attachment Persisted attachment to change.
     * @param array<string, mixed> $data Changes to title, nonempty filename, attachable_type and attachable_id together, or notes.
     *
     * @return Attachment Refreshed attachment after saving the supplied fields.
     */
    #[Override]
    public function update(Attachment $attachment, array $data): Attachment
    {
        if (array_key_exists('title', $data)) {
            $attachment->title = $data['title'];
        }

        if (array_key_exists('filename', $data) && '' !== (string) $data['filename'] && $data['filename'] !== $attachment->filename) {
            $attachment->filename = $data['filename'];
        }
        // update model (move attachment)
        // should be validated already:
        if (array_key_exists('attachable_type', $data) && array_key_exists('attachable_id', $data)) {
            $attachment->attachable_id   = (int) $data['attachable_id'];
            $attachment->attachable_type = sprintf('FireflyIII\Models\%s', $data['attachable_type']);
        }

        $attachment->save();
        $attachment->refresh();
        if (array_key_exists('notes', $data)) {
            $this->updateNote($attachment, (string) $data['notes']);
        }

        return $attachment;
    }

    /**
     * Save or clear the first note attached to a file record.
     *
     * @param Attachment $attachment Attachment whose note should be created, updated or removed.
     * @param string $note Replacement note text, trimmed on save; an empty string requests deletion.
     *
     * @return true True after the note operation; a caught deletion LogicException does not change the return value.
     */
    public function updateNote(Attachment $attachment, string $note): bool
    {
        if ('' === $note) {
            $dbNote = $attachment->notes()->first();
            if (null !== $dbNote) {
                try {
                    $dbNote->delete();
                } catch (LogicException $e) {
                    Log::error($e->getMessage());
                }
            }

            return true;
        }
        $dbNote       = $attachment->notes()->first();
        if (null === $dbNote) {
            $dbNote = new Note();
            $dbNote->noteable()->associate($attachment);
        }
        $dbNote->text = trim($note);
        $dbNote->save();

        return true;
    }
}
