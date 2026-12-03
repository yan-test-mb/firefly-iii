<?php

/**
 * RecurrenceTransaction.php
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

use FireflyIII\Handlers\Observer\DeletedRecurrenceTransactionObserver;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

#[ObservedBy([DeletedRecurrenceTransactionObserver::class])]
final class RecurrenceTransaction extends Model
{
    use ReturnsIntegerIdTrait;
    use SoftDeletes;

    #[Override]
    protected $fillable = [
        'recurrence_id',
        'transaction_currency_id',
        'transaction_type_id',
        'foreign_currency_id',
        'source_id',
        'destination_id',
        'amount',
        'foreign_amount',
        'description',
    ];

    #[Override]
    protected $table    = 'recurrences_transactions';

    /**
     * Read the recurring template’s amount in its transaction currency.
     *
     * @return Attribute Eloquent attribute that yields or stores the amount of one generated transaction as a decimal string.
     */
    public function amount(): Attribute
    {
        return Attribute::make(get: static fn ($value): string => (string) $value);
    }

    /**
     * Define the link to the account to receive the generated posting.
     *
     * @return BelongsTo Inverse relationship for querying the account to receive the generated posting.
     */
    public function destinationAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'destination_id');
    }

    /**
     * Normalize the account ID at the destination end.
     *
     * @return Attribute Eloquent attribute that yields or stores the destination account ID as an integer.
     */
    public function destinationId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Read the recurring template’s optional foreign amount.
     *
     * @return Attribute Eloquent attribute that yields or stores the amount in the template’s foreign currency as a string, empty if the stored value is null.
     */
    public function foreignAmount(): Attribute
    {
        return Attribute::make(get: static fn ($value): string => (string) $value);
    }

    /**
     * Define the link to the currency of the template’s optional foreign amount.
     *
     * @return BelongsTo Inverse relationship for querying the currency of the template’s optional foreign amount.
     */
    public function foreignCurrency(): BelongsTo
    {
        return $this->belongsTo(TransactionCurrency::class);
    }

    /**
     * Define the link to the recurring transaction definition referenced by this recurring transaction template.
     *
     * @return BelongsTo Inverse relationship for querying the recurring transaction definition referenced by this recurring transaction template.
     */
    public function recurrence(): BelongsTo
    {
        return $this->belongsTo(Recurrence::class);
    }

    /**
     * Normalize the identifier of the recurrence definition on this recurring transaction template.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the recurrence definition as an integer.
     */
    public function recurrenceId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to metadata records for recurring transaction templates associated with this recurring transaction template.
     *
     * @return HasMany One-to-many relationship for querying metadata records for recurring transaction templates associated with this recurring transaction template.
     */
    public function recurrenceTransactionMeta(): HasMany
    {
        return $this->hasMany(RecurrenceTransactionMeta::class, 'rt_id');
    }

    /**
     * Define the link to the account from which the generated posting originates.
     *
     * @return BelongsTo Inverse relationship for querying the account from which the generated posting originates.
     */
    public function sourceAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'source_id');
    }

    /**
     * Normalize the account ID at the source end.
     *
     * @return Attribute Eloquent attribute that yields or stores the source account ID as an integer.
     */
    public function sourceId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to the currency of the template’s main amount.
     *
     * @return BelongsTo Inverse relationship for querying the currency of the template’s main amount.
     */
    public function transactionCurrency(): BelongsTo
    {
        return $this->belongsTo(TransactionCurrency::class);
    }

    /**
     * Normalize the identifier of the main transaction currency on this recurring transaction template.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the main transaction currency as an integer.
     */
    public function transactionCurrencyId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to the transaction type referenced by this recurring transaction template.
     *
     * @return BelongsTo Inverse relationship for querying the transaction type referenced by this recurring transaction template.
     */
    public function transactionType(): BelongsTo
    {
        return $this->belongsTo(TransactionType::class);
    }

    /**
     * Normalize the identifier of the owning user on this recurring transaction template.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the owning user as an integer.
     */
    public function userId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'created_at'     => 'datetime',
            'updated_at'     => 'datetime',
            'deleted_at'     => 'datetime',
            'amount'         => 'string',
            'foreign_amount' => 'string',
            'description'    => 'string',
        ];
    }
}
