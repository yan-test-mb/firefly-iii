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
     * @return Collection The resulting Collection.
     */
    public function all(): Collection;

    /**
     * Destroy.
     *
     * @param Webhook $webhook Webhook.
     *
     * @return void Nothing is returned.
     */
    public function destroy(Webhook $webhook): void;

    /**
     * Destroy attempt.
     *
     * @param WebhookAttempt $attempt Attempt.
     *
     * @return void Nothing is returned.
     */
    public function destroyAttempt(WebhookAttempt $attempt): void;

    /**
     * Destroy message.
     *
     * @param WebhookMessage $message Message.
     *
     * @return void Nothing is returned.
     */
    public function destroyMessage(WebhookMessage $message): void;

    /**
     * Get attempts.
     *
     * @param WebhookMessage $webhookMessage Webhook message.
     *
     * @return Collection The attempts.
     */
    public function getAttempts(WebhookMessage $webhookMessage): Collection;

    /**
     * Get messages.
     *
     * @param Webhook $webhook Webhook.
     *
     * @return Collection The messages.
     */
    public function getMessages(Webhook $webhook): Collection;

    /**
     * Get ready messages.
     *
     * @param Webhook $webhook Webhook.
     *
     * @return Collection The ready messages.
     */
    public function getReadyMessages(Webhook $webhook): Collection;

    /**
     * Store.
     *
     * @param array $data Data.
     *
     * @return Webhook The resulting Webhook.
     */
    public function store(array $data): Webhook;

    /**
     * Update.
     *
     * @param Webhook $webhook Webhook.
     * @param array $data Data.
     *
     * @return Webhook The resulting Webhook.
     */
    public function update(Webhook $webhook, array $data): Webhook;
}
