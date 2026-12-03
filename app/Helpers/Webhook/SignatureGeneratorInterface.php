<?php

/*
 * SignatureGeneratorInterface.php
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

namespace FireflyIII\Helpers\Webhook;

use FireflyIII\Models\WebhookMessage;

/**
 * Interface SignatureGeneratorInterface
 */
interface SignatureGeneratorInterface
{
    /**
     * Generate a signed webhook header value for the given webhook message.
     *
     * @param WebhookMessage $message Webhook message whose payload and webhook secret are signed.
     *
     * @return string Formatted signature header containing the timestamp, scheme version, and HMAC signature.
     */
    public function generate(WebhookMessage $message): string;

    /**
     * Return the version of this signature generator.
     *
     * @return int Signature scheme version integer (e.g., 1 for "v1").
     */
    public function getVersion(): int;
}
