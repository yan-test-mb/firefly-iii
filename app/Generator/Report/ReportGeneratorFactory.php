<?php

/**
 * ReportGeneratorFactory.php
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
use FireflyIII\Exceptions\FireflyException;

/**
 * Class ReportGeneratorFactory.
 */
final class ReportGeneratorFactory
{
    /**
     * Select a report generator by type and the span between its date bounds.
     *
     * Static report generator class.
     *
     * @throws FireflyException
     *
     * @param string $type Report family name, such as Standard, Budget, or Audit.
     * @param Carbon $start Beginning of the requested report period.
     * @param Carbon $end End of the requested report period.
     *
     * @return ReportGeneratorInterface Generator for the selected family and period with both dates set; an unsupported combination raises an exception.
     */
    public static function reportGenerator(string $type, Carbon $start, Carbon $end): ReportGeneratorInterface
    {
        $period = 'Month';
        // more than two months date difference means year report.
        if ($start->diffInMonths($end, true) > 1) {
            $period = 'Year';
        }

        // more than one year date difference means multi-year report.
        if ($start->diffInMonths($end, true) > 12) {
            $period = 'MultiYear';
        }

        $class  = sprintf('FireflyIII\Generator\Report\%s\%sReportGenerator', $type, $period);
        if (class_exists($class)) {
            /** @var ReportGeneratorInterface $obj */
            $obj = app($class);
            $obj->setStartDate($start);
            $obj->setEndDate($end);

            return $obj;
        }

        throw new FireflyException(sprintf('Cannot generate report. There is no "%s"-report for period "%s".', $type, $period));
    }
}
