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
     * Generate and store webhook payloads for the configured event models.
     *
     * @return void No value; messages are persisted for the selected webhooks and models.
     */
    public function generateMessages(): void;

    /**
     * Expose the version number used by this webhook message generator.
     *
     * @return int Integer payload version used by this generator.
     */
    public function getVersion(): int;

    /**
     * Set the affected models to turn into webhook messages.
     *
     * @param Collection<int,\Illuminate\Database\Eloquent\Model> $objects Models affected by the event, such as transaction journals, used as payload sources.
     *
     * @return void No value; the models are retained for message generation.
     */
    public function setObjects(Collection $objects): void;

    /**
     * Set the event trigger used to resolve applicable webhooks and build payloads.
     *
     * @param WebhookTrigger $trigger Webhook trigger enum value representing the event that occurred.
     *
     * @return void No value; the trigger is retained for matching and payload generation.
     */
    public function setTrigger(WebhookTrigger $trigger): void;

    /**
     * Set the owner whose active webhook configurations may be selected.
     *
     * @param User $user User whose configured webhooks are used when none are supplied explicitly.
     *
     * @return void No value; the owning user is retained for message generation.
     */
    public function setUser(User $user): void;

    /**
     * Supply an explicit set of webhook configurations for message generation.
     *
     * @param Collection<int,\FireflyIII\Models\Webhook> $webhooks Webhook models to use; an empty collection allows the generator to resolve the user's active matching webhooks.
     *
     * @return void No value; the supplied configurations are retained for message generation.
     */
    public function setWebhooks(Collection $webhooks): void;
}
