<?php

/**
 * Preferences.php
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

use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\Preference;
use FireflyIII\Support\Singleton\PreferencesSingleton;
use FireflyIII\Support\System\SafeDecrypter;
use FireflyIII\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\EncryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

/**
 * Class Preferences.
 */
final class Preferences
{
    /**
     * Returns all preferences of the logged-in user.
     *
     * @return Collection<int, Preference> The user's preferences, or an empty collection when nobody is logged in.
     */
    public function all(): Collection
    {
        $user = auth()->user();
        if (null === $user) {
            return new Collection();
        }

        return Preference::query()
            ->where('user_id', $user->id)
            ->where('name', '!=', 'currencyPreference')
            ->where(static function (Builder $q) use ($user): void {
                $q->whereNull('user_group_id');
                $q->orWhere('user_group_id', $user->user_group_id);
            })
            ->get()
        ;
    }

    /**
     * Returns the logged-in user's preferences that may be shown in the API.
     *
     * @return Collection<int, Preference> The user's preferences without the hidden system ones, or an empty collection when nobody is logged in.
     */
    public function allApiFiltered(): Collection
    {
        $user              = auth()->user();
        if (null === $user) {
            return new Collection();
        }
        $systemPreferences = config('firefly.api_hidden_preference_keys');

        $set               = Preference::query()
            ->where('user_id', $user->id)
            ->where('name', '!=', 'currencyPreference')
            ->where(static function (Builder $q) use ($user): void {
                $q->whereNull('user_group_id');
                $q->orWhere('user_group_id', $user->user_group_id);
            })
            ->whereNotIn('name', $systemPreferences)
            ->get()
        ;

        // still needs some filtering:
        return $set->filter(static function (Preference $preference) use ($systemPreferences): bool {
            foreach ($systemPreferences as $systemPreference) {
                if (str_starts_with($preference->name, $systemPreference)) {
                    return false;
                }
            }

            return true;
        });
    }

    /**
     * Finds a user's preferences whose name starts with the given text.
     *
     * @param User $user The user whose preferences are searched.
     * @param string $search The start of the preference name.
     *
     * @return Collection<int, Preference> The matching preferences.
     */
    public function beginsWith(User $user, string $search): Collection
    {
        $value = sprintf('%s%%', $search);

        return Preference::query()->where('user_id', $user->id)->whereLike('name', $value)->get();
    }

    /**
     * Deletes a preference of the logged-in user and forgets its cached value.
     *
     * @param string $name The preference name, such as "language" or "viewRange".
     * @param bool $overrule True to allow changing a system preference, which is otherwise refused with a FireflyException.
     *
     * @return bool Always true; a FireflyException is thrown for system preferences unless overruled.
     */
    public function delete(string $name, bool $overrule = false): bool
    {
        $systemPreferences = config('firefly.system_preference_keys');
        if (
            false === $overrule
            && (in_array($name, $systemPreferences, true) || array_any($systemPreferences, fn (string $arrayValue) => str_starts_with($name, $arrayValue)))
        ) {
            throw new FireflyException(sprintf('Function delete() cannot be used to delete preference "%s"', $name));
        }
        $fullName          = sprintf('preference%s%s', auth()->user()->id, $name);
        if (Cache::has($fullName)) {
            Cache::forget($fullName);
        }
        Preference::query()->where('user_id', auth()->user()->id)->where('name', $name)->delete();

        return true;
    }

    /**
     * Deletes a preference of the given user and forgets its cached value.
     *
     * @param User $user The user whose preference is deleted.
     * @param string $name The preference name, such as "language" or "viewRange".
     * @param bool $overrule True to allow changing a system preference, which is otherwise refused with a FireflyException.
     *
     * @return bool Always true; a FireflyException is thrown for system preferences unless overruled.
     */
    public function deleteForUser(User $user, string $name, bool $overrule = false): bool
    {
        $systemPreferences = config('firefly.system_preference_keys');
        if (
            false === $overrule
            && (in_array($name, $systemPreferences, true) || array_any($systemPreferences, fn (string $arrayValue) => str_starts_with($name, $arrayValue)))
        ) {
            throw new FireflyException(sprintf('Function deleteForUser() cannot be used to delete preference "%s"', $name));
        }
        $fullName          = sprintf('preference%s%s', $user->id, $name);
        if (Cache::has($fullName)) {
            Cache::forget($fullName);
        }
        Preference::query()->where('user_id', $user->id)->where('name', $name)->delete();

        return true;
    }

    /**
     * Find by name, has no user ID in it, because the method is called from an unauthenticated route any way.
     *
     * @param string $name The preference name.
     *
     * @return Collection<int, Preference> The preferences with that name, of every user.
     */
    public function findByName(string $name): Collection
    {
        return Preference::query()->where('name', $name)->get();
    }

    /**
     * Removes a user's preference from the cache.
     *
     * @param User $user The user whose cached preference is removed.
     * @param string $name The preference name, such as "language" or "viewRange".
     *
     * @return void Nothing is returned.
     */
    public function forget(User $user, string $name): void
    {
        $key = sprintf('preference%s%s', $user->id, $name);
        Cache::forget($key);
        Cache::put($key, '', 5);
    }

    /**
     * Returns a preference of the logged-in user, storing the default when it does not exist yet.
     *
     * @param string $name The preference name, such as "language" or "viewRange".
     * @param array|bool|int|string|null $default The value to store and return when the user has no such preference yet.
     * @param bool $overrule True to allow storing a default for a system preference.
     *
     * @return Preference|null The preference; when nobody is logged in, an unsaved preference holding the default; null when it does not exist and the default is null.
     */
    public function get(string $name, array|bool|int|string|null $default = null, bool $overrule = false): ?Preference
    {
        /** @var null|User $user */
        $user = auth()->user();
        if (null === $user) {
            $preference       = new Preference();
            $preference->data = $default;
            $preference->name = $name;

            return $preference;
        }

        return $this->getForUser($user, $name, $default, $overrule);
    }

    /**
     * Returns the values of several preferences of a user at once.
     *
     * @param User $user The user whose preferences are read.
     * @param string[] $list The preference names to read.
     *
     * @return array<string, mixed> The preference values keyed by name; null for names the user has no preference for.
     */
    public function getArrayForUser(User $user, array $list): array
    {
        $result      = [];
        $preferences = Preference::query()
            ->where('user_id', $user->id)
            ->where(static function (Builder $q) use ($user): void {
                $q->whereNull('user_group_id');
                $q->orWhere('user_group_id', $user->user_group_id);
            })
            ->whereIn('name', $list)
            ->get(['id', 'name', 'data'])
        ;

        /** @var Preference $preference */
        foreach ($preferences as $preference) {
            $result[$preference->name] = $preference->data;
        }
        foreach ($list as $name) {
            if (!array_key_exists($name, $result)) {
                $result[$name] = null;
            }
        }

        return $result;
    }

    /**
     * Returns a preference of the logged-in user with its value decrypted.
     *
     * @param string $name The preference name, such as "language" or "viewRange".
     * @param mixed $default The value to store and return when the user has no such preference yet.
     *
     * @return Preference|null The preference with its decrypted value (null when it cannot be decrypted), or null when there is no preference.
     */
    public function getEncrypted(string $name, mixed $default = null): ?Preference
    {
        $result = $this->get($name, $default);
        if (!$result instanceof Preference) {
            return null;
        }
        if ('' === $result->data) {
            // Log::warning(sprintf('Empty encrypted preference found: "%s"', $name));

            return $result;
        }

        try {
            $result->data = SafeDecrypter::decryptValue($result->data);
        } catch (DecryptException $e) {
            if ('The MAC is invalid.' === $e->getMessage()) {
                Log::debug('Set data to NULL');
                $result->data = null;
            }
            // Log::error(sprintf('Could not decrypt preference "%s": %s', $name, $e->getMessage()));

            return $result;
        }

        return $result;
    }

    /**
     * Returns a preference of the given user with its value decrypted.
     *
     * @param User $user The user whose preference is read.
     * @param string $name The preference name, such as "language" or "viewRange".
     * @param array|bool|int|string|null $default The value to store and return when the user has no such preference yet.
     *
     * @return Preference|null The preference with its decrypted value (null when it cannot be decrypted), or null when there is no preference.
     */
    public function getEncryptedForUser(User $user, string $name, array|bool|int|string|null $default = null): ?Preference
    {
        $result = $this->getForUser($user, $name, $default);
        if ('' === $result->data) {
            // Log::warning(sprintf('Empty encrypted preference found: "%s"', $name));

            return $result;
        }

        try {
            $result->data = SafeDecrypter::decryptString($result->data);
        } catch (DecryptException $e) {
            if ('The MAC is invalid.' === $e->getMessage()) {
                Log::debug('Set data to NULL');
                $result->data = null;
            }
            // Log::error(sprintf('Could not decrypt preference "%s": %s', $name, $e->getMessage()));

            return $result;
        }

        return $result;
    }

    /**
     * Returns a preference of the given user, for the user's financial administration when the preference is stored per administration, and stores the default when it does not exist yet.
     *
     * @param User $user The user whose preference is read.
     * @param string $name The preference name, such as "language" or "viewRange".
     * @param array|bool|int|string|null $default The value to store and return when the user has no such preference yet.
     * @param bool $overrule True to allow storing a default for a system preference.
     *
     * @return Preference|null The preference, or null when it does not exist and the default is null.
     */
    public function getForUser(User $user, string $name, array|bool|int|string|null $default = null, bool $overrule = false): ?Preference
    {
        // Log::debug(sprintf('getForUser(#%d, "%s")', $user->id, $name));
        // don't care about user group ID, except for some specific preferences.
        $userGroupId = $this->getUserGroupId($user, $name);
        $query       = Preference::query()->where('user_id', $user->id)->where('name', $name);
        if (null !== $userGroupId) {
            Log::debug('Include user group ID in query');
            $query->where('user_group_id', $userGroupId);
        }

        $preference  = $query->first(['id', 'user_id', 'user_group_id', 'name', 'data', 'updated_at', 'created_at']);

        if (null !== $preference && null === $preference->data) {
            $preference->delete();
            $preference = null;
            Log::debug('Removed empty preference.');
        }

        if (null !== $preference) {
            // Log::debug(sprintf('Found preference #%d for user #%d: %s', $preference->id, $user->id, $name));

            return $preference;
        }
        // no preference found and default is null:
        if (null === $default) {
            Log::debug('Return NULL, create no preference.');

            // return NULL
            return null;
        }

        return $this->setForUser($user, $name, $default, $overrule);
    }

    /**
     * Returns a preference of the logged-in user, read from the database instead of the cache.
     *
     * @param string $name The preference name, such as "language" or "viewRange".
     * @param array|bool|int|string|null $default The value to store and return when the user has no such preference yet.
     *
     * @return Preference|null The preference; when nobody is logged in, an unsaved preference holding the default; null when it does not exist and the default is null.
     */
    public function getFresh(string $name, array|bool|int|string|null $default = null): ?Preference
    {
        /** @var null|User $user */
        $user = auth()->user();
        if (null === $user) {
            $preference       = new Preference();
            $preference->data = $default;

            return $preference;
        }

        return $this->getForUser($user, $name, $default, false);
    }

    /**
     * Returns a hash of the moment the user last changed data, used as a cache key.
     *
     * @return string A SHA-256 hash of the last-activity time stored for the user.
     */
    public function lastActivity(): string
    {
        $instance     = PreferencesSingleton::getInstance();
        $pref         = $instance->getPreference('last_activity');
        if (null !== $pref) {
            // Log::debug(sprintf('Found last activity in singleton: %s', $pref));
            return $pref;
        }
        $lastActivity = microtime();
        $preference   = $this->get('lastActivity', microtime());

        if ($preference instanceof Preference && null !== $preference->data) {
            $lastActivity = $preference->data;
        }
        if (is_array($lastActivity)) {
            $lastActivity = implode(',', $lastActivity);
        }
        $setting      = hash('sha256', (string) $lastActivity);
        $instance->setPreference('last_activity', $setting);

        return $setting;
    }

    /**
     * Records that the user changed data now, so cached pages are refreshed.
     *
     * @return void Nothing is returned.
     */
    public function mark(): void
    {
        $this->set('lastActivity', microtime());
        $instance = PreferencesSingleton::getInstance();
        $instance->setPreference('last_activity', microtime());
        Session::forget('first');
    }

    /**
     * Stores a preference value for the logged-in user.
     *
     * @param string $name The preference name, such as "language" or "viewRange".
     * @param array|bool|int|string|null $value The value to store.
     * @param bool $overrule True to allow changing a system preference, which is otherwise refused with a FireflyException.
     *
     * @return Preference The stored preference; when nobody is logged in, an unsaved preference holding the value.
     */
    public function set(string $name, array|bool|int|string|null $value, bool $overrule = false): Preference
    {
        $systemPreferences = config('firefly.system_preference_keys');
        if (
            false === $overrule
            && (in_array($name, $systemPreferences, true) || array_any($systemPreferences, fn (string $arrayValue) => str_starts_with($name, $arrayValue)))
        ) {
            throw new FireflyException(sprintf('Function set() cannot be used to set preference "%s"', $name));
        }

        /** @var null|User $user */
        $user              = auth()->user();
        if (null === $user) {
            // make new preference, return it:
            $pref       = new Preference();
            $pref->name = $name;
            $pref->data = $value;

            return $pref;
        }

        return $this->setForUser($user, $name, $value, $overrule);
    }

    /**
     * Stores an encrypted preference value for the logged-in user.
     *
     * @param string $name The preference name, such as "language" or "viewRange".
     * @param mixed $value The value to encrypt and store.
     * @param bool $overrule True to allow changing a system preference, which is otherwise refused with a FireflyException.
     *
     * @return Preference The stored preference with the encrypted value.
     */
    public function setEncrypted(string $name, mixed $value, bool $overrule = false): Preference
    {
        $systemPreferences = config('firefly.system_preference_keys');
        if (
            false === $overrule
            && (in_array($name, $systemPreferences, true) || array_any($systemPreferences, fn (string $arrayValue) => str_starts_with($name, $arrayValue)))
        ) {
            throw new FireflyException(sprintf('Function setEncrypted() cannot be used to set preference "%s"', $name));
        }

        try {
            $encrypted = encrypt($value);
        } catch (EncryptException $e) {
            Log::error(sprintf('Could not encrypt preference "%s": %s', $name, $e->getMessage()));

            throw new FireflyException(sprintf('Could not encrypt preference "%s". Cowardly refuse to continue.', $name));
        }

        return $this->set($name, $encrypted, $overrule);
    }

    /**
     * Stores a preference value for the given user, for the user's financial administration when the preference is stored per administration.
     *
     * @param User $user The user whose preference is stored.
     * @param string $name The preference name, such as "language" or "viewRange".
     * @param array|bool|int|string|null $value The value to store; null deletes the stored preference.
     * @param bool $overrule True to allow changing a system preference, which is otherwise refused with a FireflyException.
     *
     * @return Preference The stored preference, or an unsaved preference with a null value when the value was null.
     */
    public function setForUser(User $user, string $name, array|bool|int|string|null $value, bool $overrule = false): Preference
    {
        $systemPreferences = config('firefly.system_preference_keys');
        if (
            false === $overrule
            && (in_array($name, $systemPreferences, true) || array_any($systemPreferences, fn (string $arrayValue) => str_starts_with($name, $arrayValue)))
        ) {
            throw new FireflyException(sprintf('Function setForUser() cannot be used to set preference "%s"', $name));
        }
        $fullName          = sprintf('preference%s%s', $user->id, $name);
        $userGroupId       = $this->getUserGroupId($user, $name);
        $userGroupId       = 0 === (int) $userGroupId ? null : (int) $userGroupId;

        Cache::forget($fullName);

        $query             = Preference::query()->where('user_id', $user->id)->where('name', $name);
        if (null !== $userGroupId) {
            Log::debug('Include user group ID in query');
            $query->where('user_group_id', $userGroupId);
        }

        $preference        = $query->first(['id', 'user_id', 'user_group_id', 'name', 'data', 'updated_at', 'created_at']);

        if (null !== $preference && null === $value) {
            $preference->delete();
            $new             = new Preference();
            $new->created_at = now();
            $new->updated_at = now();
            $new->name       = $name;
            $new->value      = null;

            return $new;
        }
        if (null === $value) {
            $new             = new Preference();
            $new->created_at = now();
            $new->updated_at = now();
            $new->name       = $name;
            $new->value      = null;

            return $new;
        }
        if (null === $preference) {
            $preference                = new Preference();
            $preference->user_id       = (int) $user->id;
            $preference->user_group_id = $userGroupId;
            $preference->name          = $name;
        }
        $preference->data  = $value;
        $preference->save();
        Cache::forever($fullName, $preference);

        return $preference;
    }

    private function getUserGroupId(User $user, string $preferenceName): ?int
    {
        $groupId = null;
        $items   = config('firefly.admin_specific_prefs') ?? [];
        if (in_array($preferenceName, $items, true)) {
            return (int) $user->user_group_id;
        }

        return $groupId;
    }
}
