<?php

/*
 * AttachmentCollection.php
 * Copyright (c) 2022 james@firefly-iii.org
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

namespace FireflyIII\Helpers\Collector\Extensions;

use FireflyIII\Helpers\Collector\GroupCollectorInterface;
use FireflyIII\Models\Attachment;
use FireflyIII\Models\TransactionJournal;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Support\Facades\Log;

/**
 * Trait AttachmentCollection
 */
trait AttachmentCollection
{
    /**
     * Filter transactions to those with an attachment whose filename or title contains the given text (case-insensitive).
     *
     * @param string $name Substring to search for in attachment filenames and titles.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNameContains(string $name): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();

        /**
         * @param array $object
         *
         * @return bool
         */
        $filter              = static function (array $object) use ($name): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    $result
                        = str_contains(strtolower((string) $attachment['filename']), strtolower($name))
                        || str_contains(strtolower((string) $attachment['title']), strtolower($name));
                    if ($result) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose filename and title do not contain the given text (case-insensitive).
     *
     * @param string $name Substring that must not appear in the attachment filename or title.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNameDoesNotContain(string $name): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();

        /**
         * @param array $object
         *
         * @return bool
         *
         * @SuppressWarnings("PHPMD.UnusedFormalParameter")
         */
        $filter              = static function (array $object) use ($name): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    $result
                        = !str_contains(strtolower((string) $attachment['filename']), strtolower($name))
                        && !str_contains(strtolower((string) $attachment['title']), strtolower($name));
                    if ($result) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose filename and title do not end with the given text (case-insensitive).
     *
     * @param string $name Suffix that the attachment filename and title must not end with.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNameDoesNotEnd(string $name): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();

        /**
         * @param array $object
         *
         * @return bool
         *
         * @SuppressWarnings("PHPMD.UnusedFormalParameter")
         */
        $filter              = static function (array $object) use ($name): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    $result
                        = !str_ends_with(strtolower((string) $attachment['filename']), strtolower($name))
                        && !str_ends_with(strtolower((string) $attachment['title']), strtolower($name));
                    if ($result) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose filename and title do not start with the given text (case-insensitive).
     *
     * @param string $name Prefix that the attachment filename and title must not start with.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNameDoesNotStart(string $name): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();

        /**
         * @param array $object
         *
         * @return bool
         *
         * @SuppressWarnings("PHPMD.UnusedFormalParameter")
         */
        $filter              = static function (array $object) use ($name): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    $result
                        = !str_starts_with(strtolower((string) $attachment['filename']), strtolower($name))
                        && !str_starts_with(strtolower((string) $attachment['title']), strtolower($name));
                    if ($result) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose filename or title ends with the given text (case-insensitive).
     *
     * @param string $name Suffix to match against attachment filenames and titles.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNameEnds(string $name): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();
        $filter              = static function (array $object) use ($name): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    $result
                        = str_ends_with(strtolower((string) $attachment['filename']), strtolower($name))
                        || str_ends_with(strtolower((string) $attachment['title']), strtolower($name));
                    if ($result) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose filename or title matches the given string exactly.
     *
     * @param string $name Exact filename or title to match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNameIs(string $name): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();
        $filter              = static function (array $object) use ($name): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    $result = $attachment['filename'] === $name || $attachment['title'] === $name;
                    if ($result) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose filename and title do not equal the given string.
     *
     * @param string $name Exact filename or title to exclude.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNameIsNot(string $name): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();
        $filter              = static function (array $object) use ($name): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    $result = $attachment['filename'] !== $name && $attachment['title'] !== $name;
                    if ($result) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose filename or title starts with the given text (case-insensitive).
     *
     * @param string $name Prefix to match against attachment filenames and titles.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNameStarts(string $name): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();
        $filter              = static function (array $object) use ($name): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    $result
                        = str_starts_with(strtolower((string) $attachment['filename']), strtolower($name))
                        || str_starts_with(strtolower((string) $attachment['title']), strtolower($name));
                    if ($result) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose non-empty notes equal the given text.
     *
     * @param string $value Exact attachment note text to match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNotesAre(string $value): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();
        $filter              = static function (array $object) use ($value): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    /** @var null|Attachment $object */
                    $object = auth()->user()->attachments()->find($attachment['id']);
                    $notes  = (string) $object?->notes()->first()?->text;
                    if ('' !== $notes && $notes === $value) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose non-empty notes do not equal the given text.
     *
     * @param string $value Exact attachment note text to exclude.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNotesAreNot(string $value): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();
        $filter              = static function (array $object) use ($value): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    /** @var null|Attachment $object */
                    $object = auth()->user()->attachments()->find($attachment['id']);
                    $notes  = (string) $object?->notes()->first()?->text;
                    if ('' !== $notes && $notes !== $value) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose non-empty notes contain the given text (case-insensitive).
     *
     * @param string $value Substring to search for in attachment notes.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNotesContains(string $value): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();
        $filter              = static function (array $object) use ($value): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    /** @var null|Attachment $object */
                    $object = auth()->user()->attachments()->find($attachment['id']);
                    $notes  = (string) $object?->notes()->first()?->text;
                    if ('' !== $notes && str_contains(strtolower($notes), strtolower($value))) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose non-empty notes do not contain the given text (case-insensitive).
     *
     * @param string $value Substring that must not appear in attachment notes.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNotesDoNotContain(string $value): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();
        $filter              = static function (array $object) use ($value): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    /** @var null|Attachment $object */
                    $object = auth()->user()->attachments()->find($attachment['id']);
                    $notes  = (string) $object?->notes()->first()?->text;
                    if ('' !== $notes && !str_contains(strtolower($notes), strtolower($value))) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose non-empty notes do not end with the given text (case-insensitive).
     *
     * @param string $value Suffix that attachment notes must not end with.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNotesDoNotEnd(string $value): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();
        $filter              = static function (array $object) use ($value): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    /** @var null|Attachment $object */
                    $object = auth()->user()->attachments()->find($attachment['id']);
                    $notes  = (string) $object?->notes()->first()?->text;

                    if ('' !== $notes && !str_ends_with(strtolower($notes), strtolower($value))) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose non-empty notes do not start with the given text (case-insensitive).
     *
     * @param string $value Prefix that attachment notes must not start with.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNotesDoNotStart(string $value): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();
        $filter              = static function (array $object) use ($value): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    /** @var null|Attachment $object */
                    $object = auth()->user()->attachments()->find($attachment['id']);
                    $notes  = (string) $object?->notes()->first()?->text;
                    if ('' !== $notes && !str_starts_with(strtolower($notes), strtolower($value))) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose non-empty notes end with the given text (case-insensitive).
     *
     * @param string $value Suffix to match at the end of attachment notes.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNotesEnds(string $value): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();
        $filter              = static function (array $object) use ($value): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    /** @var null|Attachment $object */
                    $object = auth()->user()->attachments()->find($attachment['id']);
                    $notes  = (string) $object?->notes()->first()?->text;
                    if ('' !== $notes && str_ends_with(strtolower($notes), strtolower($value))) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions to those with an attachment whose non-empty notes start with the given text (case-insensitive).
     *
     * @param string $value Prefix to match at the start of attachment notes.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function attachmentNotesStarts(string $value): GroupCollectorInterface
    {
        $this->hasAttachments();
        $this->withAttachmentInformation();
        $filter              = static function (array $object) use ($value): bool {
            /** @var array $transaction */
            foreach ($object['transactions'] as $transaction) {
                /** @var array $attachment */
                foreach ($transaction['attachments'] as $attachment) {
                    /** @var null|Attachment $object */
                    $object = auth()->user()->attachments()->find($attachment['id']);
                    $notes  = (string) $object?->notes()->first()?->text;
                    if ('' !== $notes && str_starts_with(strtolower($notes), strtolower($value))) {
                        return true;
                    }
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Has attachments
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function hasAttachments(): GroupCollectorInterface
    {
        Log::debug('Add filter on attachment ID.');
        $this->joinAttachmentTables();
        $this->query->whereNotNull('attachments.attachable_id');
        $this->query->whereNull('attachments.deleted_at');

        return $this;
    }

    /**
     * Has attachments
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function hasNoAttachments(): GroupCollectorInterface
    {
        Log::debug('Add filter on no attachments.');
        $this->joinAttachmentTables();

        $this->query->where(static function (EloquentBuilder $q1): void {
            $q1->whereNull('attachments.attachable_id')->orWhere(static function (EloquentBuilder $q2): void {
                $q2->whereNotNull('attachments.attachable_id')->whereNotNull('attachments.deleted_at');

                // id is not null
                // deleted at is not null.
            });
        });

        return $this;
    }

    /**
     * Join the attachments table and include attachment metadata fields in query results.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withAttachmentInformation(): GroupCollectorInterface
    {
        $this->fields[] = 'attachments.id as attachment_id';
        $this->fields[] = 'attachments.filename as attachment_filename';
        $this->fields[] = 'attachments.title as attachment_title';
        $this->fields[] = 'attachments.deleted_at as attachment_deleted_at';
        $this->fields[] = 'attachments.uploaded as attachment_uploaded';
        $this->joinAttachmentTables();

        return $this;
    }

    /**
     * Join table to get attachment information.
     */
    private function joinAttachmentTables(): void
    {
        if (false === $this->hasJoinedAttTables) {
            // join some extra tables:
            $this->hasJoinedAttTables = true;
            $this->query->leftJoin('attachments', 'attachments.attachable_id', '=', 'transaction_journals.id')
                ->where(static function (EloquentBuilder $q1): void {
                    $q1->where('attachments.attachable_type', TransactionJournal::class);
                    // $q1->where('attachments.uploaded', true);
                    // $q1->whereNull('attachments.deleted_at');
                    $q1->orWhereNull('attachments.attachable_type');
                })
            ;
        }
    }
}
