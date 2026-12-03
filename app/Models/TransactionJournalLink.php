<?php

/**
 * TransactionJournalLink.php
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

namespace FireflyIII\Models;

use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class TransactionJournalLink extends Model
{
    use ReturnsIntegerIdTrait;

    #[Override]
    protected $table = 'journal_links';

    /**
     * Resolve the journal link only when both linked journals belong to the current user.
     *
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws NotFoundHttpException
     *
     * @param self|string $value Route parameter containing a journal link ID as a string, or an already-bound journal link model.
     *
     * @return self Resolved journal link; no model is returned when lookup or authentication raises an exception.
     */
    public static function routeBinder(self|string $value): self
    {
        if ($value instanceof self) {
            $value = (int) $value->id;
        }

        if (auth()->check()) {
            $linkId = clamp((int) $value, 0, 2_147_483_646);
            $link   = self::where('journal_links.id', $linkId)
                ->leftJoin('transaction_journals as t_a', 't_a.id', '=', 'source_id')
                ->leftJoin('transaction_journals as t_b', 't_b.id', '=', 'destination_id')
                ->where('t_a.user_id', auth()->user()->id)
                ->where('t_b.user_id', auth()->user()->id)
                ->first(['journal_links.*'])
            ;
            if (null !== $link) {
                return $link;
            }

            throw new NotFoundHttpException();
        }

        throw new AuthenticationException();
    }

    /**
     * Define the link to the transaction journal referenced by this journal link.
     *
     * @return BelongsTo Inverse relationship for querying the transaction journal referenced by this journal link.
     */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(TransactionJournal::class, 'destination_id');
    }

    /**
     * Normalize the journal ID at the destination end.
     *
     * @return Attribute Eloquent attribute that yields or stores the destination journal ID as an integer.
     */
    public function destinationId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to the journal link type referenced by this journal link.
     *
     * @return BelongsTo Inverse relationship for querying the journal link type referenced by this journal link.
     */
    public function linkType(): BelongsTo
    {
        return $this->belongsTo(LinkType::class);
    }

    /**
     * Normalize the identifier of the journal link type on this journal link.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the journal link type as an integer.
     */
    public function linkTypeId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Get all of the notes.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying notes associated with this journal link.
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable');
    }

    /**
     * Define the link to the transaction journal referenced by this journal link.
     *
     * @return BelongsTo Inverse relationship for querying the transaction journal referenced by this journal link.
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(TransactionJournal::class, 'source_id');
    }

    /**
     * Normalize the journal ID at the source end.
     *
     * @return Attribute Eloquent attribute that yields or stores the source journal ID as an integer.
     */
    public function sourceId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    #[Override]
    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'updated_at' => 'datetime'];
    }
}
