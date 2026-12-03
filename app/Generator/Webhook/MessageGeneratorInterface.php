<?php

/*
 * MessageGeneratorInterface.php
 * Copyright (c) 2021 james@firefly-iii.org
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

namespace FireflyIII\Generator\Webhook;

use FireflyIII\Enums\WebhookTrigger;
use FireflyIII\User;
use Illuminate\Support\Collection;

/**
 * Interface MessageGeneratorInterface
 */
interface MessageGeneratorInterface
{
    /**
     * Generate messages.
     *
     * @return void Nothing is returned.
     */
    public function generateMessages(): void;

    /**
     * Get version.
     *
     * @return int The version.
     */
    public function getVersion(): int;

    /**
     * Set objects.
     *
     * @param Collection $objects Objects.
     *
     * @return void Nothing is returned.
     */
    public function setObjects(Collection $objects): void;

    /**
     * Set trigger.
     *
     * @param WebhookTrigger $trigger Trigger.
     *
     * @return void Nothing is returned.
     */
    public function setTrigger(WebhookTrigger $trigger): void;

    /**
     * Set user.
     *
     * @param User $user User.
     *
     * @return void Nothing is returned.
     */
    public function setUser(User $user): void;

    /**
     * Set webhooks.
     *
     * @param Collection $webhooks Webhooks.
     *
     * @return void Nothing is returned.
     */
    public function setWebhooks(Collection $webhooks): void;
}
