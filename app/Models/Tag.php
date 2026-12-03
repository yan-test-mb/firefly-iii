<?php

/**
 * Tag.php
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

use Carbon\Carbon;
use FireflyIII\Casts\SeparateTimezoneCaster;
use FireflyIII\Handlers\Observer\DeletedTagObserver;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use FireflyIII\Support\Models\ReturnsIntegerUserIdTrait;
use FireflyIII\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @property null|Carbon $date
 */
#[ObservedBy([DeletedTagObserver::class])]
final class Tag extends Model
{
    use ReturnsIntegerIdTrait;
    use ReturnsIntegerUserIdTrait;
    use SoftDeletes;

    #[Override]
    protected $fillable = ['user_id', 'user_group_id', 'tag', 'date', 'date_tz', 'description', 'tag_mode'];

    #[Override]
    protected $hidden   = ['zoomLevel', 'zoom_level', 'latitude', 'longitude'];

    /**
     * Resolve the tag from the current user’s tags.
     *
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws NotFoundHttpException
     *
     * @param self|string $value Route parameter containing a tag ID as a string, or an already-bound tag model.
     *
     * @return self Resolved tag; no model is returned when lookup or authentication raises an exception.
     */
    public static function routeBinder(self|string $value): self
    {
        if ($value instanceof self) {
            $value = (int) $value->id;
        }
        if (auth()->check()) {
            $tagId = clamp((int) $value, 0, 2_147_483_646);

            /** @var User $user */
            $user  = auth()->user();

            /** @var null|Tag $tag */
            $tag   = $user->tags()->find($tagId);
            if (null !== $tag) {
                return $tag;
            }

            throw new NotFoundHttpException();
        }

        throw new AuthenticationException();
    }

    /**
     * Define the link to attachments associated with this tag.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying attachments associated with this tag.
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Define the link to locations associated with this tag.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying locations associated with this tag.
     */
    public function locations(): MorphMany
    {
        return $this->morphMany(Location::class, 'locatable');
    }

    /**
     * Define the link to statistics where this tag is the primary object.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying statistics where this tag is the primary object.
     */
    public function primaryPeriodStatistics(): MorphMany
    {
        return $this->morphMany(PeriodStatistic::class, 'primary_statable');
    }

    /**
     * Define the link to transaction journals associated with this tag.
     *
     * @return BelongsToMany Many-to-many relationship for querying transaction journals associated with this tag.
     */
    public function transactionJournals(): BelongsToMany
    {
        return $this->belongsToMany(TransactionJournal::class);
    }

    /**
     * Define the link to the user who owns this tag.
     *
     * @return BelongsTo Inverse relationship for querying the user who owns this tag.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'created_at'    => 'datetime',
            'updated_at'    => 'datetime',
            'deleted_at'    => 'datetime',
            'date'          => SeparateTimezoneCaster::class,
            'zoomLevel'     => 'int',
            'latitude'      => 'float',
            'longitude'     => 'float',
            'user_id'       => 'integer',
            'user_group_id' => 'integer',
        ];
    }
}
