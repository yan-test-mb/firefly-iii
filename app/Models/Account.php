<?php

/**
 * Account.php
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

use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Handlers\Observer\DeletedAccountObserver;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use FireflyIII\Support\Models\ReturnsIntegerUserIdTrait;
use FireflyIII\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
 * @property AccountType $accountType
 * @property User        $user
 * @property UserGroup   $userGroup
 */
#[ObservedBy([DeletedAccountObserver::class])]
final class Account extends Model
{
    use HasFactory;
    use ReturnsIntegerIdTrait;
    use ReturnsIntegerUserIdTrait;
    use SoftDeletes;

    #[Override]
    protected $fillable              = ['user_id', 'user_group_id', 'account_type_id', 'name', 'active', 'virtual_balance', 'iban', 'native_virtual_balance', 'order'];

    #[Override]
    protected $hidden                = ['encrypted'];
    private bool $joinedAccountTypes = false;

    /**
     * Resolve the account from the current user’s accounts, including its account type.
     *
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws AuthenticationException|NotFoundHttpException
     *
     * @param self|string $value Route parameter containing an account ID as a string, or an already-bound account model.
     *
     * @return self Resolved account; no model is returned when lookup or authentication raises an exception.
     */
    public static function routeBinder(self|string $value): self
    {
        if ($value instanceof self) {
            $value = (int) $value->id;
        }
        if (auth()->check()) {
            $accountId = clamp((int) $value, 0, 2_147_483_646);

            /** @var User $user */
            $user      = auth()->user();

            /** @var null|Account $account */
            $account   = $user->accounts()->with(['accountType'])->find($accountId);
            if (null !== $account) {
                return $account;
            }

            throw new NotFoundHttpException();
        }

        throw new AuthenticationException();
    }

    /**
     * Normalize the account ID for integer comparisons.
     *
     * @return Attribute Eloquent attribute that yields or stores the account_id attribute as an integer.
     */
    public function accountId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to key/value account metadata records associated with this account.
     *
     * @return HasMany One-to-many relationship for querying key/value account metadata records associated with this account.
     */
    public function accountMeta(): HasMany
    {
        return $this->hasMany(AccountMeta::class);
    }

    /**
     * Get the account number.
     *
     * @return Attribute Eloquent attribute that yields or stores the account number stored in account metadata, or an empty string when no number is set.
     */
    public function accountNumber(): Attribute
    {
        return Attribute::make(get: function () {
            /** @var null|AccountMeta $metaValue */
            $metaValue = $this->accountMeta()->where('name', 'account_number')->first();

            return null !== $metaValue ? $metaValue->data : '';
        });
    }

    /**
     * Define the link to the account type referenced by this account.
     *
     * @return BelongsTo Inverse relationship for querying the account type referenced by this account.
     */
    public function accountType(): BelongsTo
    {
        return $this->belongsTo(AccountType::class);
    }

    /**
     * Normalize the identifier of the account type on this account.
     *
     * Get the user ID
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the account type as an integer.
     */
    public function accountTypeId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Restrict the account query to selected account types.
     *
     * @param EloquentBuilder $query Account query to join to account_types if needed and filter in place.
     * @param list<string> $types Stored account type names, such as Asset account or Expense account.
     *
     * @return void No value; adds the account type conditions to the supplied builder.
     */
    #[Scope]
    public function accountTypeIn(EloquentBuilder $query, array $types): void
    {
        if (false === $this->joinedAccountTypes) {
            $query->leftJoin('account_types', 'account_types.id', '=', 'accounts.account_type_id');
            $this->joinedAccountTypes = true;
        }
        $query->whereIn('account_types.type', $types);
    }

    /**
     * Define the link to attachments associated with this account.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying attachments associated with this account.
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Declare how Eloquent converts account attributes.
     *
     * @return array<string, string> Cast names keyed by column, including created_at (datetime), updated_at (datetime), user_id (integer), user_group_id (integer), deleted_at (datetime), active (boolean), encrypted (boolean), virtual_balance (string), native_virtual_balance (string).
     */
    #[Override]
    public function casts(): array
    {
        return [
            'created_at'             => 'datetime',
            'updated_at'             => 'datetime',
            'user_id'                => 'integer',
            'user_group_id'          => 'integer',
            'deleted_at'             => 'datetime',
            'active'                 => 'boolean',
            'encrypted'              => 'boolean',
            'virtual_balance'        => 'string',
            'native_virtual_balance' => 'string',
        ];
    }

    /**
     * Hide the stored name of cash accounts from the editable name field.
     *
     * @return Attribute Eloquent attribute that yields or stores the account name for edit forms, or an empty string for cash accounts.
     */
    public function editName(): Attribute
    {
        return Attribute::make(get: function () {
            $name = $this->name;
            if (AccountTypeEnum::CASH->value === $this->accountType->type) {
                return '';
            }

            return $name;
        });
    }

    /**
     * Normalize spacing when reading the account’s IBAN.
     *
     * @return Attribute Eloquent attribute that yields or stores the IBAN without spaces, or null if unset.
     */
    public function iban(): Attribute
    {
        return Attribute::make(get: static fn ($value): ?string => null === $value ? null : trim(str_replace(' ', '', (string) $value)));
    }

    /**
     * Define the link to locations associated with this account.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying locations associated with this account.
     */
    public function locations(): MorphMany
    {
        return $this->morphMany(Location::class, 'locatable');
    }

    /**
     * Get all the notes.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying notes associated with this account.
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable');
    }

    /**
     * Get all the tags for the post.
     *
     * @return MorphToMany Polymorphic many-to-many relationship for querying object groups associated with this account.
     */
    public function objectGroups(): MorphToMany
    {
        return $this->morphToMany(ObjectGroup::class, 'object_groupable');
    }

    /**
     * Normalize the account’s position in display order.
     *
     * @return Attribute Eloquent attribute that yields or stores the integer display order.
     */
    public function order(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to piggy banks associated with this account.
     *
     * @return BelongsToMany Many-to-many relationship for querying piggy banks associated with this account.
     */
    public function piggyBanks(): BelongsToMany
    {
        return $this->belongsToMany(PiggyBank::class);
    }

    /**
     * Define the link to statistics where this account is the primary object.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying statistics where this account is the primary object.
     */
    public function primaryPeriodStatistics(): MorphMany
    {
        return $this->morphMany(PeriodStatistic::class, 'primary_statable');
    }

    /**
     * Store the account’s virtual balance adjustment as a string.
     *
     * @param mixed $value Amount to store for the account’s virtual balance adjustment, converted to a string. An empty string becomes 0.
     *
     * @return void No value; updates the virtual_balance attribute on this model. An empty string becomes 0.
     */
    public function setVirtualBalanceAttribute(mixed $value): void
    {
        $value                               = (string) $value;
        if ('' === $value) {
            $value = null;
        }
        $this->attributes['virtual_balance'] = $value;
    }

    /**
     * Define the link to individual transaction postings associated with this account.
     *
     * @return HasMany One-to-many relationship for querying individual transaction postings associated with this account.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Define the link to the user who owns this account.
     *
     * @return BelongsTo Inverse relationship for querying the user who owns this account.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Define the link to the financial administration to which this account belongs.
     *
     * @return BelongsTo Inverse relationship for querying the financial administration to which this account belongs.
     */
    public function userGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class);
    }

    /**
     * Get the virtual balance
     *
     * @return Attribute Eloquent attribute that yields or stores the virtual balance adjustment as a string.
     */
    public function virtualBalance(): Attribute
    {
        return Attribute::make(get: static fn ($value): string => (string) $value);
    }
}
