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
     * Amount.
     *
     * @return Attribute The resulting Attribute.
     */
    public function amount(): Attribute
    {
        return Attribute::make(get: static fn ($value): string => (string) $value);
    }

    /**
     * Destination account.
     *
     * @return BelongsTo The resulting BelongsTo.
     */
    public function destinationAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'destination_id');
    }

    /**
     * Destination ID.
     *
     * @return Attribute The resulting Attribute.
     */
    public function destinationId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Foreign amount.
     *
     * @return Attribute The resulting Attribute.
     */
    public function foreignAmount(): Attribute
    {
        return Attribute::make(get: static fn ($value): string => (string) $value);
    }

    /**
     * Foreign currency.
     *
     * @return BelongsTo The resulting BelongsTo.
     */
    public function foreignCurrency(): BelongsTo
    {
        return $this->belongsTo(TransactionCurrency::class);
    }

    /**
     * Recurrence.
     *
     * @return BelongsTo The resulting BelongsTo.
     */
    public function recurrence(): BelongsTo
    {
        return $this->belongsTo(Recurrence::class);
    }

    /**
     * Recurrence ID.
     *
     * @return Attribute The resulting Attribute.
     */
    public function recurrenceId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Recurrence transaction meta.
     *
     * @return HasMany The resulting HasMany.
     */
    public function recurrenceTransactionMeta(): HasMany
    {
        return $this->hasMany(RecurrenceTransactionMeta::class, 'rt_id');
    }

    /**
     * Source account.
     *
     * @return BelongsTo The resulting BelongsTo.
     */
    public function sourceAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'source_id');
    }

    /**
     * Source ID.
     *
     * @return Attribute The resulting Attribute.
     */
    public function sourceId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Transaction currency.
     *
     * @return BelongsTo The resulting BelongsTo.
     */
    public function transactionCurrency(): BelongsTo
    {
        return $this->belongsTo(TransactionCurrency::class);
    }

    /**
     * Transaction currency ID.
     *
     * @return Attribute The resulting Attribute.
     */
    public function transactionCurrencyId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Transaction type.
     *
     * @return BelongsTo The resulting BelongsTo.
     */
    public function transactionType(): BelongsTo
    {
        return $this->belongsTo(TransactionType::class);
    }

    /**
     * User ID.
     *
     * @return Attribute The resulting Attribute.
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
