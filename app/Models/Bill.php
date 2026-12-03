<?php

/**
 * Bill.php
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
use FireflyIII\Handlers\Observer\BillObserver;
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
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @property Carbon              $date
 * @property null|Carbon         $end_date
 * @property null|Carbon         $extension_date
 * @property User                $user
 * @property TransactionCurrency $transactionCurrency
 * @property string              $amount_min
 * @property string              $amount_max
 */
#[ObservedBy([BillObserver::class])]
final class Bill extends Model
{
    use ReturnsIntegerIdTrait;
    use ReturnsIntegerUserIdTrait;
    use SoftDeletes;

    #[Override]
    protected $fillable = [
        'name',
        'match',
        'amount_min',
        'user_id',
        'user_group_id',
        'amount_max',
        'date',
        'date_tz',
        'repeat_freq',
        'skip',
        'automatch',
        'active',
        'transaction_currency_id',
        'end_date',
        'extension_date',
        'end_date_tz',
        'extension_date_tz',
        'native_amount_min',
        'native_amount_max',
    ];

    #[Override]
    protected $hidden   = ['amount_min_encrypted', 'amount_max_encrypted', 'name_encrypted', 'match_encrypted'];

    /**
     * Resolve the bill from the current user’s bills.
     *
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws NotFoundHttpException
     *
     * @param self|string $value Route parameter containing a bill ID as a string, or an already-bound bill model.
     *
     * @return self Resolved bill; no model is returned when lookup or authentication raises an exception.
     */
    public static function routeBinder(self|string $value): self
    {
        if ($value instanceof self) {
            $value = (int) $value->id;
        }
        if (auth()->check()) {
            $billId = clamp((int) $value, 0, 2_147_483_646);

            /** @var User $user */
            $user   = auth()->user();

            /** @var null|Bill $bill */
            $bill   = $user->bills()->find($billId);
            if (null !== $bill) {
                return $bill;
            }

            throw new NotFoundHttpException();
        }

        throw new AuthenticationException();
    }

    /**
     * Get the max amount
     *
     * @return Attribute Eloquent attribute that yields or stores the maximum amount for matching a payment as a decimal string.
     */
    public function amountMax(): Attribute
    {
        return Attribute::make(get: static fn ($value): string => (string) $value);
    }

    /**
     * Get the min amount
     *
     * @return Attribute Eloquent attribute that yields or stores the minimum amount for matching a payment as a decimal string.
     */
    public function amountMin(): Attribute
    {
        return Attribute::make(get: static fn ($value): string => (string) $value);
    }

    /**
     * Define the link to attachments associated with this bill.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying attachments associated with this bill.
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Get all of the notes.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying notes associated with this bill.
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable');
    }

    /**
     * Get all the tags for the post.
     *
     * @return MorphToMany Polymorphic many-to-many relationship for querying object groups associated with this bill.
     */
    public function objectGroups(): MorphToMany
    {
        return $this->morphToMany(ObjectGroup::class, 'object_groupable');
    }

    /**
     * Normalize the bill’s position in display order.
     *
     * @return Attribute Eloquent attribute that yields or stores the integer display order.
     */
    public function order(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Store the bill’s upper payment threshold as a string.
     *
     * @param mixed $value
     *
     *
     * @return void No value; updates the amount_max attribute on this model.
     */
    public function setAmountMaxAttribute($value): void
    {
        $this->attributes['amount_max'] = (string) $value;
    }

    /**
     * Store the bill’s lower payment threshold as a string.
     *
     * @param mixed $value
     *
     *
     * @return void No value; updates the amount_min attribute on this model.
     */
    public function setAmountMinAttribute($value): void
    {
        $this->attributes['amount_min'] = (string) $value;
    }

    /**
     * Get the skip
     *
     * @return Attribute Eloquent attribute that yields or stores the number of intervals to skip between expected payments as an integer.
     */
    public function skip(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to the currency in which this bill records amounts.
     *
     * @return BelongsTo Inverse relationship for querying the currency in which this bill records amounts.
     */
    public function transactionCurrency(): BelongsTo
    {
        return $this->belongsTo(TransactionCurrency::class);
    }

    /**
     * Normalize the identifier of the main transaction currency on this bill.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the main transaction currency as an integer.
     */
    public function transactionCurrencyId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to transaction journals associated with this bill.
     *
     * @return HasMany One-to-many relationship for querying transaction journals associated with this bill.
     */
    public function transactionJournals(): HasMany
    {
        return $this->hasMany(TransactionJournal::class);
    }

    /**
     * Define the link to the user who owns this bill.
     *
     * @return BelongsTo Inverse relationship for querying the user who owns this bill.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'created_at'        => 'datetime',
            'updated_at'        => 'datetime',
            'deleted_at'        => 'datetime',
            'date'              => SeparateTimezoneCaster::class,
            'end_date'          => SeparateTimezoneCaster::class,
            'extension_date'    => SeparateTimezoneCaster::class,
            'skip'              => 'int',
            'automatch'         => 'boolean',
            'active'            => 'boolean',
            'name_encrypted'    => 'boolean',
            'match_encrypted'   => 'boolean',
            'amount_min'        => 'string',
            'amount_max'        => 'string',
            'native_amount_min' => 'string',
            'native_amount_max' => 'string',
        ];
    }
}
