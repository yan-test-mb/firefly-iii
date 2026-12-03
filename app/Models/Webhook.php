<?php

/*
 * Webhook.php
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

namespace FireflyIII\Models;

use FireflyIII\Enums\WebhookDelivery as WebhookDeliveryEnum;
use FireflyIII\Enums\WebhookResponse as WebhookResponseEnum;
use FireflyIII\Enums\WebhookTrigger as WebhookTriggerEnum;
use FireflyIII\Handlers\Observer\DeletedWebhookObserver;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use FireflyIII\Support\Models\ReturnsIntegerUserIdTrait;
use FireflyIII\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[ObservedBy([DeletedWebhookObserver::class])]
final class Webhook extends Model
{
    use ReturnsIntegerIdTrait;
    use ReturnsIntegerUserIdTrait;
    use SoftDeletes;

    /**
     * List the webhook deliveries enumerated by the application.
     *
     * @return array<int, string> Webhook deliveries enum case names indexed by their integer values.
     */
    public static function getDeliveries(): array
    {
        $array = [];
        $set   = WebhookDeliveryEnum::cases();
        foreach ($set as $item) {
            $array[$item->value] = $item->name;
        }

        return $array;
    }

    #[Override]
    protected $fillable = ['active', 'trigger', 'response', 'delivery', 'user_id', 'user_group_id', 'url', 'title', 'secret'];

    /**
     * Build a lookup for accepting either enum names or IDs as webhook deliveries.
     *
     * @return array<int|string, int> Maps each webhook deliveries enum name and integer value to its integer value.
     */
    public static function getDeliveriesForValidation(): array
    {
        $array = [];
        $set   = WebhookDeliveryEnum::cases();
        foreach ($set as $item) {
            $array[$item->name]  = $item->value;
            $array[$item->value] = $item->value;
        }

        return $array;
    }

    /**
     * List the webhook responses enumerated by the application.
     *
     * @return array<int, string> Webhook responses enum case names indexed by their integer values.
     */
    public static function getResponses(): array
    {
        $array = [];
        $set   = WebhookResponseEnum::cases();
        foreach ($set as $item) {
            $array[$item->value] = $item->name;
        }

        return $array;
    }

    /**
     * Build a lookup for accepting either enum names or IDs as webhook responses.
     *
     * @return array<int|string, int> Maps each webhook responses enum name and integer value to its integer value.
     */
    public static function getResponsesForValidation(): array
    {
        $array = [];
        $set   = WebhookResponseEnum::cases();
        foreach ($set as $item) {
            $array[$item->name]  = $item->value;
            $array[$item->value] = $item->value;
        }

        return $array;
    }

    /**
     * List the webhook triggers enumerated by the application.
     *
     * @return array<int, string> Webhook triggers enum case names indexed by their integer values.
     */
    public static function getTriggers(): array
    {
        $array = [];
        $set   = WebhookTriggerEnum::cases();
        foreach ($set as $item) {
            $array[$item->value] = $item->name;
        }

        return $array;
    }

    /**
     * Build a lookup for accepting either enum names or IDs as webhook triggers.
     *
     * @return array<int|string, int> Maps each webhook triggers enum name and integer value to its integer value.
     */
    public static function getTriggersForValidation(): array
    {
        $array = [];
        $set   = WebhookTriggerEnum::cases();
        foreach ($set as $item) {
            $array[$item->name]  = $item->value;
            $array[$item->value] = $item->value;
        }

        return $array;
    }

    /**
     * Resolve the webhook from the authenticated user’s webhooks.
     *
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws NotFoundHttpException
     *
     * @param self|string $value Route ID as a string or a webhook model whose ID is rechecked for access.
     *
     * @return self Resolved webhook; no model is returned when lookup or authentication raises an exception.
     */
    public static function routeBinder(self|string $value): self
    {
        if (auth()->check()) {
            if ($value instanceof self) {
                $value = (int) $value->id;
            }
            $webhookId = clamp((int) $value, 0, 2_147_483_646);

            /** @var User $user */
            $user      = auth()->user();

            /** @var null|Webhook $webhook */
            $webhook   = $user->webhooks()->find($webhookId);
            if (null !== $webhook) {
                return $webhook;
            }
        }

        throw new AuthenticationException();
    }

    /**
     * Define the link to the user who owns this webhook.
     *
     * @return BelongsTo Inverse relationship for querying the user who owns this webhook.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Define the link to configured webhook delivery options associated with this webhook.
     *
     * @return BelongsToMany Many-to-many relationship for querying configured webhook delivery options associated with this webhook.
     */
    public function webhookDeliveries(): BelongsToMany
    {
        return $this->belongsToMany(WebhookDelivery::class);
    }

    /**
     * Define the link to webhook messages associated with this webhook.
     *
     * @return HasMany One-to-many relationship for querying webhook messages associated with this webhook.
     */
    public function webhookMessages(): HasMany
    {
        return $this->hasMany(WebhookMessage::class);
    }

    /**
     * Define the link to configured webhook payload options associated with this webhook.
     *
     * @return BelongsToMany Many-to-many relationship for querying configured webhook payload options associated with this webhook.
     */
    public function webhookResponses(): BelongsToMany
    {
        return $this->belongsToMany(WebhookResponse::class);
    }

    /**
     * Define the link to configured webhook event triggers associated with this webhook.
     *
     * @return BelongsToMany Many-to-many relationship for querying configured webhook event triggers associated with this webhook.
     */
    public function webhookTriggers(): BelongsToMany
    {
        return $this->belongsToMany(WebhookTrigger::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'active'        => 'boolean',
            'trigger'       => 'integer',
            'response'      => 'integer',
            'delivery'      => 'integer',
            'user_id'       => 'integer',
            'user_group_id' => 'integer',
        ];
    }
}
