<?php

/**
 * AmountCollection.php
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

namespace FireflyIII\Helpers\Collector\Extensions;

use FireflyIII\Helpers\Collector\GroupCollectorInterface;
use FireflyIII\Support\Facades\Steam;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

/**
 * Trait AmountCollection
 */
trait AmountCollection
{
    /**
     * Get transactions with a specific amount.
     *
     * @param string $amount Decimal amount string matched against the transaction's primary amount.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function amountIs(string $amount): GroupCollectorInterface
    {
        $this->query->where(static function (EloquentBuilder $q) use ($amount): void {
            $q->where('source.amount', Steam::negative($amount));
        });

        return $this;
    }

    /**
     * Exclude transactions whose primary amount equals the given amount.
     *
     * @param string $amount Decimal amount string to exclude.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function amountIsNot(string $amount): GroupCollectorInterface
    {
        $this->query->where(static function (EloquentBuilder $q) use ($amount): void {
            $q->where('source.amount', '!=', Steam::negative($amount));
        });

        return $this;
    }

    /**
     * Get transactions where the amount is less than.
     *
     * @param string $amount Maximum decimal amount threshold (inclusive).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function amountLess(string $amount): GroupCollectorInterface
    {
        $this->query->where(static function (EloquentBuilder $q) use ($amount): void {
            $q->where('destination.amount', '<=', Steam::positive($amount));
        });

        return $this;
    }

    /**
     * Get transactions where the amount is more than.
     *
     * @param string $amount Minimum decimal amount threshold (inclusive).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function amountMore(string $amount): GroupCollectorInterface
    {
        $this->query->where(static function (EloquentBuilder $q) use ($amount): void {
            $q->where('destination.amount', '>=', Steam::positive($amount));
        });

        return $this;
    }

    /**
     * Get transactions with a specific foreign amount.
     *
     * @param string $amount Decimal foreign amount string that transactions must match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function foreignAmountIs(string $amount): GroupCollectorInterface
    {
        $this->query->where(static function (EloquentBuilder $q) use ($amount): void {
            $q->whereNotNull('source.foreign_amount');
            $q->where('source.foreign_amount', Steam::negative($amount));
        });

        return $this;
    }

    /**
     * Get transactions with a specific foreign amount.
     *
     * @param string $amount Decimal foreign amount string to exclude (null foreign amounts remain included).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function foreignAmountIsNot(string $amount): GroupCollectorInterface
    {
        $this->query->where(static function (EloquentBuilder $q) use ($amount): void {
            $q->whereNull('source.foreign_amount');
            $q->orWhere('source.foreign_amount', '!=', Steam::negative($amount));
        });

        return $this;
    }

    /**
     * Get transactions where the amount is less than.
     *
     * @param string $amount Maximum decimal foreign amount threshold (inclusive).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function foreignAmountLess(string $amount): GroupCollectorInterface
    {
        $this->query->where(static function (EloquentBuilder $q) use ($amount): void {
            $q->whereNotNull('destination.foreign_amount');
            $q->where('destination.foreign_amount', '<=', Steam::positive($amount));
        });

        return $this;
    }

    /**
     * Get transactions where the amount is more than.
     *
     * @param string $amount Minimum decimal foreign amount threshold (inclusive).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function foreignAmountMore(string $amount): GroupCollectorInterface
    {
        $this->query->where(static function (EloquentBuilder $q) use ($amount): void {
            $q->whereNotNull('destination.foreign_amount');
            $q->where('destination.foreign_amount', '>=', Steam::positive($amount));
        });

        return $this;
    }

    /**
     * Limit results to transactions that have a foreign currency assigned.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function hasForeignCurrencyId(): GroupCollectorInterface
    {
        $this->query->where(static function (EloquentBuilder $q): void {
            $q->whereNotNull('source.foreign_currency_id');
        });

        return $this;
    }

    /**
     * Limit results to transactions that do not have a foreign currency assigned.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function hasNoForeignCurrencyId(): GroupCollectorInterface
    {
        $this->query->where(static function (EloquentBuilder $q): void {
            $q->whereNull('source.foreign_currency_id');
        });

        return $this;
    }
}
