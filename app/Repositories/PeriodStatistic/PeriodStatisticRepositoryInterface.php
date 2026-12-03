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
     * Read statistics for the given account, category or tag wholly contained in the interval.
     *
     * @param Account|Category|Tag $model Model whose primary period statistics are being read, deleted or written.
     * @param Carbon $start Start timestamp of the statistics period.
     * @param Carbon $end End timestamp of the statistics period.
     *
     * @return Collection<int, PeriodStatistic> Matching statistics linked to the model.
     */
    public function allInRangeForModel(Account|Category|Tag $model, Carbon $start, Carbon $end): Collection;

    /**
     * Read administration statistics of prefixed types wholly contained in the interval.
     *
     * @param string $prefix Leading portion of the statistic type key.
     * @param Carbon $start Start timestamp of the statistics period.
     * @param Carbon $end End timestamp of the statistics period.
     *
     * @return Collection<int, PeriodStatistic> Statistics whose type begins with the prefix.
     */
    public function allInRangeForPrefix(string $prefix, Carbon $start, Carbon $end): Collection;

    /**
     * Leave batch statistic invalidation disabled.
     *
     * @param Collection $set Transaction journals intended for invalidation; currently unused.
     *
     * @return void No value; this method does not currently delete statistics.
     */
    public function deleteStatisticsForCollection(Collection $set): void;

    /**
     * Delete statistics linked to the given model whose periods contain the date.
     *
     * @param Model $model Model whose primary period statistics are being read, deleted or written.
     * @param Carbon $date Date that must lie within the stored period.
     *
     * @return void No value; matching statistics are removed.
     */
    public function deleteStatisticsForModel(Model $model, Carbon $date): void;

    /**
     * Delete prefixed statistics whose periods overlap at least one supplied date.
     *
     * @param string $prefix Leading portion of the statistic type key.
     * @param Collection $dates Collection of dates to test against stored period boundaries.
     *
     * @return void No value; matching statistics for the administration are removed.
     */
    public function deleteStatisticsForPrefix(string $prefix, Collection $dates): void;

    /**
     * Delete statistics associated with selected model IDs whose periods cover a supplied date.
     *
     * @param string $class Fully qualified model class stored as the polymorphic type.
     * @param Collection $objects Collection of models whose primary keys are eligible for deletion.
     * @param Collection $dates Collection of dates to test against stored period boundaries.
     *
     * @return void No value; matching statistics are removed.
     */
    public function deleteStatisticsForType(string $class, Collection $objects, Collection $dates): void;

    /**
     * Find model statistics for an exact period and statistic type.
     *
     * @param Model $model Model whose primary period statistics are being read, deleted or written.
     * @param Carbon $start Start timestamp of the statistics period.
     * @param Carbon $end End timestamp of the statistics period.
     * @param string $type Statistic type key, such as an income or expense statistic.
     *
     * @return Collection<int, PeriodStatistic> Rows of the requested statistic type for those exact period boundaries.
     */
    public function findPeriodStatistic(Model $model, Carbon $start, Carbon $end, string $type): Collection;

    /**
     * Find model statistics for an exact period and any of the supplied statistic types.
     *
     * @param Model $model Model whose primary period statistics are being read, deleted or written.
     * @param Carbon $start Start timestamp of the statistics period.
     * @param Carbon $end End timestamp of the statistics period.
     * @param array<string> $types Stored statistic type keys to match.
     *
     * @return Collection<int, PeriodStatistic> Rows of the requested types for those exact period boundaries.
     */
    public function findPeriodStatistics(Model $model, Carbon $start, Carbon $end, array $types): Collection;

    /**
     * Insert an administration statistic with its type prefixed and no associated model.
     *
     * @param string $prefix Leading portion of the statistic type key.
     * @param int $currencyId ID of the currency in which the statistic amount is expressed.
     * @param Carbon $start Start timestamp of the statistics period.
     * @param Carbon $end End timestamp of the statistics period.
     * @param string $type Statistic type key, such as an income or expense statistic.
     * @param int $count Number of entries represented by the statistic.
     * @param string $amount Aggregate monetary amount as a decimal string.
     *
     * @return PeriodStatistic Newly persisted period statistic with type stored as prefix_type.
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
     * Insert a period statistic associated with a model in the current administration.
     *
     * @param Model $model Model whose primary period statistics are being read, deleted or written.
     * @param int $currencyId ID of the currency in which the statistic amount is expressed.
     * @param Carbon $start Start timestamp of the statistics period.
     * @param Carbon $end End timestamp of the statistics period.
     * @param string $type Statistic type key, such as an income or expense statistic.
     * @param int $count Number of entries represented by the statistic.
     * @param string $amount Aggregate monetary amount as a decimal string.
     *
     * @return PeriodStatistic Newly persisted statistic attached to the supplied model.
     */
    public function saveStatistic(Model $model, int $currencyId, Carbon $start, Carbon $end, string $type, int $count, string $amount): PeriodStatistic;
}
