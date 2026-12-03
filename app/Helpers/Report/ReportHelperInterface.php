<?php

/**
 * ReportHelperInterface.php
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

namespace FireflyIII\Helpers\Report;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Interface ReportHelperInterface.
 */
interface ReportHelperInterface
{
    /**
     * This method generates a full report for the given period on all
     * the users bills and their payments.
     *
     * Excludes bills which have not had a payment on the mentioned accounts.
     *
     * @param Collection $accounts Accounts whose linked bills and payments are reported.
     * @param Carbon $start Start date of the reporting period.
     * @param Carbon $end End date of the reporting period.
     *
     * @return array Report keyed by 'bills' mapping each bill ID to bill metadata, expected pay dates, and extracted payment journals.
     */
    public function getBillReport(Collection $accounts, Carbon $start, Carbon $end): array;

    /**
     * Generate a list of months.
     *
     * @param Carbon $date Earliest date to include; months are listed from its start of month through today.
     *
     * @return array Fiscal years keyed by ending year, each with fiscal/calendar date bounds and monthly start/end entries.
     */
    public function listOfMonths(Carbon $date): array;
}
