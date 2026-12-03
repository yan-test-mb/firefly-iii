<?php

/**
 * PiggyBankRepetition.php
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
use FireflyIII\Casts\SeparateTimezoneCaster;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * @property string $current_amount
 */
final class PiggyBankRepetition extends Model
{
    use ReturnsIntegerIdTrait;

    #[Override]
    protected $fillable = ['piggy_bank_id', 'start_date', 'start_date_tz', 'target_date', 'target_date_tz', 'current_amount'];

    /**
     * Get the amount
     *
     * @return Attribute Eloquent attribute that yields or stores the amount saved in the repetition as a decimal string.
     */
    public function currentAmount(): Attribute
    {
        return Attribute::make(get: static fn ($value): string => (string) $value);
    }

    /**
     * Match saving periods with the exact start and target dates.
     *
     * @param EloquentBuilder $query Builder for piggy-bank saving periods.
     * @param Carbon $start Expected start date, compared as YYYY-MM-DD.
     * @param Carbon $target Expected goal date, compared as YYYY-MM-DD.
     *
     * @return EloquentBuilder Builder restricted to both supplied dates.
     */
    #[Scope]
    public function onDates(EloquentBuilder $query, Carbon $start, Carbon $target): EloquentBuilder
    {
        return $query->where('start_date', $start->format('Y-m-d'))->where('target_date', $target->format('Y-m-d'));
    }

    /**
     * Define the link to the piggy bank referenced by this piggy-bank saving period.
     *
     * @return BelongsTo Inverse relationship for querying the piggy bank referenced by this piggy-bank saving period.
     */
    public function piggyBank(): BelongsTo
    {
        return $this->belongsTo(PiggyBank::class);
    }

    /**
     * Normalize the identifier of the piggy bank on this piggy-bank saving period.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the piggy bank as an integer.
     */
    public function piggyBankId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Match saving periods that cover a day, treating null dates as open boundaries.
     *
     * @return EloquentBuilder
     *
     * @param EloquentBuilder $query Builder for saving periods to filter.
     * @param Carbon $date Reference day to compare against the inclusive start and target boundaries.
     */
    #[Scope]
    public function relevantOnDate(EloquentBuilder $query, Carbon $date)
    {
        return $query->where(static function (EloquentBuilder $q) use ($date): void {
            $q->where('start_date', '<=', $date->format('Y-m-d 00:00:00'));
            $q->orWhereNull('start_date');
        })->where(static function (EloquentBuilder $q) use ($date): void {
            $q->where('target_date', '>=', $date->format('Y-m-d 00:00:00'));
            $q->orWhereNull('target_date');
        });
    }

    /**
     * Store the amount saved during the piggy-bank period as a string.
     *
     * @param mixed $value
     *
     *
     * @return void No value; updates the current_amount attribute on this model.
     */
    public function setCurrentAmountAttribute($value): void
    {
        $this->attributes['current_amount'] = (string) $value;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'created_at'      => 'datetime',
            'updated_at'      => 'datetime',
            'start_date'      => SeparateTimezoneCaster::class,
            'target_date'     => SeparateTimezoneCaster::class,
            'virtual_balance' => 'string',
        ];
    }
}
