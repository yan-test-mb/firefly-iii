<?php

/**
 * AutoBudget.php
 * Copyright (c) 2020 james@firefly-iii.org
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

use FireflyIII\Handlers\Observer\AutoBudgetObserver;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

/**
 * @property TransactionCurrency $transactionCurrency
 */
#[ObservedBy([AutoBudgetObserver::class])]
final class AutoBudget extends Model
{
    use ReturnsIntegerIdTrait;
    use SoftDeletes;

    /**
     * Read the automatic budget allocation without floating-point conversion.
     *
     * @return Attribute Eloquent attribute that yields or stores the amount automatically allocated per period as a decimal string.
     */
    public function amount(): Attribute
    {
        return Attribute::make(get: static fn ($value): string => (string) $value);
    }

    #[Override]
    protected $fillable = ['budget_id', 'amount', 'period', 'native_amount'];

    /**
     * Define the link to the budget referenced by this automatic budget rule.
     *
     * @return BelongsTo Inverse relationship for querying the budget referenced by this automatic budget rule.
     */
    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    /**
     * Normalize the identifier of the budget on this automatic budget rule.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the budget as an integer.
     */
    public function budgetId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to the currency in which this automatic budget rule records amounts.
     *
     * @return BelongsTo Inverse relationship for querying the currency in which this automatic budget rule records amounts.
     */
    public function transactionCurrency(): BelongsTo
    {
        return $this->belongsTo(TransactionCurrency::class);
    }

    /**
     * Normalize the identifier of the main transaction currency on this automatic budget rule.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the main transaction currency as an integer.
     */
    public function transactionCurrencyId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    #[Override]
    protected function casts(): array
    {
        return ['amount' => 'string', 'native_amount' => 'string'];
    }
}
