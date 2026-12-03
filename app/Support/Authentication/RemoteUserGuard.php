<?php

/**
 * RemoteUserGuard.php
 * Copyright (c) 2020 james@firefly-iii.org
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

namespace FireflyIII\Support\Authentication;

use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Support\Facades\Preferences;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Override;

/**
 * Class RemoteUserGuard
 */
final class RemoteUserGuard implements Guard
{
    // protected Application $application;
    private ?User $user      = null;
    private bool      $tried = false;

    /**
     * Create a new authentication guard.
     *
     * @param UserProvider $provider The user provider that finds or creates the user named in the header.
     */
    public function __construct(
        private UserProvider $provider
    ) {
        Log::debug(sprintf('Created RemoteUserGuard for %s "%s"', app()->get('request')?->getMethod(), app()->get('request')?->getRequestUri()));
    }

    /**
     * Logs in the user named in the remote-user header (REMOTE_USER by default) and stores the e-mail header as an alternative address; does nothing on the console or when no header is set.
     *
     * @return void Nothing is returned.
     */
    public function authenticate(): void
    {
        $this->tried   = true;
        Log::debug(sprintf('Now at %s', __METHOD__));
        if (App::runningInConsole()) {
            Log::debug('Running in console, will not authenticate.');

            return;
        }
        if ($this->user instanceof User) {
            Log::debug(sprintf('%s is found: #%d, "%s".', $this->user::class, $this->user->id, $this->user->email));

            return;
        }
        // Get the user identifier from $_SERVER or apache filtered headers
        $header        = config('auth.guard_header', 'REMOTE_USER');
        $userID        = request()->server($header) ?? null;

        if (function_exists('apache_request_headers')) {
            Log::debug('Use apache_request_headers to find user ID.');
            $userID = request()->server($header) ?? apache_request_headers()[$header] ?? null;
        }

        // test value for development
        // $userID = 'james@firefly-iii.org';

        if (null === $userID || '' === $userID) {
            Log::error(sprintf('No user in header "%s".', $header));

            // throw new FireflyException('The guard header was unexpectedly empty. See the logs.');
            return;
        }

        Log::debug(sprintf('User ID found in header is "%s"', $userID));

        /** @var User $retrievedUser */
        $retrievedUser = $this->provider->retrieveById($userID);

        // store email address if present in header and not already set.
        $header        = config('auth.guard_email');

        if (null !== $header) {
            $emailAddress = (string) (request()->server($header) ?? apache_request_headers()[$header] ?? null);
            $preference   = Preferences::getForUser($retrievedUser, 'remote_guard_alt_email');

            if ('' !== $emailAddress && null === $preference && $emailAddress !== $userID) {
                Preferences::setForUser($retrievedUser, 'remote_guard_alt_email', $emailAddress, true);
            }
            // if the pref isn't null and the object returned isn't null, update the email address.
            if ('' !== $emailAddress && null !== $preference && $emailAddress !== $preference->data) {
                Preferences::setForUser($retrievedUser, 'remote_guard_alt_email', $emailAddress, true);
            }
        }

        Log::debug(sprintf('Result of getting user from provider: %s', $retrievedUser->email));
        $this->user    = $retrievedUser;
    }

    /**
     * Tells whether a remote user is logged in.
     *
     * @return bool True when the header named a user; false otherwise.
     */
    #[Override]
    public function check(): bool
    {
        // Log::debug(sprintf('Now at %s', __METHOD__));

        return $this->user() instanceof User;
    }

    /**
     * Tells whether nobody is logged in.
     *
     * @return bool True when no remote user is logged in; false otherwise.
     */
    #[Override]
    public function guest(): bool
    {
        // Log::debug(sprintf('Now at %s', __METHOD__));

        return !$this->check();
    }

    /**
     * Not implemented; always throws a FireflyException.
     *
     * @return bool Never returns.
     */
    #[Override]
    public function hasUser(): bool
    {
        // Log::debug(sprintf('Now at %s', __METHOD__));

        throw new FireflyException('Did not implement RemoteUserGuard::hasUser()');
    }

    /**
     * @SuppressWarnings("PHPMD.ShortMethodName")
     *
     * @return int|string|null The ID of the logged-in user, or null when nobody is logged in.
     */
    #[Override]
    public function id(): int|string|null
    {
        // Log::debug(sprintf('Now at %s', __METHOD__));

        return $this->user?->id;
    }

    /**
     * Sets the logged-in user.
     *
     * @param Authenticatable|User|null $user The user to log in; anything that is not a User is ignored.
     *
     * @return Guard This guard.
     */
    #[Override]
    public function setUser(Authenticatable|User|null $user): Guard
    {
        // Log::debug(sprintf('Now at %s', __METHOD__));
        if ($user instanceof User) {
            $this->user = $user;

            return $this;
        }
        Log::error(sprintf('Did not set user at %s', __METHOD__));

        return $this;
    }

    /**
     * Returns the logged-in remote user, authenticating first if that has not been tried yet.
     *
     * @return User|null The logged-in user, or null on the console or when the header named no user.
     */
    #[Override]
    public function user(): ?User
    {
        if (App::runningInConsole()) {
            Log::debug('Running in console, will not authenticate.');

            return null;
        }
        if (false === $this->tried) {
            Log::debug('Have not tried authentication, do it now.');
            $this->authenticate();
        }
        // Log::debug(sprintf('Now at %s', __METHOD__));
        $user = $this->user;

        if (!$user instanceof User) {
            Log::debug('User is NULL');

            return null;
        }

        return $user;
    }

    /**
     * @throws FireflyException
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param array $credentials The credentials to check; not used.
     *
     * @return bool Never returns; a FireflyException is always thrown.
     */
    #[Override]
    public function validate(array $credentials = []): bool
    {
        // Log::debug(sprintf('Now at %s', __METHOD__));

        throw new FireflyException('Did not implement RemoteUserGuard::validate()');
    }

    /**
     * Tells whether the user was logged in with a remember-me cookie.
     *
     * @return bool Always false.
     */
    public function viaRemember(): bool
    {
        // Log::debug(sprintf('Now at %s', __METHOD__));

        return false;
    }
}
