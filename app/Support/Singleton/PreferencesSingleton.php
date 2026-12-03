<?php

/*
 * PreferencesSingleton.php
 * Copyright (c) 2025 james@firefly-iii.org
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

namespace FireflyIII\Support\Singleton;

final class PreferencesSingleton
{
    private static ?PreferencesSingleton $instance = null;

    private array $preferences                     = [];

    private function __construct()
    {
        // Private constructor to prevent direct instantiation.
    }

    /**
     * Get instance.
     *
     * @return self This instance, for method chaining.
     */
    public static function getInstance(): self
    {
        if (!self::$instance instanceof self) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Get preference.
     *
     * @param string $key Key.
     *
     * @return mixed The preference.
     */
    public function getPreference(string $key): mixed
    {
        return $this->preferences[$key] ?? null;
    }

    /**
     * Reset preferences.
     *
     * @return void Nothing is returned.
     */
    public function resetPreferences(): void
    {
        $this->preferences = [];
    }

    /**
     * Set preference.
     *
     * @param string $key Key.
     * @param mixed $value Value.
     *
     * @return void Nothing is returned.
     */
    public function setPreference(string $key, mixed $value): void
    {
        $this->preferences[$key] = $value;
    }
}
