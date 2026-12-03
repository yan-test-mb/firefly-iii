<?php

/*
 * WebhookSenderInterface.php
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

namespace FireflyIII\Services\Webhook;

use FireflyIII\Models\WebhookMessage;

/**
 * Interface WebhookSenderInterface
 */
interface WebhookSenderInterface
{
    /**
     * Returns the version of this webhook sender.
     *
     * @return int The webhook sender version number.
     */
    public function getVersion(): int;

    /**
     * Delivers the webhook message to its webhook URL and records the attempt.
     *
     * @return void Nothing is returned.
     */
    public function send(): void;

    /**
     * Sets the webhook message that send() delivers.
     *
     * @param WebhookMessage $message The webhook message to deliver.
     *
     * @return void Nothing is returned.
     */
    public function setMessage(WebhookMessage $message): void;
}
