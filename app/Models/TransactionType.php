<?php

/**
 * TransactionType.php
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

use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class TransactionType extends Model
{
    use ReturnsIntegerIdTrait;
    use SoftDeletes;

    /**
     * Resolve the transaction type by record ID after checking authentication.
     *
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws NotFoundHttpException
     *
     * @param self|string $value Route parameter containing a transaction type ID as a string, or an already-bound transaction type model.
     *
     * @return self Resolved transaction type; no model is returned when lookup or authentication raises an exception.
     */
    public static function routeBinder(self|string $value): self
    {
        if (!auth()->check()) {
            throw new AuthenticationException();
        }
        if ($value instanceof self) {
            $value = (string) $value->type;
        }
        $transactionType = self::where('type', ucfirst($value))->first();
        if (null !== $transactionType) {
            return $transactionType;
        }

        throw new NotFoundHttpException();
    }

    #[Override]
    protected $fillable = ['type'];

    /**
     * Identify whether the transaction type represents a deposit.
     *
     * @return bool True for a deposit; false for any other transaction type. Compares the stored type name with the deposit enum value.
     */
    public function isDeposit(): bool
    {
        return TransactionTypeEnum::DEPOSIT->value === $this->type;
    }

    /**
     * Identify whether the transaction type represents a opening balance.
     *
     * @return bool True for a opening balance; false for any other transaction type. Compares the stored type name with the opening balance enum value.
     */
    public function isOpeningBalance(): bool
    {
        return TransactionTypeEnum::OPENING_BALANCE->value === $this->type;
    }

    /**
     * Identify whether the transaction type represents a transfer.
     *
     * @return bool True for a transfer; false for any other transaction type. Compares the stored type name with the transfer enum value.
     */
    public function isTransfer(): bool
    {
        return TransactionTypeEnum::TRANSFER->value === $this->type;
    }

    /**
     * Identify whether the transaction type represents a withdrawal.
     *
     * @return bool True for a withdrawal; false for any other transaction type. Compares the stored type name with the withdrawal enum value.
     */
    public function isWithdrawal(): bool
    {
        return TransactionTypeEnum::WITHDRAWAL->value === $this->type;
    }

    /**
     * Define the link to transaction journals associated with this transaction type.
     *
     * @return HasMany One-to-many relationship for querying transaction journals associated with this transaction type.
     */
    public function transactionJournals(): HasMany
    {
        return $this->hasMany(TransactionJournal::class);
    }

    #[Override]
    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'updated_at' => 'datetime', 'deleted_at' => 'datetime'];
    }
}
