<?php

/**
 * AbstractCronjob.php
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

namespace FireflyIII\Support\Cronjobs;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Class AbstractCronjob
 */
abstract class AbstractCronjob
{
    public bool        $jobErrored      = false;
    public bool        $jobFired        = false;
    public bool        $jobSucceeded    = false;
    public ?string $message             = null;
    public int         $timeBetweenRuns = 43_200;
    protected Carbon $date;
    protected bool $force               = false;
    protected Collection $users;

    /**
     * AbstractCronjob constructor.
     */
    public function __construct()
    {
        $this->users = new Collection();
        $this->date  = today(config('app.timezone'));
    }

    /**
     * Runs the job and records whether it fired, succeeded or failed, with a message.
     *
     * @return void Nothing is returned.
     */
    abstract public function fire(): void;

    /**
     * Sets the date the job runs for.
     *
     * @param Carbon $date The date to use; it is copied.
     *
     * @return void Nothing is returned.
     */
    final public function setDate(Carbon $date): void
    {
        $newDate    = clone $date;
        $this->date = $newDate;
    }

    /**
     * Sets whether the job runs even when it ran less than 12 hours ago.
     *
     * @param bool $force True to run the job anyway.
     *
     * @return void Nothing is returned.
     */
    final public function setForce(bool $force): void
    {
        $this->force = $force;
    }

    /**
     * Sets the users the job runs for.
     *
     * @param Collection<int, User> $users The users whose data is processed.
     *
     * @return void Nothing is returned.
     */
    final public function setUsers(Collection $users): void
    {
        $this->users = $users;
    }
}
