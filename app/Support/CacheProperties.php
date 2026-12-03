<?php

/**
 * CacheProperties.php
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

namespace FireflyIII\Support;

use Carbon\Carbon;
use FireflyIII\Support\Facades\Preferences;
use FireflyIII\Support\Facades\Steam;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use JsonException;

use function Safe\json_encode;

/**
 * Class CacheProperties.
 */
final class CacheProperties
{
    private string $hash = '';
    private Collection $properties;

    /**
     * Creates the cache key builder, starting with the logged-in user's ID, last activity and anonymous setting.
     *
     */
    public function __construct()
    {
        $this->properties = new Collection();
        if (auth()->check()) {
            $this->addProperty(auth()->user()->id);
            $this->addProperty(Preferences::lastActivity());
            $this->addProperty(Steam::anonymous());
        }
    }

    /**
     * @param mixed $property
     *
     *
     * @return void Nothing is returned.
     */
    public function addProperty($property): void
    {
        $this->properties->push($property);
    }

    /**
     * @return mixed
     */
    public function get()
    {
        return Cache::get($this->hash);
    }

    /**
     * Returns the cache key built from the added properties.
     *
     * @return string The SHA-256 hash used as cache key; empty until has() or store() calculated it.
     */
    public function getHash(): string
    {
        return $this->hash;
    }

    /**
     * Tells whether a value is cached for the added properties.
     *
     * @return bool True when the cache holds a value for them; always false in the testing environment.
     */
    public function has(): bool
    {
        if ('testing' === config('app.env')) {
            return false;
        }
        $this->hash();

        return Cache::has($this->hash);
    }

    /**
     * @param mixed $data
     *
     *
     * @return void Nothing is returned.
     */
    public function store($data): void
    {
        Cache::forever($this->hash, $data);
    }

    private function hash(): void
    {
        $content    = '';
        foreach ($this->properties as $property) {
            try {
                $content = sprintf('%s%s', $content, json_encode($property, JSON_THROW_ON_ERROR));
            } catch (JsonException) {
                // @ignoreException
                $content = sprintf('%s%s', $content, hash('sha256', (string) Carbon::now()->getTimestamp()));
            }
        }
        $this->hash = substr(hash('sha256', $content), 0, 16);
    }
}
