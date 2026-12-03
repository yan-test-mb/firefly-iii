<?php

/*
 * PeriodStatisticRepositoryInterface.php
 * Copyright (c) 2026 james@firefly-iii.org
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

namespace FireflyIII\Repositories\PeriodStatistic;

use Carbon\Carbon;
use FireflyIII\Models\Account;
use FireflyIII\Models\Category;
use FireflyIII\Models\PeriodStatistic;
use FireflyIII\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

interface PeriodStatisticRepositoryInterface
{
    /**
     * All in range for model.
     *
     * @param Account|Category|Tag $model Model.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return Collection The resulting Collection.
     */
    public function allInRangeForModel(Account|Category|Tag $model, Carbon $start, Carbon $end): Collection;

    /**
     * All in range for prefix.
     *
     * @param string $prefix Prefix.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return Collection The resulting Collection.
     */
    public function allInRangeForPrefix(string $prefix, Carbon $start, Carbon $end): Collection;

    /**
     * Delete statistics for collection.
     *
     * @param Collection $set Set.
     *
     * @return void Nothing is returned.
     */
    public function deleteStatisticsForCollection(Collection $set): void;

    /**
     * Delete statistics for model.
     *
     * @param Model $model Model.
     * @param Carbon $date Date.
     *
     * @return void Nothing is returned.
     */
    public function deleteStatisticsForModel(Model $model, Carbon $date): void;

    /**
     * Delete statistics for prefix.
     *
     * @param string $prefix Prefix.
     * @param Collection $dates Dates.
     *
     * @return void Nothing is returned.
     */
    public function deleteStatisticsForPrefix(string $prefix, Collection $dates): void;

    /**
     * Delete statistics for type.
     *
     * @param string $class Class.
     * @param Collection $objects Objects.
     * @param Collection $dates Dates.
     *
     * @return void Nothing is returned.
     */
    public function deleteStatisticsForType(string $class, Collection $objects, Collection $dates): void;

    /**
     * Find period statistic.
     *
     * @param Model $model Model.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param string $type Type.
     *
     * @return Collection The period statistic.
     */
    public function findPeriodStatistic(Model $model, Carbon $start, Carbon $end, string $type): Collection;

    /**
     * Find period statistics.
     *
     * @param Model $model Model.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param array $types Types.
     *
     * @return Collection The period statistics.
     */
    public function findPeriodStatistics(Model $model, Carbon $start, Carbon $end, array $types): Collection;

    /**
     * Save prefixed statistic.
     *
     * @param string $prefix Prefix.
     * @param int $currencyId Currency ID.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param string $type Type.
     * @param int $count Count.
     * @param string $amount Amount.
     *
     * @return PeriodStatistic The resulting PeriodStatistic.
     */
    public function savePrefixedStatistic(
        string $prefix,
        int $currencyId,
        Carbon $start,
        Carbon $end,
        string $type,
        int $count,
        string $amount
    ): PeriodStatistic;

    /**
     * Save statistic.
     *
     * @param Model $model Model.
     * @param int $currencyId Currency ID.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param string $type Type.
     * @param int $count Count.
     * @param string $amount Amount.
     *
     * @return PeriodStatistic The resulting PeriodStatistic.
     */
    public function saveStatistic(Model $model, int $currencyId, Carbon $start, Carbon $end, string $type, int $count, string $amount): PeriodStatistic;
}
