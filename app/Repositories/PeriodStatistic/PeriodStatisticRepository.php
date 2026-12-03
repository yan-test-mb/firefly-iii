<?php

/*
 * PeriodStatisticRepository.php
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
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Override;

final class PeriodStatisticRepository implements PeriodStatisticRepositoryInterface, UserGroupInterface
{
    use UserGroupTrait;

    /**
     * Read statistics for the given account, category or tag wholly contained in the interval.
     *
     * @param Account|Category|Tag $model Model whose primary period statistics are being read, deleted or written.
     * @param Carbon $start Start timestamp of the statistics period.
     * @param Carbon $end End timestamp of the statistics period.
     *
     * @return Collection<int, PeriodStatistic> Matching statistics linked to the model.
     */
    #[Override]
    public function allInRangeForModel(Account|Category|Tag $model, Carbon $start, Carbon $end): Collection
    {
        return $model->primaryPeriodStatistics()->where('start', '>=', $start)->where('end', '<=', $end)->get();
    }

    /**
     * Read administration statistics of prefixed types wholly contained in the interval.
     *
     * @param string $prefix Leading portion of the statistic type key.
     * @param Carbon $start Start timestamp of the statistics period.
     * @param Carbon $end End timestamp of the statistics period.
     *
     * @return Collection<int, PeriodStatistic> Statistics whose type begins with the prefix.
     */
    #[Override]
    public function allInRangeForPrefix(string $prefix, Carbon $start, Carbon $end): Collection
    {
        Log::debug(sprintf('Collect all statistics where type starts with "%s"', $prefix));
        Log::debug(sprintf('Between %s and %s', $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')));

        return $this->userGroup->periodStatistics()
            ->where('type', 'LIKE', sprintf('%s%%', $prefix))
            ->where('start', '>=', $start)
            ->where('end', '<=', $end)
            ->get()
        ;
    }

    /**
     * Leave batch statistic invalidation disabled.
     *
     * @param Collection $set Transaction journals intended for invalidation; currently unused.
     *
     * @return void No value; this method does not currently delete statistics.
     */
    #[Override]
    public function deleteStatisticsForCollection(Collection $set): void
    {
        //        Log::debug(sprintf('Delete statistics for %d transaction journals.', count($set)));
        //        // collect all transactions:
        //        $transactions = Transaction::whereIn('transaction_journal_id', $set->pluck('id')->toArray())->get(['transactions.*']);
        //        Log::debug('Collected transaction IDs', $transactions->pluck('id')->toArray());
        //
        //        // collect all accounts and delete stats:
        //        $accounts     = Account::whereIn('id', $transactions->pluck('account_id')->toArray())->get(['accounts.*']);
        //        Log::debug('Collected account IDs', $accounts->pluck('id')->toArray());
        //        $dates        = $set->pluck('date');
        //        $this->deleteStatisticsForType(Account::class, $accounts, $dates);
        //
        //        // remove for no tag, no cat, etc.
        //        if (0 === $categories->count()) {
        //            Log::debug('No categories, delete "no_category" stats.');
        //            $this->deleteStatisticsForPrefix('no_category', $dates);
        //        }
        //        if (0 === $budgets->count()) {
        //            Log::debug('No budgets, delete "no_category" stats.');
        //            $this->deleteStatisticsForPrefix('no_budget', $dates);
        //        }
        //        if (0 === $tags->count()) {
        //            Log::debug('No tags, delete "no_category" stats.');
        //            $this->deleteStatisticsForPrefix('no_tag', $dates);
        //        }
    }

    /**
     * Delete statistics linked to the given model whose periods contain the date.
     *
     * @param Model $model Model whose primary period statistics are being read, deleted or written.
     * @param Carbon $date Date that must lie within the stored period.
     *
     * @return void No value; matching statistics are removed.
     */
    #[Override]
    public function deleteStatisticsForModel(Model $model, Carbon $date): void
    {
        $model->primaryPeriodStatistics()->where('start', '<=', $date)->where('end', '>=', $date)->delete();
    }

    /**
     * Delete prefixed statistics whose periods overlap at least one supplied date.
     *
     * @param string $prefix Leading portion of the statistic type key.
     * @param Collection $dates Collection of dates to test against stored period boundaries.
     *
     * @return void No value; matching statistics for the administration are removed.
     */
    #[Override]
    public function deleteStatisticsForPrefix(string $prefix, Collection $dates): void
    {
        if (null === $this->userGroup) {
            Log::warning('No user group, so cannot continue.');

            return;
        }
        $count = $this->userGroup->periodStatistics()
            ->where(function (Builder $q) use ($dates): void {
                foreach ($dates as $date) {
                    $q->where(function (Builder $q1) use ($date): void {
                        $q1->where('start', '<=', $date)->where('end', '>=', $date);
                    });
                }
            })
            ->where('type', 'LIKE', sprintf('%s%%', $prefix))
            ->delete()
        ;
        Log::debug(sprintf('Deleted %d entries for prefix "%s"', $count, $prefix));
    }

    /**
     * Delete statistics associated with selected model IDs whose periods cover a supplied date.
     *
     * @param string $class Fully qualified model class stored as the polymorphic type.
     * @param Collection $objects Collection of models whose primary keys are eligible for deletion.
     * @param Collection $dates Collection of dates to test against stored period boundaries.
     *
     * @return void No value; matching statistics are removed.
     */
    #[Override]
    public function deleteStatisticsForType(string $class, Collection $objects, Collection $dates): void
    {
        if (0 === count($objects)) {
            Log::debug(sprintf('Nothing to delete in deleteStatisticsForType("%s")', $class));

            return;
        }
        $count = PeriodStatistic::query()
            ->where('primary_statable_type', $class)
            ->whereIn('primary_statable_id', $objects->pluck('id')->toArray())
            ->where(function (Builder $q) use ($dates): void {
                foreach ($dates as $date) {
                    $q->where(function (Builder $q1) use ($date): void {
                        $q1->where('start', '<=', $date)->where('end', '>=', $date);
                    });
                }
            })
            ->delete()
        ;
        Log::debug(sprintf('Delete %d statistics for %dx %s', $count, $objects->count(), $class));
    }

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
    #[Override]
    public function findPeriodStatistic(Model $model, Carbon $start, Carbon $end, string $type): Collection
    {
        return $model->primaryPeriodStatistics()->where('start', $start)->where('end', $end)->where('type', $type)->get();
    }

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
    #[Override]
    public function findPeriodStatistics(Model $model, Carbon $start, Carbon $end, array $types): Collection
    {
        return $model->primaryPeriodStatistics()->where('start', $start)->where('end', $end)->whereIn('type', $types)->get();
    }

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
    #[Override]
    public function savePrefixedStatistic(
        string $prefix,
        int $currencyId,
        Carbon $start,
        Carbon $end,
        string $type,
        int $count,
        string $amount
    ): PeriodStatistic {
        Log::debug(sprintf('Store as type "%s"', sprintf('%s_%s', $prefix, $type)));
        $stat                          = new PeriodStatistic();
        $stat->transaction_currency_id = $currencyId;
        $stat->user_group_id           = $this->getUserGroup()->id;
        $stat->start                   = $start;
        $stat->start_tz                = $start->format('e');
        $stat->end                     = $end;
        $stat->end_tz                  = $end->format('e');
        $stat->amount                  = $amount;
        $stat->count                   = $count;
        $stat->type                    = sprintf('%s_%s', $prefix, $type);
        $stat->save();

        Log::debug(sprintf(
            'Saved #%d [currency #%d, type "%s", %s to %s, %d, %s] as new statistic.',
            $stat->id,
            $stat->transaction_currency_id,
            $stat->type,
            $stat->start->toW3cString(),
            $stat->end->toW3cString(),
            $count,
            $amount
        ));

        return $stat;
    }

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
    #[Override]
    public function saveStatistic(Model $model, int $currencyId, Carbon $start, Carbon $end, string $type, int $count, string $amount): PeriodStatistic
    {
        $stat                          = new PeriodStatistic();
        $stat->primaryStatable()->associate($model);
        $stat->transaction_currency_id = $currencyId;
        $stat->user_group_id           = $this->getUserGroup()->id;
        $stat->start                   = $start;
        $stat->start_tz                = $start->format('e');
        $stat->end                     = $end;
        $stat->end_tz                  = $end->format('e');
        $stat->amount                  = $amount;
        $stat->count                   = $count;
        $stat->type                    = $type;
        $stat->save();

        Log::debug(sprintf(
            'Saved #%d [currency #%d, Model %s #%d, %s to %s, %d, %s] as new statistic.',
            $stat->id,
            $model::class,
            $model->id,
            $stat->transaction_currency_id,
            $stat->start->toW3cString(),
            $stat->end->toW3cString(),
            $count,
            $amount
        ));

        return $stat;
    }
}
