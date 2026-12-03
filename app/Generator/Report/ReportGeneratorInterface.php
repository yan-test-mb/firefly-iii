<?php

/**
 * ReportGeneratorInterface.php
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

namespace FireflyIII\Generator\Report;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Interface ReportGeneratorInterface.
 */
interface ReportGeneratorInterface
{
    /**
     * Render the selected financial report for its configured period and selections.
     *
     * Generate the report.
     *
     * @return string Rendered HTML for the configured financial report, or a diagnostic string if the view cannot be rendered.
     */
    public function generate(): string;

    /**
     * Select the accounts whose activity is included.
     *
     * Set the involved accounts.
     *
     * @param Collection $accounts Account models included in the report.
     *
     * @return self Same generator with this selection set for the configured financial report.
     */
    public function setAccounts(Collection $accounts): self;

    /**
     * Select the budgets whose spending is reported.
     *
     * Set the involved budgets.
     *
     * @param Collection $budgets Budget models whose spending is included.
     *
     * @return self Same generator with this selection set for the configured financial report.
     */
    public function setBudgets(Collection $budgets): self;

    /**
     * Select the categories whose activity is reported.
     *
     * Set the involved categories.
     *
     * @param Collection $categories Category models whose income or spending is included.
     *
     * @return self Same generator with this selection set for the configured financial report.
     */
    public function setCategories(Collection $categories): self;

    /**
     * Set the final date covered by the report.
     *
     * Set the end date.
     *
     * @param Carbon $date Carbon date marking the end of the report period.
     *
     * @return self Same generator with this selection set for the configured financial report.
     */
    public function setEndDate(Carbon $date): self;

    /**
     * Select the counterpart accounts to compare against the primary accounts.
     *
     * Set the expense accounts.
     *
     * @param Collection $expense Counterpart account models, such as expense or revenue accounts.
     *
     * @return self Same generator with this selection set for the configured financial report.
     */
    public function setExpense(Collection $expense): self;

    /**
     * Set the first date covered by the report.
     *
     * Set the start date.
     *
     * @param Carbon $date Carbon date marking the start of the report period.
     *
     * @return self Same generator with this selection set for the configured financial report.
     */
    public function setStartDate(Carbon $date): self;

    /**
     * Select the tags used to filter report activity.
     *
     * Set the tags.
     *
     * @param Collection $tags Tag models whose transactions are included.
     *
     * @return self Same generator with this selection set for the configured financial report.
     */
    public function setTags(Collection $tags): self;
}
