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
     * Get deliveries.
     *
     * @return array The deliveries.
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
     * Get deliveries for validation.
     *
     * @return array The deliveries for validation.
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
     * Get responses.
     *
     * @return array The responses.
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
     * Get responses for validation.
     *
     * @return array The responses for validation.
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
     * Get triggers.
     *
     * @return array The triggers.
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
     * Get triggers for validation.
     *
     * @return array The triggers for validation.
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
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws NotFoundHttpException
     *
     * @param self|string $value Value.
     *
     * @return self This instance, for method chaining.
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
     * User.
     *
     * @return BelongsTo The resulting BelongsTo.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Webhook deliveries.
     *
     * @return BelongsToMany The resulting BelongsToMany.
     */
    public function webhookDeliveries(): BelongsToMany
    {
        return $this->belongsToMany(WebhookDelivery::class);
    }

    /**
     * Webhook messages.
     *
     * @return HasMany The resulting HasMany.
     */
    public function webhookMessages(): HasMany
    {
        return $this->hasMany(WebhookMessage::class);
    }

    /**
     * Webhook responses.
     *
     * @return BelongsToMany The resulting BelongsToMany.
     */
    public function webhookResponses(): BelongsToMany
    {
        return $this->belongsToMany(WebhookResponse::class);
    }

    /**
     * Webhook triggers.
     *
     * @return BelongsToMany The resulting BelongsToMany.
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
