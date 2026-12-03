<?php

/*
 * WebhookRepositoryInterface.php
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

namespace FireflyIII\Repositories\Webhook;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\UserGroup;
use FireflyIII\Models\Webhook;
use FireflyIII\Models\WebhookAttempt;
use FireflyIII\Models\WebhookMessage;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface WebhookRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface WebhookRepositoryInterface
{
    /**
     * Return all webhooks.
     *
     * @return Collection<int, Webhook> User webhooks with all three migration markers set.
     */
    public function all(): Collection;

    /**
     * Delete the webhook and its stored messages.
     *
     * @param Webhook $webhook Webhook whose settings or delivery records are being accessed.
     *
     * @return void No value; webhook messages and the webhook are removed.
     */
    public function destroy(Webhook $webhook): void;

    /**
     * Delete a single webhook delivery attempt.
     *
     * @param WebhookAttempt $attempt Persisted delivery attempt to delete.
     *
     * @return void No value; the attempt record is removed.
     */
    public function destroyAttempt(WebhookAttempt $attempt): void;

    /**
     * Delete one webhook message record.
     *
     * @param WebhookMessage $message Persisted webhook message to delete.
     *
     * @return void No value; the message is removed.
     */
    public function destroyMessage(WebhookMessage $message): void;

    /**
     * List delivery attempts for the selected webhook message.
     *
     * @param WebhookMessage $webhookMessage Webhook message whose delivery attempts to read.
     *
     * @return Collection<int, WebhookAttempt> Delivery attempts ordered from newest to oldest.
     */
    public function getAttempts(WebhookMessage $webhookMessage): Collection;

    /**
     * List stored messages for the selected webhook.
     *
     * @param Webhook $webhook Webhook whose settings or delivery records are being accessed.
     *
     * @return Collection<int, WebhookMessage> Webhook messages ordered by descending creation time.
     */
    public function getMessages(Webhook $webhook): Collection;

    /**
     * Take up to three unsent, non-errored messages with no more than two delivery attempts.
     *
     * @param Webhook $webhook Webhook whose settings or delivery records are being accessed.
     *
     * @return Collection<int, WebhookMessage> Messages still eligible for delivery, limited to three.
     */
    public function getReadyMessages(Webhook $webhook): Collection;

    /**
     * Create the webhook with a generated secret and resolve its trigger, response and delivery options.
     *
     * @param array $data Destination URL, trigger, response and delivery title lists, and optional active flag and title.
     *
     * @return Webhook Saved webhook with the configured options attached.
     */
    public function store(array $data): Webhook;

    /**
     * Save webhook settings and replace the trigger, response and delivery associations.
     *
     * @param Webhook $webhook Webhook whose settings or delivery records are being accessed.
     * @param array $data Trigger, response and delivery title lists; optional active flag, title, URL and secret rotation flag.
     *
     * @return Webhook Updated webhook with the replacement associations.
     */
    public function update(Webhook $webhook, array $data): Webhook;
}
