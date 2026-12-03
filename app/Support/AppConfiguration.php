<?php

/**
 * AppConfiguration.php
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

use Exception;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\Configuration;
use FireflyIII\Support\System\SafeDecrypter;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\EncryptException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Class AppConfiguration.
 */
final class AppConfiguration
{
    /**
     * Deletes a site-wide configuration value and forgets its cached value.
     *
     * @param string $name The configuration name, such as "single_user_mode".
     *
     * @return void Nothing is returned.
     */
    public function delete(string $name): void
    {
        $fullName = 'ff3-config-'.$name;
        if (Cache::has($fullName)) {
            Cache::forget($fullName);
        }
        Configuration::query()->where('name', $name)->forceDelete();
    }

    /**
     * @param null|bool|int|string $default
     *
     * @throws FireflyException
     *
     * @param string $name The configuration name, such as "single_user_mode".
     *
     * @return Configuration|null The configuration, stored with the default when it did not exist; null when it does not exist and the default is null. A FireflyException is thrown when the database cannot be read.
     */
    public function get(string $name, mixed $default = null): ?Configuration
    {
        $fullName = 'ff3-config-'.$name;
        if (Cache::has($fullName)) {
            return Cache::get($fullName);
        }

        try {
            /** @var null|Configuration $config */
            $config = Configuration::query()->where('name', $name)->first(['id', 'name', 'data']);
        } catch (Exception|FireflyException|QueryException $e) {
            throw new FireflyException(sprintf('Could not poll the database: %s', $e->getMessage()), 0, $e);
        }

        if (null !== $config) {
            Cache::forever($fullName, $config);

            return $config;
        }
        // no preference found and default is null:
        if (null === $default) {
            return null;
        }

        return $this->set($name, $default);
    }

    /**
     * Finds the site-wide configuration values whose name starts with the given text.
     *
     * @param string $name The start of the configuration name.
     *
     * @return Collection<int, Configuration> The matching configuration values.
     */
    public function getByPrefix(string $name): Collection
    {
        try {
            /** @var Collection $collection */
            $collection = Configuration::query()->whereLike('name', sprintf('%s%%', $name))->get(['id', 'name', 'data']);
        } catch (Exception|FireflyException|QueryException $e) {
            throw new FireflyException(sprintf('Could not poll the database: %s', $e->getMessage()), 0, $e);
        }

        return $collection;
    }

    /**
     * Returns a site-wide configuration value with its value decrypted.
     *
     * @param string $name The configuration name, such as "single_user_mode".
     * @param mixed $default The value to store and return when the configuration does not exist yet.
     *
     * @return Configuration|null The configuration with its decrypted value (left as is when it cannot be decrypted), or null when it does not exist and the default is null.
     */
    public function getEncrypted(string $name, mixed $default = null): ?Configuration
    {
        $result = $this->get($name, $default);
        if (!$result instanceof Configuration) {
            return null;
        }
        if ('' === $result->data) {
            Log::warning(sprintf('Empty encrypted configuration value found: "%s"', $name));

            return $result;
        }

        try {
            $result->data = SafeDecrypter::decryptString($result->data);
        } catch (DecryptException $e) {
            Log::error(sprintf('Could not decrypt configuration value "%s": %s', $name, $e->getMessage()));

            return $result;
        }

        return $result;
    }

    /**
     * Returns a site-wide configuration value read from the database instead of the cache.
     *
     * @param string $name The configuration name, such as "single_user_mode".
     * @param mixed $default The value to store and return when the configuration does not exist yet.
     *
     * @return Configuration|null The configuration, stored with the default when it did not exist; null when it does not exist and the default is null.
     */
    public function getFresh(string $name, mixed $default = null): ?Configuration
    {
        $config = Configuration::query()->where('name', $name)->first(['id', 'name', 'data']);
        if (null !== $config) {
            return $config;
        }
        // no preference found and default is null:
        if (null === $default) {
            return null;
        }

        return $this->set($name, $default);
    }

    /**
     * Tells whether a site-wide configuration value exists.
     *
     * @param string $name The configuration name, such as "single_user_mode".
     *
     * @return bool True when exactly one configuration value has that name; false otherwise.
     */
    public function hasSetting(string $name): bool
    {
        return 1 === Configuration::query()->where('name', $name)->count();
    }

    /**
     * @param mixed $value
     *
     * @param string $name The configuration name, such as "single_user_mode".
     *
     * @return Configuration The stored configuration.
     */
    public function put(string $name, $value): Configuration
    {
        return $this->set($name, $value);
    }

    /**
     * @throws FireflyException
     *
     * @param string $name The configuration name, such as "single_user_mode".
     * @param mixed $value The value to store.
     *
     * @return Configuration The stored configuration; an unsaved configuration holding the value when the database cannot be read.
     */
    public function set(string $name, mixed $value): Configuration
    {
        try {
            $config = Configuration::whereName($name)->whereNull('deleted_at')->first();
        } catch (QueryException $e) {
            Log::error($e->getMessage());
            $item       = new Configuration();
            $item->name = $name;
            $item->data = $value;

            return $item;
        }

        if (null === $config) {
            $item       = new Configuration();
            $item->name = $name;
            $item->data = $value;
            $item->save();
            Cache::forget('ff3-config-'.$name);

            return $item;
        }
        $config->data = $value;
        $config->save();
        Cache::forget('ff3-config-'.$name);

        return $config;
    }

    /**
     * Encrypts and stores a site-wide configuration value.
     *
     * @param string $name The configuration name, such as "single_user_mode".
     * @param mixed $value The value to encrypt and store.
     *
     * @return Configuration The stored configuration with the encrypted value; a FireflyException is thrown when encryption fails.
     */
    public function setEncrypted(string $name, mixed $value): Configuration
    {
        try {
            $encrypted = encrypt($value);
        } catch (EncryptException $e) {
            Log::error(sprintf('Could not encrypt configuration value "%s": %s', $name, $e->getMessage()));

            throw new FireflyException(sprintf('Could not encrypt configuration value "%s". Cowardly refuse to continue.', $name));
        }

        return $this->set($name, $encrypted);
    }
}
