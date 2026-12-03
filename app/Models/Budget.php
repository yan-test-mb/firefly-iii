<?php

/**
 * Budget.php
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
use FireflyIII\Support\Models\ReturnsIntegerUserIdTrait;
use FireflyIII\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class Budget extends Model
{
    use ReturnsIntegerIdTrait;
    use ReturnsIntegerUserIdTrait;
    use SoftDeletes;

    #[Override]
    protected $fillable = ['user_id', 'user_group_id', 'name', 'active', 'order', 'user_group_id'];

    #[Override]
    protected $hidden   = ['encrypted'];

    /**
     * Resolve the budget from the current user’s budgets.
     *
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws NotFoundHttpException
     *
     * @param self|string $value Route parameter containing a budget ID as a string, or an already-bound budget model.
     *
     * @return self Resolved budget; no model is returned when lookup or authentication raises an exception.
     */
    public static function routeBinder(self|string $value): self
    {
        if ($value instanceof self) {
            $value = (int) $value->id;
        }
        if (auth()->check()) {
            $budgetId = clamp((int) $value, 0, 2_147_483_646);

            /** @var User $user */
            $user     = auth()->user();

            /** @var null|Budget $budget */
            $budget   = $user->budgets()->find($budgetId);
            if (null !== $budget) {
                return $budget;
            }

            throw new NotFoundHttpException();
        }

        throw new AuthenticationException();
    }

    /**
     * Define the link to attachments associated with this budget.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying attachments associated with this budget.
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Define the link to automatic funding rules associated with this budget.
     *
     * @return HasMany One-to-many relationship for querying automatic funding rules associated with this budget.
     */
    public function autoBudgets(): HasMany
    {
        return $this->hasMany(AutoBudget::class);
    }

    /**
     * Define the link to budget limits associated with this budget.
     *
     * @return HasMany One-to-many relationship for querying budget limits associated with this budget.
     */
    public function budgetlimits(): HasMany
    {
        return $this->hasMany(BudgetLimit::class);
    }

    /**
     * Get all of the notes.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying notes associated with this budget.
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable');
    }

    /**
     * Normalize the budget’s position in display order.
     *
     * @return Attribute Eloquent attribute that yields or stores the integer display order.
     */
    public function order(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to cached date-range statistics associated with this budget.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying cached date-range statistics associated with this budget.
     */
    public function primaryPeriodStatistics(): MorphMany
    {
        return $this->morphMany(PeriodStatistic::class, 'primary_statable');
    }

    /**
     * Define the link to transaction journals associated with this budget.
     *
     * @return BelongsToMany Many-to-many relationship for querying transaction journals associated with this budget.
     */
    public function transactionJournals(): BelongsToMany
    {
        return $this->belongsToMany(TransactionJournal::class, 'budget_transaction_journal', 'budget_id');
    }

    /**
     * Define the link to individual transaction postings associated with this budget.
     *
     * @return BelongsToMany Many-to-many relationship for querying individual transaction postings associated with this budget.
     */
    public function transactions(): BelongsToMany
    {
        return $this->belongsToMany(Transaction::class, 'budget_transaction', 'budget_id');
    }

    /**
     * Define the link to the user who owns this budget.
     *
     * @return BelongsTo Inverse relationship for querying the user who owns this budget.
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
            'active'        => 'boolean',
            'encrypted'     => 'boolean',
            'user_id'       => 'integer',
            'user_group_id' => 'integer',
        ];
    }
}
