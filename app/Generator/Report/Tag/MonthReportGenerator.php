<?php

/**
 * MonthReportGenerator.php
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

namespace FireflyIII\Generator\Report\Tag;

use Carbon\Carbon;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Generator\Report\ReportGeneratorInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Override;
use Throwable;

/**
 * Class MonthReportGenerator.
 */
class MonthReportGenerator implements ReportGeneratorInterface
{
    private Collection $accounts;
    private Carbon $end;
    private Carbon $start;
    private Collection $tags;

    /**
     * MonthReportGenerator constructor.
     */
    public function __construct()
    {
        $this->tags     = new Collection();
        $this->accounts = new Collection();
    }

    /**
     * Render monthly tag activity for the selected accounts and tags.
     *
     * Generate the report.
     *
     * @throws FireflyException
     *
     * @return string Rendered HTML for the tag report, or a diagnostic string if the view cannot be rendered.
     */
    #[Override]
    public function generate(): string
    {
        $accountIds = implode(',', $this->accounts->pluck('id')->toArray());
        $tagIds     = implode(',', $this->tags->pluck('id')->toArray());
        $reportType = 'tag';

        // render!
        try {
            $result = view('reports.tag.month', [
                'accountIds' => $accountIds,
                'reportType' => $reportType,
                'tagIds'     => $tagIds,
                'start'      => $this->start,
                'end'        => $this->end,
                'tags'       => $this->tags,
                'accounts'   => $this->accounts,
            ])->render();
        } catch (Throwable $e) {
            Log::error(sprintf('Cannot render reports.tag.month: %s', $e->getMessage()));
            Log::error($e->getTraceAsString());
            $result = sprintf('Could not render report view: %s', $e->getMessage());

            throw new FireflyException($result, 0, $e);
        }

        return $result;
    }

    /**
     * Select the accounts whose activity is included.
     *
     * Set the accounts.
     *
     * @param Collection $accounts Account models included in the report.
     *
     * @return ReportGeneratorInterface Same generator with this selection set for the tag report.
     */
    #[Override]
    public function setAccounts(Collection $accounts): ReportGeneratorInterface
    {
        $this->accounts = $accounts;

        return $this;
    }

    /**
     * Accept the shared report option without applying it to the tag report.
     *
     * Unused budget setter.
     *
     * @param Collection $budgets Budget models whose spending is included for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the tag report does not use this selection.
     */
    #[Override]
    public function setBudgets(Collection $budgets): ReportGeneratorInterface
    {
        return $this;
    }

    /**
     * Accept the shared report option without applying it to the tag report.
     *
     * Unused category setter.
     *
     * @param Collection $categories Category models whose income or spending is included for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the tag report does not use this selection.
     */
    #[Override]
    public function setCategories(Collection $categories): ReportGeneratorInterface
    {
        return $this;
    }

    /**
     * Set the final date covered by the report.
     *
     * Set the end date of the report.
     *
     * @param Carbon $date Carbon date marking the end of the report period.
     *
     * @return ReportGeneratorInterface Same generator with this selection set for the tag report.
     */
    #[Override]
    public function setEndDate(Carbon $date): ReportGeneratorInterface
    {
        $this->end = $date;

        return $this;
    }

    /**
     * Accept the shared report option without applying it to the tag report.
     *
     * Set the expenses in this report.
     *
     * @param Collection $expense Counterpart account models, such as expense or revenue accounts for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the tag report does not use this selection.
     */
    #[Override]
    public function setExpense(Collection $expense): ReportGeneratorInterface
    {
        return $this;
    }

    /**
     * Set the first date covered by the report.
     *
     * Set the start date.
     *
     * @param Carbon $date Carbon date marking the start of the report period.
     *
     * @return ReportGeneratorInterface Same generator with this selection set for the tag report.
     */
    #[Override]
    public function setStartDate(Carbon $date): ReportGeneratorInterface
    {
        $this->start = $date;

        return $this;
    }

    /**
     * Select the tags used to filter report activity.
     *
     * Set the tags used in this report.
     *
     * @param Collection $tags Tag models whose transactions are included.
     *
     * @return ReportGeneratorInterface Same generator with this selection set for the tag report.
     */
    #[Override]
    public function setTags(Collection $tags): ReportGeneratorInterface
    {
        $this->tags = $tags;

        return $this;
    }
}
