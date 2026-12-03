<?php

/*
 * SetLatestVersion.php
 * Copyright (c) 2023 james@firefly-iii.org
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

namespace FireflyIII\Console\Commands\System;

use FireflyIII\Console\Commands\ShowsFriendlyMessages;
use FireflyIII\Support\Facades\AppConfiguration;
use Illuminate\Console\Command;
use Override;

final class SetsLatestVersion extends Command
{
    use ShowsFriendlyMessages;

    #[Override]
    protected $description = 'Set latest version in DB.';

    #[Override]
    protected $signature   = 'firefly-iii:set-latest-version {--james-is-cool}';

    /**
     * Record the current application version in the database when the command's opt-in flag is present.
     *
     * Execute the console command.
     *
     * @return int Exit status 0 after updating the version or skipping when the opt-in is absent.
     */
    public function handle(): int
    {
        if (!$this->option('james-is-cool')) {
            $this->friendlyError('Am too!');

            return 0;
        }
        AppConfiguration::set('ff3_build_time', (int) config('firefly.build_time'));
        $this->friendlyInfo('Updated version.');

        return 0;
    }
}
