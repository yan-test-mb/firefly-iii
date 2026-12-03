<?php

/*
 * WebhookRepository.php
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

use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\Webhook;
use FireflyIII\Models\WebhookAttempt;
use FireflyIII\Models\WebhookDelivery;
use FireflyIII\Models\WebhookMessage;
use FireflyIII\Models\WebhookResponse;
use FireflyIII\Models\WebhookTrigger;
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

/**
 * Class WebhookRepository
 */
final class WebhookRepository implements WebhookRepositoryInterface, UserGroupInterface
{
    use UserGroupTrait;

    /**
     * List the user’s webhooks migrated to the current trigger, response and delivery configuration.
     *
     * @return Collection<int, Webhook> User webhooks with all three migration markers set.
     */
    #[Override]
    public function all(): Collection
    {
        return $this->user->webhooks()
            // only get upgraded webhooks
            ->where('delivery', 1)
            ->where('response', 1)
            ->where('trigger', 1)
            ->get()
        ;
    }

    /**
     * Delete the webhook and its stored messages.
     *
     * @param Webhook $webhook Webhook whose settings or delivery records are being accessed.
     *
     * @return void No value; webhook messages and the webhook are removed.
     */
    #[Override]
    public function destroy(Webhook $webhook): void
    {
        // force delete all messages and attempts:
        $webhook->webhookMessages()->delete();

        $webhook->delete();
    }

    /**
     * Delete a single webhook delivery attempt.
     *
     * @param WebhookAttempt $attempt Persisted delivery attempt to delete.
     *
     * @return void No value; the attempt record is removed.
     */
    #[Override]
    public function destroyAttempt(WebhookAttempt $attempt): void
    {
        $attempt->delete();
    }

    /**
     * Delete one webhook message record.
     *
     * @param WebhookMessage $message Persisted webhook message to delete.
     *
     * @return void No value; the message is removed.
     */
    #[Override]
    public function destroyMessage(WebhookMessage $message): void
    {
        $message->delete();
    }

    /**
     * List delivery attempts for the selected webhook message.
     *
     * @param WebhookMessage $webhookMessage Webhook message whose delivery attempts to read.
     *
     * @return Collection<int, WebhookAttempt> Delivery attempts ordered from newest to oldest.
     */
    #[Override]
    public function getAttempts(WebhookMessage $webhookMessage): Collection
    {
        return $webhookMessage->webhookAttempts()->orderBy('created_at', 'DESC')->get(['webhook_attempts.*']);
    }

    /**
     * List stored messages for the selected webhook.
     *
     * @param Webhook $webhook Webhook whose settings or delivery records are being accessed.
     *
     * @return Collection<int, WebhookMessage> Webhook messages ordered by descending creation time.
     */
    #[Override]
    public function getMessages(Webhook $webhook): Collection
    {
        return $webhook->webhookMessages()->orderBy('created_at', 'DESC')->get(['webhook_messages.*']);
    }

    /**
     * Take up to three unsent, non-errored messages with no more than two delivery attempts.
     *
     * @param Webhook $webhook Webhook whose settings or delivery records are being accessed.
     *
     * @return Collection<int, WebhookMessage> Messages still eligible for delivery, limited to three.
     */
    #[Override]
    public function getReadyMessages(Webhook $webhook): Collection
    {
        return $webhook
            ->webhookMessages()
            ->where('webhook_messages.sent', 0)
            ->where('webhook_messages.errored', 0)
            ->get(['webhook_messages.*'])
            ->filter(static fn (WebhookMessage $message): bool => $message->webhookAttempts()->count() <= 2)
            ->splice(0, 3)
        ;
    }

    /**
     * Create the webhook with a generated secret and resolve its trigger, response and delivery options.
     *
     * @param array $data Destination URL, trigger, response and delivery title lists, and optional active flag and title.
     *
     * @return Webhook Saved webhook with the configured options attached.
     */
    #[Override]
    public function store(array $data): Webhook
    {
        $secret     = Str::random(24);
        $fullData   = [
            'user_id'       => $this->user->id,
            'user_group_id' => $this->user->user_group_id,
            'active'        => $data['active'] ?? false,
            'title'         => $data['title'] ?? null,
            //            'trigger'       => $data['trigger'],
            //            'response'      => $data['response'],
            //            'delivery'      => $data['delivery'],
            'trigger'       => 1,
            'response'      => 1,
            'delivery'      => 1,
            'secret'        => $secret,
            'url'           => $data['url'],
        ];

        /** @var Webhook $webhook */
        $webhook    = Webhook::create($fullData);
        $triggers   = new Collection();
        $responses  = new Collection();
        $deliveries = new Collection();

        foreach ($data['triggers'] as $trigger) {
            // get the relevant ID:
            $object = WebhookTrigger::query()->where('title', $trigger)->first();
            if (null === $object) {
                throw new FireflyException(sprintf('Could not find webhook trigger with title "%s".', $trigger));
            }
            $triggers->push($object);
        }
        $webhook->webhookTriggers()->saveMany($triggers);

        foreach ($data['responses'] as $response) {
            // get the relevant ID:
            $object = WebhookResponse::query()->where('title', $response)->first();
            if (null === $object) {
                throw new FireflyException(sprintf('Could not find webhook response with title "%s".', $response));
            }
            $responses->push($object);
        }
        $webhook->webhookResponses()->saveMany($responses);

        foreach ($data['deliveries'] as $delivery) {
            // get the relevant ID:
            $object = WebhookDelivery::query()->where('title', $delivery)->first();
            if (null === $object) {
                throw new FireflyException(sprintf('Could not find webhook delivery with title "%s".', $delivery));
            }
            $deliveries->push($object);
        }
        $webhook->webhookDeliveries()->saveMany($deliveries);

        return $webhook;
    }

    /**
     * Save webhook settings and replace the trigger, response and delivery associations.
     *
     * @param Webhook $webhook Webhook whose settings or delivery records are being accessed.
     * @param array $data Trigger, response and delivery title lists; optional active flag, title, URL and secret rotation flag.
     *
     * @return Webhook Updated webhook with the replacement associations.
     */
    #[Override]
    public function update(Webhook $webhook, array $data): Webhook
    {
        $webhook->active = $data['active'] ?? $webhook->active;
        $webhook->title  = $data['title'] ?? $webhook->title;
        $webhook->url    = $data['url'] ?? $webhook->url;

        if (array_key_exists('secret', $data) && true === $data['secret']) {
            $secret          = Str::random(24);
            $webhook->secret = $secret;
        }

        $webhook->save();

        $triggers        = new Collection();
        $responses       = new Collection();
        $deliveries      = new Collection();

        foreach ($data['triggers'] as $trigger) {
            // get the relevant ID:
            $object = WebhookTrigger::query()->where('title', $trigger)->first();
            if (null === $object) {
                throw new FireflyException(sprintf('Could not find webhook trigger with title "%s".', $trigger));
            }
            $triggers->push($object);
        }
        $webhook->webhookTriggers()->sync($triggers);

        foreach ($data['responses'] as $response) {
            // get the relevant ID:
            $object = WebhookResponse::query()->where('title', $response)->first();
            if (null === $object) {
                throw new FireflyException(sprintf('Could not find webhook response with title "%s".', $response));
            }
            $responses->push($object);
        }
        $webhook->webhookResponses()->sync($responses);

        foreach ($data['deliveries'] as $delivery) {
            // get the relevant ID:
            $object = WebhookDelivery::query()->where('title', $delivery)->first();
            if (null === $object) {
                throw new FireflyException(sprintf('Could not find webhook delivery with title "%s".', $delivery));
            }
            $deliveries->push($object);
        }
        $webhook->webhookDeliveries()->sync($deliveries);

        return $webhook;
    }
}
