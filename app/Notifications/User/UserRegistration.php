<?php

/*
 * UserRegistration.php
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

namespace FireflyIII\Notifications\User;

use FireflyIII\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Class UserRegistration
 */
final class UserRegistration extends Notification
{
    use Queueable;

    /**
     * Leave registration of the recipient’s account out of the array notification payload.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; this representation does not use recipient data.
     *
     * @return array{} Empty payload; no data is serialized for this notification.
     */
    public function toArray(User $notifiable): array
    {
        return [];
    }

    /**
     * Format registration of the recipient’s account for email delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return MailMessage Email containing the localized registration subject and a link to the instance.
     */
    public function toMail(User $notifiable): MailMessage
    {
        return new MailMessage()
            ->markdown('emails.registered', ['address' => route('index')])
            ->subject((string) trans('email.registered_subject'))
        ;
    }

    /**
     * Select the delivery channels for registration of the recipient’s account.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice for whom channels are selected; this method does not inspect recipient fields.
     *
     * @return list<string> The mail channel only.
     */
    public function via(User $notifiable): array
    {
        // other settings will not be available at this point anyway.
        return ['mail'];
    }
}
