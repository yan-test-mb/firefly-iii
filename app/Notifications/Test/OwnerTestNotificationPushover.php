<?php

/*
 * TestNotification.php
 * Copyright (c) 2022 james@firefly-iii.org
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

namespace FireflyIII\Notifications\Test;

use FireflyIII\Notifications\Notifiables\OwnerNotifiable;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use NotificationChannels\Pushover\PushoverChannel;
use NotificationChannels\Pushover\PushoverMessage;

// use Illuminate\Notifications\Slack\SlackMessage;

/**
 * Class TestNotification
 */
final class OwnerTestNotificationPushover extends Notification
{
    use Queueable;

    /**
     * Leave a Pushover delivery test out of the array notification payload.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice; this representation does not use recipient data.
     *
     * @return array{} Empty payload; no data is serialized for this notification.
     */
    public function toArray(OwnerNotifiable $notifiable): array
    {
        return [];
    }

    /**
     * Format a Pushover delivery test for pushover alert delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice; message content does not read recipient fields.
     *
     * @return PushoverMessage Pushover alert containing the test title and a body naming Pushover.
     */
    public function toPushover(OwnerNotifiable $notifiable): PushoverMessage
    {
        Log::debug('Now in toPushover()');

        return PushoverMessage::create((string) trans('email.admin_test_message', ['channel' => 'Pushover']))->title((string) trans(
            'email.admin_test_subject'
        ));
    }

    /**
     * Select the delivery channels for a Pushover delivery test.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice for whom channels are selected; this method does not inspect recipient fields.
     *
     * @return list<class-string<PushoverChannel>> The Pushover channel class only.
     */
    public function via(OwnerNotifiable $notifiable): array
    {
        return [PushoverChannel::class];
    }
}
