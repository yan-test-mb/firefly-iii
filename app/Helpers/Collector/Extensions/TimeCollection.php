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
     * Day after.
     *
     * @param string $day Day.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function dayAfter(string $day): GroupCollectorInterface
    {
        $this->query->whereDay('transaction_journals.date', '>=', $day);

        return $this;
    }

    /**
     * Day before.
     *
     * @param string $day Day.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function dayBefore(string $day): GroupCollectorInterface
    {
        $this->query->whereDay('transaction_journals.date', '<=', $day);

        return $this;
    }

    /**
     * Day is.
     *
     * @param string $day Day.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function dayIs(string $day): GroupCollectorInterface
    {
        $this->query->whereDay('transaction_journals.date', '=', $day);

        return $this;
    }

    /**
     * Day is not.
     *
     * @param string $day Day.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function dayIsNot(string $day): GroupCollectorInterface
    {
        $this->query->whereDay('transaction_journals.date', '!=', $day);

        return $this;
    }

    /**
     * Exclude meta date range.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Exclude object range.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Exclude range.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Meta day after.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Meta day before.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Meta day is.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Meta day is not.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Meta month after.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Meta month before.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Meta month is.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Meta month is not.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Meta year after.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Meta year before.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Meta year is.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Meta year is not.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Month after.
     *
     * @param string $month Month.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function monthAfter(string $month): GroupCollectorInterface
    {
        $this->query->whereMonth('transaction_journals.date', '>=', $month);

        return $this;
    }

    /**
     * Month before.
     *
     * @param string $month Month.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function monthBefore(string $month): GroupCollectorInterface
    {
        $this->query->whereMonth('transaction_journals.date', '<=', $month);

        return $this;
    }

    /**
     * Month is.
     *
     * @param string $month Month.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function monthIs(string $month): GroupCollectorInterface
    {
        $this->query->whereMonth('transaction_journals.date', '=', $month);

        return $this;
    }

    /**
     * Month is not.
     *
     * @param string $month Month.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function monthIsNot(string $month): GroupCollectorInterface
    {
        $this->query->whereMonth('transaction_journals.date', '!=', $month);

        return $this;
    }

    /**
     * Object day after.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function objectDayAfter(string $day, string $field): GroupCollectorInterface
    {
        $this->query->whereDay(sprintf('transaction_journals.%s', $field), '>=', $day);

        return $this;
    }

    /**
     * Object day before.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function objectDayBefore(string $day, string $field): GroupCollectorInterface
    {
        $this->query->whereDay(sprintf('transaction_journals.%s', $field), '<=', $day);

        return $this;
    }

    /**
     * Object day is.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function objectDayIs(string $day, string $field): GroupCollectorInterface
    {
        $this->query->whereDay(sprintf('transaction_journals.%s', $field), '=', $day);

        return $this;
    }

    /**
     * Object day is not.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function objectDayIsNot(string $day, string $field): GroupCollectorInterface
    {
        $this->query->whereDay(sprintf('transaction_journals.%s', $field), '!=', $day);

        return $this;
    }

    /**
     * Object month after.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function objectMonthAfter(string $month, string $field): GroupCollectorInterface
    {
        $this->query->whereMonth(sprintf('transaction_journals.%s', $field), '>=', $month);

        return $this;
    }

    /**
     * Object month before.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function objectMonthBefore(string $month, string $field): GroupCollectorInterface
    {
        $this->query->whereMonth(sprintf('transaction_journals.%s', $field), '<=', $month);

        return $this;
    }

    /**
     * Object month is.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function objectMonthIs(string $month, string $field): GroupCollectorInterface
    {
        $this->query->whereMonth(sprintf('transaction_journals.%s', $field), '=', $month);

        return $this;
    }

    /**
     * Object month is not.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function objectMonthIsNot(string $month, string $field): GroupCollectorInterface
    {
        $this->query->whereMonth(sprintf('transaction_journals.%s', $field), '!=', $month);

        return $this;
    }

    /**
     * Object year after.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function objectYearAfter(string $year, string $field): GroupCollectorInterface
    {
        $this->query->whereYear(sprintf('transaction_journals.%s', $field), '>=', $year);

        return $this;
    }

    /**
     * Object year before.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function objectYearBefore(string $year, string $field): GroupCollectorInterface
    {
        $this->query->whereYear(sprintf('transaction_journals.%s', $field), '<=', $year);

        return $this;
    }

    /**
     * Object year is.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function objectYearIs(string $year, string $field): GroupCollectorInterface
    {
        $this->query->whereYear(sprintf('transaction_journals.%s', $field), '=', $year);

        return $this;
    }

    /**
     * Object year is not.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function objectYearIsNot(string $year, string $field): GroupCollectorInterface
    {
        $this->query->whereYear(sprintf('transaction_journals.%s', $field), '!=', $year);

        return $this;
    }

    /**
     * Collect transactions after a specific date.
     *
     * @param Carbon $date Date.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * @param Carbon $date Date.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * @param Carbon $date Date.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * @param Carbon $end End.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function setEnd(Carbon $end): GroupCollectorInterface
    {
        // always got to end of day / start of day for ranges.
        $endStr = $end->format('Y-m-d 23:59:59');

        $this->query->where('transaction_journals.date', '<=', $endStr);

        return $this;
    }

    /**
     * Set meta after.
     *
     * @param Carbon $date Date.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Set meta before.
     *
     * @param Carbon $date Date.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Set meta date range.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * Set object after.
     *
     * @param Carbon $date Date.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function setObjectAfter(Carbon $date, string $field): GroupCollectorInterface
    {
        $afterStr = $date->format('Y-m-d 00:00:00');
        $this->query->where(sprintf('transaction_journals.%s', $field), '>=', $afterStr);

        return $this;
    }

    /**
     * Set object before.
     *
     * @param Carbon $date Date.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function setObjectBefore(Carbon $date, string $field): GroupCollectorInterface
    {
        $afterStr = $date->format('Y-m-d 00:00:00');
        $this->query->where(sprintf('transaction_journals.%s', $field), '<=', $afterStr);

        return $this;
    }

    /**
     * Set object range.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * @param Carbon|null $start Start.
     * @param Carbon|null $end End.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * @param Carbon $start Start.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * @param Carbon $date Date.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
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
     * With meta date.
     *
     * @param string $field Field.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function withMetaDate(string $field): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', $field);
        $this->query->whereNotNull('journal_meta.data');

        return $this;
    }

    /**
     * Year after.
     *
     * @param string $year Year.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function yearAfter(string $year): GroupCollectorInterface
    {
        $this->query->whereYear('transaction_journals.date', '>=', $year);

        return $this;
    }

    /**
     * Year before.
     *
     * @param string $year Year.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function yearBefore(string $year): GroupCollectorInterface
    {
        $this->query->whereYear('transaction_journals.date', '<=', $year);

        return $this;
    }

    /**
     * Year is.
     *
     * @param string $year Year.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function yearIs(string $year): GroupCollectorInterface
    {
        $this->query->whereYear('transaction_journals.date', '=', $year);

        return $this;
    }

    /**
     * Year is not.
     *
     * @param string $year Year.
     *
     * @return GroupCollectorInterface The resulting GroupCollectorInterface.
     */
    public function yearIsNot(string $year): GroupCollectorInterface
    {
        $this->query->whereYear('transaction_journals.date', '!=', $year);

        return $this;
    }
}
