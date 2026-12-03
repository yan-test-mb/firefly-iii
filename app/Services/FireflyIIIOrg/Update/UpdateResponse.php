<?php

/*
 * UpdateResponse.php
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

namespace FireflyIII\Services\FireflyIIIOrg\Update;

use Carbon\Carbon;

final class UpdateResponse
{
    private bool   $newVersionAvailable = false;
    private string $error               = '';
    private string $newVersion          = '1.0.0';
    private Carbon $publishedAt;

    /**
     * Read the update-check error from the response.
     *
     * @return string Stored error message, or an empty string if none has been set.
     */
    public function getError(): string
    {
        return $this->error;
    }

    /**
     * Read the eligible release version from the response.
     *
     * @return string Version label of the newest eligible release, or the initial version label 1.0.0 if unset.
     */
    public function getNewVersion(): string
    {
        return $this->newVersion;
    }

    /**
     * Read the eligible release timestamp from the response.
     *
     * @return Carbon Publication timestamp of the selected release.
     */
    public function getPublishedAt(): Carbon
    {
        return $this->publishedAt;
    }

    /**
     * Read the update availability from the response.
     *
     * @return bool True when the response marks the eligible release as newer than the installed build; false otherwise.
     */
    public function isNewVersionAvailable(): bool
    {
        return $this->newVersionAvailable;
    }

    /**
     * Record the update-check error on the response.
     *
     * @param string $error Error message from the update check.
     *
     * @return void No value; the response stores the supplied update-check error.
     */
    public function setError(string $error): void
    {
        $this->error = $error;
    }

    /**
     * Record the eligible release version on the response.
     *
     * @param string $newVersion Version label from the eligible release.
     *
     * @return void No value; the response stores the supplied eligible release version.
     */
    public function setNewVersion(string $newVersion): void
    {
        $this->newVersion = $newVersion;
    }

    /**
     * Record the update availability on the response.
     *
     * @param bool $newVersionAvailable Whether an eligible release is newer than the installed build.
     *
     * @return void No value; the response stores the supplied update availability.
     */
    public function setNewVersionAvailable(bool $newVersionAvailable): void
    {
        $this->newVersionAvailable = $newVersionAvailable;
    }

    /**
     * Record the eligible release timestamp on the response.
     *
     * @param Carbon $publishedAt Time at which the eligible release was published.
     *
     * @return void No value; the response stores the supplied eligible release timestamp.
     */
    public function setPublishedAt(Carbon $publishedAt): void
    {
        $this->publishedAt = $publishedAt;
    }
}
