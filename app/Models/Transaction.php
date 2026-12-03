<?php

/**
 * Transaction.php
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
use FireflyIII\Handlers\Observer\TransactionObserver;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

/**
 * @property null|Account             $account
 * @property TransactionCurrency      $transactionCurrency
 * @property null|TransactionCurrency $foreignCurrency
 * @property null|string              $balance_before
 * @property null|string              $balance_after
 * @property null|string              $foreign_amount
 * @property string                   $amount
 */
#[ObservedBy([TransactionObserver::class])]
final class Transaction extends Model
{
    use ReturnsIntegerIdTrait;
    use SoftDeletes;

    #[Override]
    protected $fillable = [
        'account_id',
        'transaction_journal_id',
        'description',
        'amount',
        'native_amount',
        'native_foreign_amount',
        'identifier',
        'transaction_currency_id',
        'foreign_currency_id',
        'foreign_amount',
        'reconciled',
    ];

    #[Override]
    protected $hidden   = ['encrypted'];

    /**
     * Check if a table is joined.
     *
     * @param Builder $query Existing transaction posting builder whose underlying joins are inspected.
     * @param string $table Exact table or table-and-alias expression to match in a join clause.
     *
     * @return bool True if a join’s table expression equals the argument; false if no clause matches.
     */
    public static function isJoined(Builder $query, string $table): bool
    {
        $joins = $query->getQuery()->joins;

        foreach ($joins as $join) {
            if ($join->table === $table) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the account this object belongs to.
     *
     * @return BelongsTo Inverse relationship for querying the account referenced by this transaction posting.
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Normalize the identifier of the linked account on this transaction posting.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the linked account as an integer.
     */
    public function accountId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Check for transactions AFTER a specified date.
     *
     * @param Builder $query Transaction builder to join to the journal table if needed and filter.
     * @param Carbon $date Calendar date; its start is used as the inclusive cutoff.
     *
     * @return void No value; applies the journal date constraint to the supplied builder.
     */
    #[Scope]
    public function after(Builder $query, Carbon $date): void
    {
        if (!self::isJoined($query, 'transaction_journals')) {
            $query->leftJoin('transaction_journals', 'transaction_journals.id', '=', 'transactions.transaction_journal_id');
        }
        $query->where('transaction_journals.date', '>=', $date->format('Y-m-d 00:00:00'));
    }

    /**
     * Get the amount
     *
     * @return Attribute Eloquent attribute that yields or stores the signed posting amount in its transaction currency as a decimal string.
     */
    public function amount(): Attribute
    {
        return Attribute::make(get: static fn ($value): string => (string) $value);
    }

    /**
     * Tell whether the running balance for the posting needs recalculation.
     *
     * @return Attribute Eloquent attribute that yields or stores whether the stored dirty flag equals 1 after integer conversion.
     */
    public function balanceDirty(): Attribute
    {
        return Attribute::make(get: static fn ($value): bool => 1 === (int) $value);
    }

    /**
     * Check for transactions BEFORE the specified date.
     *
     * @param Builder $query Transaction builder to join to the journal table if needed and filter.
     * @param Carbon $date Calendar date; its end is used as the inclusive cutoff.
     *
     * @return void No value; applies the journal date constraint to the supplied builder.
     */
    #[Scope]
    public function before(Builder $query, Carbon $date): void
    {
        if (!self::isJoined($query, 'transaction_journals')) {
            $query->leftJoin('transaction_journals', 'transaction_journals.id', '=', 'transactions.transaction_journal_id');
        }
        $query->where('transaction_journals.date', '<=', $date->format('Y-m-d 23:59:59'));
    }

    /**
     * Get the budget(s) this object belongs to.
     *
     * @return BelongsToMany Many-to-many relationship for querying budgets associated with this transaction posting.
     */
    public function budgets(): BelongsToMany
    {
        return $this->belongsToMany(Budget::class);
    }

    /**
     * Get the category(ies) this object belongs to.
     *
     * @return BelongsToMany Many-to-many relationship for querying categories associated with this transaction posting.
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * Get the foreign amount
     *
     * @return Attribute Eloquent attribute that yields or stores the posting’s amount in its foreign currency as a string, empty if the stored value is null.
     */
    public function foreignAmount(): Attribute
    {
        return Attribute::make(get: static fn ($value): string => (string) $value);
    }

    /**
     * Get the currency this object belongs to.
     *
     * @return BelongsTo Inverse relationship for querying the currency of the posting’s optional foreign amount.
     */
    public function foreignCurrency(): BelongsTo
    {
        return $this->belongsTo(TransactionCurrency::class, 'foreign_currency_id');
    }

    /**
     * Store the signed piggy-bank balance change as a string.
     *
     * @param mixed $value
     *
     *
     * @return void No value; updates the amount attribute on this model.
     */
    public function setAmountAttribute($value): void
    {
        $this->attributes['amount'] = (string) $value;
    }

    /**
     * Define the link to the currency in which the posting’s main amount is recorded.
     *
     * @return BelongsTo Inverse relationship for querying the currency in which the posting’s main amount is recorded.
     */
    public function transactionCurrency(): BelongsTo
    {
        return $this->belongsTo(TransactionCurrency::class);
    }

    /**
     * Define the link to the transaction journal referenced by this transaction posting.
     *
     * @return BelongsTo Inverse relationship for querying the transaction journal referenced by this transaction posting.
     */
    public function transactionJournal(): BelongsTo
    {
        return $this->belongsTo(TransactionJournal::class);
    }

    /**
     * Normalize the identifier of the parent transaction journal on this transaction posting.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the parent transaction journal as an integer.
     */
    public function transactionJournalId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Filter the query by the stored type names of the matching journals.
     *
     * @param Builder $query Transaction posting query to join to transaction types if necessary and constrain.
     * @param list<string> $types Stored transaction type names, such as Withdrawal, Deposit or Transfer.
     *
     * @return void No value; adds the transaction type filter to the supplied builder.
     */
    #[Scope]
    public function transactionTypes(Builder $query, array $types): void
    {
        if (!self::isJoined($query, 'transaction_journals')) {
            $query->leftJoin('transaction_journals', 'transaction_journals.id', '=', 'transactions.transaction_journal_id');
        }

        if (!self::isJoined($query, 'transaction_types')) {
            $query->leftJoin('transaction_types', 'transaction_types.id', '=', 'transaction_journals.transaction_type_id');
        }
        $query->whereIn('transaction_types.type', $types);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'created_at'            => 'datetime',
            'updated_at'            => 'datetime',
            'deleted_at'            => 'datetime',
            'identifier'            => 'int',
            'encrypted'             => 'boolean', // model does not have these fields though
            'bill_name_encrypted'   => 'boolean',
            'reconciled'            => 'boolean',
            'balance_dirty'         => 'boolean',
            'balance_before'        => 'string',
            'balance_after'         => 'string',
            'date'                  => 'datetime',
            'amount'                => 'string',
            'foreign_amount'        => 'string',
            'native_amount'         => 'string',
            'native_foreign_amount' => 'string',
        ];
    }
}
