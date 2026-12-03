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

namespace FireflyIII\Generator\Report\Standard;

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
final class MonthReportGenerator implements ReportGeneratorInterface
{
    /** @var Collection The accounts involved in the report. */
    private ?Collection $accounts = null;

    /** @var Carbon The end date. */
    private ?Carbon $end          = null;

    /** @var Carbon The start date. */
    private ?Carbon $start        = null;

    /**
     * Render a monthly overview for the selected accounts.
     *
     * Generates the report.
     *
     * @throws FireflyException
     *
     * @return string Rendered HTML for the monthly overview, or a diagnostic string if the view cannot be rendered.
     */
    #[Override]
    public function generate(): string
    {
        $accountIds = implode(',', $this->accounts->pluck('id')->toArray());
        $reportType = 'default';

        try {
            return view('reports.default.month', ['accountIds' => $accountIds, 'reportType' => $reportType])
                ->with('start', $this->start)
                ->with('end', $this->end)
                ->render()
            ;
        } catch (Throwable $e) {
            Log::error(sprintf('Cannot render reports.default.month: %s', $e->getMessage()));
            Log::error($e->getTraceAsString());
            $result = sprintf('Could not render report view: %s', $e->getMessage());

            throw new FireflyException($result, 0, $e);
        }
    }

    /**
     * Select the accounts whose activity is included.
     *
     * Sets the accounts involved in the report.
     *
     * @param Collection $accounts Account models included in the report.
     *
     * @return ReportGeneratorInterface Same generator with this selection set for the monthly overview.
     */
    #[Override]
    public function setAccounts(Collection $accounts): ReportGeneratorInterface
    {
        $this->accounts = $accounts;

        return $this;
    }

    /**
     * Accept the shared report option without applying it to the monthly overview.
     *
     * Unused budget setter.
     *
     * @param Collection $budgets Budget models whose spending is included for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the monthly overview does not use this selection.
     */
    #[Override]
    public function setBudgets(Collection $budgets): ReportGeneratorInterface
    {
        return $this;
    }

    /**
     * Accept the shared report option without applying it to the monthly overview.
     *
     * Unused category setter.
     *
     * @param Collection $categories Category models whose income or spending is included for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the monthly overview does not use this selection.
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
     * @return ReportGeneratorInterface Same generator with this selection set for the monthly overview.
     */
    #[Override]
    public function setEndDate(Carbon $date): ReportGeneratorInterface
    {
        $this->end = $date;

        return $this;
    }

    /**
     * Accept the shared report option without applying it to the monthly overview.
     *
     * Set the expenses used in this report.
     *
     * @param Collection $expense Counterpart account models, such as expense or revenue accounts for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the monthly overview does not use this selection.
     */
    #[Override]
    public function setExpense(Collection $expense): ReportGeneratorInterface
    {
        return $this;
    }

    /**
     * Set the first date covered by the report.
     *
     * Set the start date of this report.
     *
     * @param Carbon $date Carbon date marking the start of the report period.
     *
     * @return ReportGeneratorInterface Same generator with this selection set for the monthly overview.
     */
    #[Override]
    public function setStartDate(Carbon $date): ReportGeneratorInterface
    {
        $this->start = $date;

        return $this;
    }

    /**
     * Accept the shared report option without applying it to the monthly overview.
     *
     * Set the tags used in this report.
     *
     * @param Collection $tags Tag models whose transactions are included for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the monthly overview does not use this selection.
     */
    #[Override]
    public function setTags(Collection $tags): ReportGeneratorInterface
    {
        return $this;
    }
}
