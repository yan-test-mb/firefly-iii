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
use FireflyIII\Support\Facades\AppConfiguration;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Class TestNotification
 */
final class OwnerTestNotificationEmail extends Notification
{
    use Queueable;

    /**
     * Leave a Email delivery test out of the array notification payload.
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
     * Format a Email delivery test for email delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice; message content does not read recipient fields.
     *
     * @return MailMessage Email containing the configured owner address and an instance link.
     */
    public function toMail(OwnerNotifiable $notifiable): MailMessage
    {
        $address = (string) config('firefly.site_owner');
        $link    = route('index');

        return new MailMessage()
            ->markdown('emails.admin-test', ['email' => $address, 'link' => $link])
            ->subject((string) trans('email.admin_test_subject'))
        ;
    }

    /**
     * Select the delivery channels for a Email delivery test.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice for whom channels are selected; this method does not inspect recipient fields.
     *
     * @return list<string> The mail channel only, or an empty list on demo sites.
     */
    public function via(OwnerNotifiable $notifiable): array
    {
        $isDemoSite = AppConfiguration::get('is_demo_site', false)->data;
        if (true === $isDemoSite) {
            return [];
        }

        return ['mail'];
    }
}
