<?php

/**
 * TransactionCurrency.php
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

use FireflyIII\Support\Facades\Amount;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use FireflyIII\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class TransactionCurrency extends Model
{
    use ReturnsIntegerIdTrait;
    use SoftDeletes;

    public ?bool $userGroupEnabled = null;
    public ?bool $userGroupNative  = null;

    #[Override]
    protected $fillable            = ['name', 'code', 'symbol', 'decimal_places', 'enabled'];

    /**
     * Resolve the currency by record ID and refresh its enabled and primary flags for the current user.
     *
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws NotFoundHttpException
     *
     * @param self|string $value Route parameter containing a currency ID as a string, or an already-bound currency model.
     *
     * @return self Resolved currency; no model is returned when lookup or authentication raises an exception.
     */
    public static function routeBinder(self|string $value): self
    {
        if ($value instanceof self) {
            $value = (int) $value->id;
        }
        if (auth()->check()) {
            $currencyId = clamp((int) $value, 0, 2_147_483_646);
            $currency   = self::find($currencyId);
            if (null !== $currency) {
                $currency->refreshForUser(auth()->user());

                return $currency;
            }

            throw new NotFoundHttpException();
        }

        throw new AuthenticationException();
    }

    /**
     * Define the link to budget limits associated with this currency.
     *
     * @return HasMany One-to-many relationship for querying budget limits associated with this currency.
     */
    public function budgetLimits(): HasMany
    {
        return $this->hasMany(BudgetLimit::class);
    }

    /**
     * Read the number of fractional digits configured for the currency.
     *
     * @return Attribute Eloquent attribute that yields or stores the display precision for this currency as an integer.
     */
    public function decimalPlaces(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Refresh the currency’s in-memory enabled and primary flags for a financial administration.
     *
     * @param User $user User whose administration determines which currencies are enabled and which is primary.
     *
     * @return void No value; sets the userGroupEnabled and userGroupNative flags on this instance.
     */
    public function refreshForUser(User $user): void
    {
        Log::debug(sprintf('refreshForUser(#%d, "%s")', $user->id, $this->code));
        $current                = $user->userGroup->currencies()->where('transaction_currencies.id', $this->id)->first();
        $native                 = Amount::getPrimaryCurrencyByUserGroup($user->userGroup);

        Log::debug(sprintf('Current is "%s"', $current?->code));
        Log::debug(sprintf('Native  is %s', $native->code));

        $this->userGroupNative  = $native->id === $this->id;
        $this->userGroupEnabled = null !== $current;
    }

    /**
     * Define the link to transaction journals associated with this currency.
     *
     * @return HasMany One-to-many relationship for querying transaction journals associated with this currency.
     */
    public function transactionJournals(): HasMany
    {
        return $this->hasMany(TransactionJournal::class);
    }

    /**
     * Define the link to individual transaction postings associated with this currency.
     *
     * @return HasMany One-to-many relationship for querying individual transaction postings associated with this currency.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Link to user groups
     *
     * @return BelongsToMany Many-to-many relationship for querying administrations using this currency, with their group_default flag and pivot timestamps.
     */
    public function userGroups(): BelongsToMany
    {
        return $this->belongsToMany(UserGroup::class)->withTimestamps()->withPivot('group_default');
    }

    /**
     * Link to users
     *
     * @return BelongsToMany Many-to-many relationship for querying users associated with this currency, with their user_default flag and pivot timestamps.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps()->withPivot('user_default');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'created_at'     => 'datetime',
            'updated_at'     => 'datetime',
            'deleted_at'     => 'datetime',
            'decimal_places' => 'int',
            'enabled'        => 'bool',
        ];
    }
}
