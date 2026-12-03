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
     * Get error.
     *
     * @return string The error.
     */
    public function getError(): string
    {
        return $this->error;
    }

    /**
     * Get new version.
     *
     * @return string The new version.
     */
    public function getNewVersion(): string
    {
        return $this->newVersion;
    }

    /**
     * Get published at.
     *
     * @return Carbon The published at.
     */
    public function getPublishedAt(): Carbon
    {
        return $this->publishedAt;
    }

    /**
     * Is new version available.
     *
     * @return bool True if "is new version available" applies, false otherwise.
     */
    public function isNewVersionAvailable(): bool
    {
        return $this->newVersionAvailable;
    }

    /**
     * Set error.
     *
     * @param string $error Error.
     *
     * @return void Nothing is returned.
     */
    public function setError(string $error): void
    {
        $this->error = $error;
    }

    /**
     * Set new version.
     *
     * @param string $newVersion New version.
     *
     * @return void Nothing is returned.
     */
    public function setNewVersion(string $newVersion): void
    {
        $this->newVersion = $newVersion;
    }

    /**
     * Set new version available.
     *
     * @param bool $newVersionAvailable New version available.
     *
     * @return void Nothing is returned.
     */
    public function setNewVersionAvailable(bool $newVersionAvailable): void
    {
        $this->newVersionAvailable = $newVersionAvailable;
    }

    /**
     * Set published at.
     *
     * @param Carbon $publishedAt Published at.
     *
     * @return void Nothing is returned.
     */
    public function setPublishedAt(Carbon $publishedAt): void
    {
        $this->publishedAt = $publishedAt;
    }
}
