<?php

/**
 * Recurrence.php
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
use FireflyIII\Handlers\Observer\DeletedRecurrenceObserver;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use FireflyIII\Support\Models\ReturnsIntegerUserIdTrait;
use FireflyIII\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @property null|Carbon $first_date
 * @property null|Carbon $latest_date
 * @property null|Carbon $repeat_until
 * @property User        $user
 */
#[ObservedBy([DeletedRecurrenceObserver::class])]
final class Recurrence extends Model
{
    use ReturnsIntegerIdTrait;
    use ReturnsIntegerUserIdTrait;
    use SoftDeletes;

    #[Override]
    protected $fillable = [
        'user_id',
        'user_group_id',
        'transaction_type_id',
        'title',
        'description',
        'first_date',
        'first_date_tz',
        'repeat_until',
        'repeat_until_tz',
        'latest_date',
        'latest_date_tz',
        'repetitions',
        'apply_rules',
        'active',
    ];

    #[Override]
    protected $table    = 'recurrences';

    /**
     * Resolve the recurring transaction definition from the current user’s recurring transaction definitions.
     *
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws NotFoundHttpException
     *
     * @param self|string $value Route parameter containing a recurring transaction definition ID as a string, or an already-bound recurring transaction definition model.
     *
     * @return self Resolved recurring transaction definition; no model is returned when lookup or authentication raises an exception.
     */
    public static function routeBinder(self|string $value): self
    {
        if ($value instanceof self) {
            $value = (int) $value->id;
        }
        if (auth()->check()) {
            $recurrenceId = clamp((int) $value, 0, 2_147_483_646);

            /** @var User $user */
            $user         = auth()->user();

            /** @var null|Recurrence $recurrence */
            $recurrence   = $user->recurrences()->find($recurrenceId);
            if (null !== $recurrence) {
                return $recurrence;
            }

            throw new NotFoundHttpException();
        }

        throw new AuthenticationException();
    }

    /**
     * Define the link to attachments associated with this recurring transaction definition.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying attachments associated with this recurring transaction definition.
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Get all the notes.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying notes associated with this recurring transaction definition.
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable');
    }

    /**
     * Define the link to stored recurrence metadata records associated with this recurring transaction definition.
     *
     * @return HasMany One-to-many relationship for querying stored recurrence metadata records associated with this recurring transaction definition.
     */
    public function recurrenceMeta(): HasMany
    {
        return $this->hasMany(RecurrenceMeta::class);
    }

    /**
     * Define the link to repetition schedules associated with this recurring transaction definition.
     *
     * @return HasMany One-to-many relationship for querying repetition schedules associated with this recurring transaction definition.
     */
    public function recurrenceRepetitions(): HasMany
    {
        return $this->hasMany(RecurrenceRepetition::class);
    }

    /**
     * Define the link to transaction templates used when generating occurrences associated with this recurring transaction definition.
     *
     * @return HasMany One-to-many relationship for querying transaction templates used when generating occurrences associated with this recurring transaction definition.
     */
    public function recurrenceTransactions(): HasMany
    {
        return $this->hasMany(RecurrenceTransaction::class);
    }

    /**
     * Define the link to the currency in which this recurring transaction definition records amounts.
     *
     * @return BelongsTo Inverse relationship for querying the currency in which this recurring transaction definition records amounts.
     */
    public function transactionCurrency(): BelongsTo
    {
        return $this->belongsTo(TransactionCurrency::class);
    }

    /**
     * Define the link to the transaction type referenced by this recurring transaction definition.
     *
     * @return BelongsTo Inverse relationship for querying the transaction type referenced by this recurring transaction definition.
     */
    public function transactionType(): BelongsTo
    {
        return $this->belongsTo(TransactionType::class);
    }

    /**
     * Normalize the identifier of the transaction type on this recurring transaction definition.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the transaction type as an integer.
     */
    public function transactionTypeId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to the user who owns this recurring transaction definition.
     *
     * @return BelongsTo Inverse relationship for querying the user who owns this recurring transaction definition.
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
            'title'         => 'string',
            'id'            => 'int',
            'description'   => 'string',
            'first_date'    => SeparateTimezoneCaster::class,
            'repeat_until'  => SeparateTimezoneCaster::class,
            'latest_date'   => SeparateTimezoneCaster::class,
            'repetitions'   => 'int',
            'active'        => 'bool',
            'apply_rules'   => 'bool',
            'user_id'       => 'integer',
            'user_group_id' => 'integer',
        ];
    }
}
