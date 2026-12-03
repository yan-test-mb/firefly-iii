<?php

/*
 * IntervalTestCase.php
 * Copyright (c) 2023 Antonio Spinelli <https://github.com/tonicospinelli>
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

namespace Tests\unit\Support\Calendar\Periodicity;

use FireflyIII\Support\Calendar\Periodicity\Interval;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\integration\TestCase;

abstract class IntervalTestCase extends TestCase
{
    /**
     * Returns the periodicity under test.
     *
     * @return Interval A new instance of the periodicity.
     */
    abstract public static function factory(): Interval;

    /**
     * Provides start dates with the date one period later.
     *
     * @return IntervalProvider[] The start dates with their expected next dates.
     */
    abstract public static function provideIntervals(): array;

    /**
     * Checks that nextDate() returns the expected date for a start date.
     *
     * @param IntervalProvider $provider The test case with the start date and expected date.
     *
     * @return void Nothing is returned.
     */
    #[DataProvider('provider')]
    public function testGivenAnEpochWhenCallTheNextDateThenReturnsTheExpectedDateSuccessful(IntervalProvider $provider): void
    {
        $period = static::factory()->nextDate($provider->epoch);
        $this->assertSame($provider->expected->toDateString(), $period->toDateString());
    }

    /**
     * Turns the intervals of the periodicity into data-provider cases keyed by their label.
     *
     * @return iterable<string, array{IntervalProvider >} One case per interval, keyed by its label.
     */
    public static function provider(): iterable
    {
        $intervals = static::provideIntervals();

        /** @var IntervalProvider $interval */
        foreach ($intervals as $interval) {
            yield "{$interval->label}" => [$interval];
        }
    }
}
