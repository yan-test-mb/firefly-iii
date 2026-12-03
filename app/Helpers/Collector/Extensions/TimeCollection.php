<?php

/**
 * TimeCollection.php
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

use Carbon\Carbon;
use FireflyIII\Helpers\Collector\GroupCollectorInterface;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

/**
 * Trait TimeCollection
 */
trait TimeCollection
{
    /**
     * Filter transactions whose journal date falls on or after the given day of the month.
     *
     * @param string $day Day of month ("1" to "31") lower bound (inclusive).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function dayAfter(string $day): GroupCollectorInterface
    {
        $this->query->whereDay('transaction_journals.date', '>=', $day);

        return $this;
    }

    /**
     * Filter transactions whose journal date falls on or before the given day of the month.
     *
     * @param string $day Day of month ("1" to "31") upper bound (inclusive).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function dayBefore(string $day): GroupCollectorInterface
    {
        $this->query->whereDay('transaction_journals.date', '<=', $day);

        return $this;
    }

    /**
     * Filter transactions whose journal date falls on the given day of the month.
     *
     * @param string $day Day of month ("1" to "31") to match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function dayIs(string $day): GroupCollectorInterface
    {
        $this->query->whereDay('transaction_journals.date', '=', $day);

        return $this;
    }

    /**
     * Filter transactions whose journal date does not fall on the given day of the month.
     *
     * @param string $day Day of month ("1" to "31") to exclude.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function dayIsNot(string $day): GroupCollectorInterface
    {
        $this->query->whereDay('transaction_journals.date', '!=', $day);

        return $this;
    }

    /**
     * Exclude transactions whose date metadata field falls within the given inclusive date range.
     *
     * @param Carbon $start Range start date (normalized to start of day; swapped with $end if later).
     * @param Carbon $end Range end date (normalized to end of day).
     * @param string $field Journal metadata date field name (e.g., "interest_date", "book_date").
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function excludeMetaDateRange(Carbon $start, Carbon $end, string $field): GroupCollectorInterface
    {
        if ($end < $start) {
            [$start, $end] = [$end, $start];
        }
        $end                 = clone $end; // this is so weird, but it works if $end and $start secretly point to the same object.
        $end->endOfDay();
        $start->startOfDay();
        $this->withMetaDate($field);

        $filter              = static function (array $object) use ($field, $start, $end): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    if ($transaction[$field]->lt($start)) {
                        return true;
                    }

                    return $transaction[$field]->gt($end);
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Exclude transactions whose specified journal date column falls within the given date range.
     *
     * @param Carbon $start Range start date (00:00:00).
     * @param Carbon $end Range end date (23:59:59).
     * @param string $field Column name on transaction_journals (e.g., "created_at", "updated_at").
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function excludeObjectRange(Carbon $start, Carbon $end, string $field): GroupCollectorInterface
    {
        $after  = $start->format('Y-m-d 00:00:00');
        $before = $end->format('Y-m-d 23:59:59');

        $this->query->where(sprintf('transaction_journals.%s', $field), '<', $after);
        $this->query->orWhere(sprintf('transaction_journals.%s', $field), '>', $before);

        return $this;
    }

    /**
     * Exclude transactions whose journal date falls within the given inclusive date range.
     *
     * @param Carbon $start Range start date (00:00:00; swapped with $end if later).
     * @param Carbon $end Range end date (23:59:59).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function excludeRange(Carbon $start, Carbon $end): GroupCollectorInterface
    {
        if ($end < $start) {
            [$start, $end] = [$end, $start];
        }
        $startStr = $start->format('Y-m-d 00:00:00');
        $endStr   = $end->format('Y-m-d 23:59:59');
        $this->query->where(function (EloquentBuilder $q) use ($startStr, $endStr): void {
            $q->where('transaction_journals.date', '<', $startStr);
            $q->orWhere('transaction_journals.date', '>', $endStr);
        });

        return $this;
    }

    /**
     * Filter transactions whose date metadata field has a day of month on or after the given day.
     *
     * @param string $day Day of month ("1" to "31") lower bound (inclusive).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function metaDayAfter(string $day, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $day): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return $transaction[$field]->day >= (int) $day;
                }
            }

            return true;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field has a day of month on or before the given day.
     *
     * @param string $day Day of month ("1" to "31") upper bound (inclusive).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function metaDayBefore(string $day, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $day): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return $transaction[$field]->day <= (int) $day;
                }
            }

            return true;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field matches the given day of month.
     *
     * @param string $day Day of month ("1" to "31") to match.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function metaDayIs(string $day, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $day): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return (int) $day === $transaction[$field]->day;
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field does not match the given day of month.
     *
     * @param string $day Day of month ("1" to "31") to exclude.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function metaDayIsNot(string $day, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $day): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return (int) $day !== $transaction[$field]->day;
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field has a month number on or after the given month.
     *
     * @param string $month Month number ("1" to "12") lower bound (inclusive).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function metaMonthAfter(string $month, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $month): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return $transaction[$field]->month >= (int) $month;
                }
            }

            return true;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field has a month number on or before the given month.
     *
     * @param string $month Month number ("1" to "12") upper bound (inclusive).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function metaMonthBefore(string $month, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $month): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return $transaction[$field]->month <= (int) $month;
                }
            }

            return true;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field matches the given month number.
     *
     * @param string $month Month number ("1" to "12") to match.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function metaMonthIs(string $month, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $month): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return (int) $month === $transaction[$field]->month;
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field does not match the given month number.
     *
     * @param string $month Month number ("1" to "12") to exclude.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function metaMonthIsNot(string $month, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $month): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return (int) $month !== $transaction[$field]->month;
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field has a year on or after the given year.
     *
     * @param string $year Four-digit year lower bound (inclusive).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function metaYearAfter(string $year, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $year): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return $transaction[$field]->year >= (int) $year;
                }
            }

            return true;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field has a year on or before the given year.
     *
     * @param string $year Four-digit year upper bound (inclusive).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function metaYearBefore(string $year, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $year): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return $transaction[$field]->year <= (int) $year;
                }
            }

            return true;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field matches the given year.
     *
     * @param string $year Four-digit year to match.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function metaYearIs(string $year, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $year): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return $year === (string) $transaction[$field]->year;
                }
            }

            return true;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field does not match the given year.
     *
     * @param string $year Four-digit year to exclude.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function metaYearIsNot(string $year, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $year): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return $year !== (string) $transaction[$field]->year;
                }
            }

            return true;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose journal date has a month number on or after the given month.
     *
     * @param string $month Month number ("1" to "12") lower bound (inclusive).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function monthAfter(string $month): GroupCollectorInterface
    {
        $this->query->whereMonth('transaction_journals.date', '>=', $month);

        return $this;
    }

    /**
     * Filter transactions whose journal date has a month number on or before the given month.
     *
     * @param string $month Month number ("1" to "12") upper bound (inclusive).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function monthBefore(string $month): GroupCollectorInterface
    {
        $this->query->whereMonth('transaction_journals.date', '<=', $month);

        return $this;
    }

    /**
     * Filter transactions whose journal date falls in the given month number.
     *
     * @param string $month Month number ("1" to "12") to match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function monthIs(string $month): GroupCollectorInterface
    {
        $this->query->whereMonth('transaction_journals.date', '=', $month);

        return $this;
    }

    /**
     * Filter transactions whose journal date does not fall in the given month number.
     *
     * @param string $month Month number ("1" to "12") to exclude.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function monthIsNot(string $month): GroupCollectorInterface
    {
        $this->query->whereMonth('transaction_journals.date', '!=', $month);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column has a day of month on or after the given day.
     *
     * @param string $day Day of month ("1" to "31") lower bound (inclusive).
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function objectDayAfter(string $day, string $field): GroupCollectorInterface
    {
        $this->query->whereDay(sprintf('transaction_journals.%s', $field), '>=', $day);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column has a day of month on or before the given day.
     *
     * @param string $day Day of month ("1" to "31") upper bound (inclusive).
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function objectDayBefore(string $day, string $field): GroupCollectorInterface
    {
        $this->query->whereDay(sprintf('transaction_journals.%s', $field), '<=', $day);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column matches the given day of month.
     *
     * @param string $day Day of month ("1" to "31") to match.
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function objectDayIs(string $day, string $field): GroupCollectorInterface
    {
        $this->query->whereDay(sprintf('transaction_journals.%s', $field), '=', $day);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column does not match the given day of month.
     *
     * @param string $day Day of month ("1" to "31") to exclude.
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function objectDayIsNot(string $day, string $field): GroupCollectorInterface
    {
        $this->query->whereDay(sprintf('transaction_journals.%s', $field), '!=', $day);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column has a month on or after the given month.
     *
     * @param string $month Month number ("1" to "12") lower bound (inclusive).
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function objectMonthAfter(string $month, string $field): GroupCollectorInterface
    {
        $this->query->whereMonth(sprintf('transaction_journals.%s', $field), '>=', $month);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column has a month on or before the given month.
     *
     * @param string $month Month number ("1" to "12") upper bound (inclusive).
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function objectMonthBefore(string $month, string $field): GroupCollectorInterface
    {
        $this->query->whereMonth(sprintf('transaction_journals.%s', $field), '<=', $month);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column matches the given month.
     *
     * @param string $month Month number ("1" to "12") to match.
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function objectMonthIs(string $month, string $field): GroupCollectorInterface
    {
        $this->query->whereMonth(sprintf('transaction_journals.%s', $field), '=', $month);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column does not match the given month.
     *
     * @param string $month Month number ("1" to "12") to exclude.
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function objectMonthIsNot(string $month, string $field): GroupCollectorInterface
    {
        $this->query->whereMonth(sprintf('transaction_journals.%s', $field), '!=', $month);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column has a year on or after the given year.
     *
     * @param string $year Four-digit year lower bound (inclusive).
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function objectYearAfter(string $year, string $field): GroupCollectorInterface
    {
        $this->query->whereYear(sprintf('transaction_journals.%s', $field), '>=', $year);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column has a year on or before the given year.
     *
     * @param string $year Four-digit year upper bound (inclusive).
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function objectYearBefore(string $year, string $field): GroupCollectorInterface
    {
        $this->query->whereYear(sprintf('transaction_journals.%s', $field), '<=', $year);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column matches the given year.
     *
     * @param string $year Four-digit year to match.
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function objectYearIs(string $year, string $field): GroupCollectorInterface
    {
        $this->query->whereYear(sprintf('transaction_journals.%s', $field), '=', $year);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column does not match the given year.
     *
     * @param string $year Four-digit year to exclude.
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function objectYearIsNot(string $year, string $field): GroupCollectorInterface
    {
        $this->query->whereYear(sprintf('transaction_journals.%s', $field), '!=', $year);

        return $this;
    }

    /**
     * Collect transactions after a specific date.
     *
     * @param Carbon $date Inclusive lower bound date (evaluated from 00:00:00).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setAfter(Carbon $date): GroupCollectorInterface
    {
        $afterStr = $date->format('Y-m-d 00:00:00');
        $this->query->where('transaction_journals.date', '>=', $afterStr);

        return $this;
    }

    /**
     * Collect transactions before a specific date.
     *
     * @param Carbon $date Inclusive upper bound date (evaluated through 23:59:59).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setBefore(Carbon $date): GroupCollectorInterface
    {
        $beforeStr = $date->format('Y-m-d 23:59:59');
        $this->query->where('transaction_journals.date', '<=', $beforeStr);

        return $this;
    }

    /**
     * Collect transactions created on a specific date.
     *
     * @param Carbon $date Date whose full day (00:00:00 to 23:59:59) transaction_journals.created_at must fall within.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setCreatedAt(Carbon $date): GroupCollectorInterface
    {
        $after  = $date->format('Y-m-d 00:00:00');
        $before = $date->format('Y-m-d 23:59:59');
        $this->query->where('transaction_journals.created_at', '>=', $after);
        $this->query->where('transaction_journals.created_at', '<=', $before);

        return $this;
    }

    /**
     * Set the end time of the results to return.
     *
     * @param Carbon $end Inclusive upper bound date for transaction_journals.date (through 23:59:59).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setEnd(Carbon $end): GroupCollectorInterface
    {
        // always got to end of day / start of day for ranges.
        $endStr = $end->format('Y-m-d 23:59:59');

        $this->query->where('transaction_journals.date', '<=', $endStr);

        return $this;
    }

    /**
     * Filter transactions whose date metadata field is on or after the start of the given date.
     *
     * @param Carbon $date Inclusive lower bound date (normalized to start of day).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setMetaAfter(Carbon $date, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $date->startOfDay();
        $filter              = static function (array $object) use ($field, $date): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return $transaction[$field]->gte($date);
                }
            }

            return true;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field is on or before the given date.
     *
     * @param Carbon $date Inclusive upper bound date.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setMetaBefore(Carbon $date, string $field): GroupCollectorInterface
    {
        $this->withMetaDate($field);
        $filter              = static function (array $object) use ($field, $date): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return $transaction[$field]->lte($date);
                }
            }

            return true;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose date metadata field falls within the given inclusive date range.
     *
     * @param Carbon $start Range start date (normalized to start of day; swapped with $end if later).
     * @param Carbon $end Range end date (normalized to end of day).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setMetaDateRange(Carbon $start, Carbon $end, string $field): GroupCollectorInterface
    {
        if ($end < $start) {
            [$start, $end] = [$end, $start];
        }
        $end                 = clone $end; // this is so weird, but it works if $end and $start secretly point to the same object.
        $end->endOfDay();
        $start->startOfDay();
        $this->withMetaDate($field);

        $filter              = static function (array $object) use ($field, $start, $end): bool {
            foreach ($object['transactions'] as $transaction) {
                if (array_key_exists($field, $transaction) && $transaction[$field] instanceof Carbon) {
                    return $transaction[$field]->gte($start) && $transaction[$field]->lte($end);
                }
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column is on or after the start of the given date.
     *
     * @param Carbon $date Inclusive lower bound date (00:00:00).
     * @param string $field Column name on transaction_journals to compare.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setObjectAfter(Carbon $date, string $field): GroupCollectorInterface
    {
        $afterStr = $date->format('Y-m-d 00:00:00');
        $this->query->where(sprintf('transaction_journals.%s', $field), '>=', $afterStr);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column is on or before the start of the given date.
     *
     * @param Carbon $date Inclusive upper bound date (00:00:00).
     * @param string $field Column name on transaction_journals to compare.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setObjectBefore(Carbon $date, string $field): GroupCollectorInterface
    {
        $afterStr = $date->format('Y-m-d 00:00:00');
        $this->query->where(sprintf('transaction_journals.%s', $field), '<=', $afterStr);

        return $this;
    }

    /**
     * Filter transactions whose specified journal date column falls within the given inclusive date range.
     *
     * @param Carbon $start Range start date (00:00:00).
     * @param Carbon $end Range end date (23:59:59).
     * @param string $field Column name on transaction_journals to compare.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setObjectRange(Carbon $start, Carbon $end, string $field): GroupCollectorInterface
    {
        $after  = $start->format('Y-m-d 00:00:00');
        $before = $end->format('Y-m-d 23:59:59');
        $this->query->where(sprintf('transaction_journals.%s', $field), '>=', $after);
        $this->query->where(sprintf('transaction_journals.%s', $field), '<=', $before);

        return $this;
    }

    /**
     * Set the start and end time of the results to return.
     *
     * Can either or both be NULL
     *
     * @param Carbon|null $start Inclusive start date (00:00:00), or null for no lower bound.
     * @param Carbon|null $end Inclusive end date (23:59:59), or null for no upper bound.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setRange(?Carbon $start, ?Carbon $end): GroupCollectorInterface
    {
        if ($start instanceof Carbon && $end instanceof Carbon && $end < $start) {
            [$start, $end] = [$end, $start];
        }
        // always got to end of day / start of day for ranges.
        $startStr = $start?->format('Y-m-d 00:00:00');
        $endStr   = $end?->format('Y-m-d 23:59:59');

        if ($start instanceof Carbon) {
            $this->query->where('transaction_journals.date', '>=', $startStr);
        }
        if ($end instanceof Carbon) {
            $this->query->where('transaction_journals.date', '<=', $endStr);
        }

        return $this;
    }

    /**
     * Set the start time of the results to return.
     *
     * @param Carbon $start Inclusive lower bound date for transaction_journals.date (from 00:00:00).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setStart(Carbon $start): GroupCollectorInterface
    {
        $startStr = $start->format('Y-m-d 00:00:00');

        $this->query->where('transaction_journals.date', '>=', $startStr);

        return $this;
    }

    /**
     * Collect transactions updated on a specific date.
     *
     * @param Carbon $date Date whose full day (00:00:00 to 23:59:59) transaction_journals.updated_at must fall within.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setUpdatedAt(Carbon $date): GroupCollectorInterface
    {
        $after  = $date->format('Y-m-d 00:00:00');
        $before = $date->format('Y-m-d 23:59:59');
        $this->query->where('transaction_journals.updated_at', '>=', $after);
        $this->query->where('transaction_journals.updated_at', '<=', $before);

        return $this;
    }

    /**
     * Join journal metadata and require a non-null entry for the given date metadata field.
     *
     * @param string $field Journal metadata date field name required to exist.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withMetaDate(string $field): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', $field);
        $this->query->whereNotNull('journal_meta.data');

        return $this;
    }

    /**
     * Filter transactions whose journal date year is on or after the given year.
     *
     * @param string $year Four-digit year lower bound (inclusive).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function yearAfter(string $year): GroupCollectorInterface
    {
        $this->query->whereYear('transaction_journals.date', '>=', $year);

        return $this;
    }

    /**
     * Filter transactions whose journal date year is on or before the given year.
     *
     * @param string $year Four-digit year upper bound (inclusive).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function yearBefore(string $year): GroupCollectorInterface
    {
        $this->query->whereYear('transaction_journals.date', '<=', $year);

        return $this;
    }

    /**
     * Filter transactions whose journal date falls in the given year.
     *
     * @param string $year Four-digit year to match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function yearIs(string $year): GroupCollectorInterface
    {
        $this->query->whereYear('transaction_journals.date', '=', $year);

        return $this;
    }

    /**
     * Filter transactions whose journal date does not fall in the given year.
     *
     * @param string $year Four-digit year to exclude.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function yearIsNot(string $year): GroupCollectorInterface
    {
        $this->query->whereYear('transaction_journals.date', '!=', $year);

        return $this;
    }
}
