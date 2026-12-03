<?php

/**
 * PiggyBank.php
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
use FireflyIII\Handlers\Observer\PiggyBankObserver;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @property null|Carbon         $target_date
 * @property null|Carbon         $start_date
 * @property TransactionCurrency $transactionCurrency
 * @property string              $target_amount
 */
#[ObservedBy([PiggyBankObserver::class])]
final class PiggyBank extends Model
{
    use ReturnsIntegerIdTrait;
    use SoftDeletes;

    #[Override]
    protected $fillable = [
        'name',
        'order',
        'target_amount',
        'start_date',
        'start_date_tz',
        'target_date',
        'target_date_tz',
        'active',
        'transaction_currency_id',
        'native_target_amount',
    ];

    /**
     * Resolve the piggy bank through an account owned by the current user.
     *
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws NotFoundHttpException
     *
     * @param self|string $value Route parameter containing a piggy bank ID as a string, or an already-bound piggy bank model.
     *
     * @return self Resolved piggy bank; no model is returned when lookup or authentication raises an exception.
     */
    public static function routeBinder(self|string $value): self
    {
        if ($value instanceof self) {
            $value = (int) $value->id;
        }
        if (auth()->check()) {
            $piggyBankId = clamp((int) $value, 0, 2_147_483_646);
            $piggyBank   = self::where('piggy_banks.id', $piggyBankId)
                ->leftJoin('account_piggy_bank', 'account_piggy_bank.piggy_bank_id', '=', 'piggy_banks.id')
                ->leftJoin('accounts', 'accounts.id', '=', 'account_piggy_bank.account_id')
                ->where('accounts.user_id', auth()->user()->id)
                ->first(['piggy_banks.*'])
            ;
            if (null !== $piggyBank) {
                return $piggyBank;
            }

            throw new NotFoundHttpException();
        }

        throw new AuthenticationException();
    }

    /**
     * Define the link to the account referenced by the piggy bank’s account_id.
     *
     * @return BelongsTo Inverse relationship for querying the account referenced by the piggy bank’s account_id.
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Normalize the identifier of the linked account on this piggy bank.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the linked account as an integer.
     */
    public function accountId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to the accounts contributing funds to this piggy bank, with current_amount and native_current_amount on the pivot.
     *
     * @return BelongsToMany Many-to-many relationship for querying the accounts contributing funds to this piggy bank, with current_amount and native_current_amount on the pivot.
     */
    public function accounts(): BelongsToMany
    {
        return $this->belongsToMany(Account::class)->withPivot(['current_amount', 'native_current_amount']);
    }

    /**
     * Define the link to attachments associated with this piggy bank.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying attachments associated with this piggy bank.
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Get all the piggy bank's notes.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying notes associated with this piggy bank.
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable');
    }

    /**
     * Get all the tags for the post.
     *
     * @return MorphToMany Polymorphic many-to-many relationship for querying object groups associated with this piggy bank.
     */
    public function objectGroups(): MorphToMany
    {
        return $this->morphToMany(ObjectGroup::class, 'object_groupable');
    }

    /**
     * Normalize the piggy bank’s position in display order.
     *
     * @return Attribute Eloquent attribute that yields or stores the integer display order.
     */
    public function order(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to recorded piggy-bank balance changes associated with this piggy bank.
     *
     * @return HasMany One-to-many relationship for querying recorded piggy-bank balance changes associated with this piggy bank.
     */
    public function piggyBankEvents(): HasMany
    {
        return $this->hasMany(PiggyBankEvent::class);
    }

    /**
     * Define the link to piggy-bank saving periods associated with this piggy bank.
     *
     * @return HasMany One-to-many relationship for querying piggy-bank saving periods associated with this piggy bank.
     */
    public function piggyBankRepetitions(): HasMany
    {
        return $this->hasMany(PiggyBankRepetition::class);
    }

    /**
     * Store the piggy bank’s savings target as a string.
     *
     * @param mixed $value
     *
     *
     * @return void No value; updates the target_amount attribute on this model.
     */
    public function setTargetAmountAttribute($value): void
    {
        $this->attributes['target_amount'] = (string) $value;
    }

    /**
     * Get the max amount
     *
     * @return Attribute Eloquent attribute that yields or stores the savings goal amount as a decimal string.
     */
    public function targetAmount(): Attribute
    {
        return Attribute::make(get: static fn ($value): string => (string) $value);
    }

    /**
     * Define the link to the currency in which this piggy bank records amounts.
     *
     * @return BelongsTo Inverse relationship for querying the currency in which this piggy bank records amounts.
     */
    public function transactionCurrency(): BelongsTo
    {
        return $this->belongsTo(TransactionCurrency::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'created_at'           => 'datetime',
            'updated_at'           => 'datetime',
            'deleted_at'           => 'datetime',
            'start_date'           => 'date',
            'target_date'          => 'date',
            'order'                => 'int',
            'active'               => 'boolean',
            'encrypted'            => 'boolean',
            'target_amount'        => 'string',
            'native_target_amount' => 'string',
        ];
    }
}
