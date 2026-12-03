<?php

/**
 * YearReportGenerator.php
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
final class YearReportGenerator implements ReportGeneratorInterface
{
    /** @var Collection The accounts involved. */
    private ?Collection $accounts = null;

    /** @var Carbon The end date. */
    private ?Carbon $end          = null;

    /** @var Carbon The start date. */
    private ?Carbon $start        = null;

    /**
     * Render a yearly financial overview for the selected accounts.
     *
     * Generates the report.
     *
     * @throws FireflyException
     *
     * @return string Rendered HTML for the yearly overview, or a diagnostic string if the view cannot be rendered.
     */
    #[Override]
    public function generate(): string
    {
        // and some id's, joined:
        $accountIds = implode(',', $this->accounts->pluck('id')->toArray());
        $reportType = 'default';

        try {
            $result = view('reports.default.year', [
                'accountIds' => $accountIds,
                'reportType' => $reportType,
                'start'      => $this->start,
                'end'        => $this->end,
            ])->render();
        } catch (Throwable $e) {
            Log::error(sprintf('Cannot render reports.account.report: %s', $e->getMessage()));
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
     * @return ReportGeneratorInterface Same generator with this selection set for the yearly overview.
     */
    #[Override]
    public function setAccounts(Collection $accounts): ReportGeneratorInterface
    {
        $this->accounts = $accounts;

        return $this;
    }

    /**
     * Accept the shared report option without applying it to the yearly overview.
     *
     * Unused budget setter.
     *
     * @param Collection $budgets Budget models whose spending is included for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the yearly overview does not use this selection.
     */
    #[Override]
    public function setBudgets(Collection $budgets): ReportGeneratorInterface
    {
        return $this;
    }

    /**
     * Accept the shared report option without applying it to the yearly overview.
     *
     * Unused categories setter.
     *
     * @param Collection $categories Category models whose income or spending is included for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the yearly overview does not use this selection.
     */
    #[Override]
    public function setCategories(Collection $categories): ReportGeneratorInterface
    {
        return $this;
    }

    /**
     * Set the final date covered by the report.
     *
     * Set the end date.
     *
     * @param Carbon $date Carbon date marking the end of the report period.
     *
     * @return ReportGeneratorInterface Same generator with this selection set for the yearly overview.
     */
    #[Override]
    public function setEndDate(Carbon $date): ReportGeneratorInterface
    {
        $this->end = $date;

        return $this;
    }

    /**
     * Accept the shared report option without applying it to the yearly overview.
     *
     * Set the expenses used.
     *
     * @param Collection $expense Counterpart account models, such as expense or revenue accounts for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the yearly overview does not use this selection.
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
     * @return ReportGeneratorInterface Same generator with this selection set for the yearly overview.
     */
    #[Override]
    public function setStartDate(Carbon $date): ReportGeneratorInterface
    {
        $this->start = $date;

        return $this;
    }

    /**
     * Accept the shared report option without applying it to the yearly overview.
     *
     * Unused tags setter.
     *
     * @param Collection $tags Tag models whose transactions are included for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the yearly overview does not use this selection.
     */
    #[Override]
    public function setTags(Collection $tags): ReportGeneratorInterface
    {
        return $this;
    }
}
