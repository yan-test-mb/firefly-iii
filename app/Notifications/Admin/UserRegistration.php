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

namespace FireflyIII\Notifications\Admin;

use FireflyIII\Notifications\Notifiables\OwnerNotifiable;
use FireflyIII\Notifications\ReturnsAvailableChannels;
use FireflyIII\Support\Facades\Steam;
use FireflyIII\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\SlackMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use NotificationChannels\Pushover\PushoverMessage;

/**
 * Class UserRegistration
 */
final class UserRegistration extends Notification
{
    use Queueable;

    /**
     * Capture the information used to report a new user registration.
     *
     * @param User $user Newly registered user whose address and ID identify the registration.
     */
    public function __construct(
        private User $user
    ) {}

    /**
     * Leave a new user registration out of the array notification payload.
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
     * Format a new user registration for email delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice; message content does not read recipient fields.
     *
     * @return MailMessage Email containing the new user’s email and ID and request details.
     */
    public function toMail(OwnerNotifiable $notifiable): MailMessage
    {
        $ip        = Request::ip();
        $host      = Steam::getHostName($ip);
        $userAgent = Request::userAgent();
        $time      = now(config('app.timezone'))->isoFormat((string) trans('config.date_time_js'));

        return new MailMessage()
            ->markdown('emails.registered-admin', [
                'email'     => $this->user->email,
                'id'        => $this->user->id,
                'ip'        => $ip,
                'host'      => $host,
                'userAgent' => $userAgent,
                'time'      => $time,
            ])
            ->subject((string) trans('email.registered_subject_admin'))
        ;
    }

    //    /**
    //     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
    //     */
    //    public function toNtfy(OwnerNotifiable $notifiable): Message
    //    {
    //        Log::debug('Now in toNtfy() for (Admin) UserRegistration');
    //        $settings = ReturnsSettings::getSettings('ntfy', 'owner', null);
    //        $message  = new Message();
    //        $message->topic($settings['ntfy_topic']);
    //        $message->title((string) trans('email.registered_subject_admin'));
    //        $message->body((string) trans('email.admin_new_user_registered', ['email' => $this->user->email, 'invitee' => $this->user->email]));
    //
    //        return $message;
    //    }

    /**
     * Format a new user registration for pushover alert delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice; message content does not read recipient fields.
     *
     * @return PushoverMessage Pushover alert containing the new user’s email address.
     */
    public function toPushover(OwnerNotifiable $notifiable): PushoverMessage
    {
        Log::debug('Now in toPushover() for UserRegistration');

        return PushoverMessage::create((string) trans('email.admin_new_user_registered', [
            'email'   => $this->user->email,
            'invitee' => $this->user->email,
        ]))->title((string) trans('email.registered_subject_admin'));
    }

    /**
     * Format a new user registration for slack message delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice; message content does not read recipient fields.
     *
     * @return SlackMessage Slack message containing the new user’s email address and ID.
     */
    public function toSlack(OwnerNotifiable $notifiable): SlackMessage
    {
        return new SlackMessage()->content((string) trans('email.admin_new_user_registered', ['email' => $this->user->email, 'id' => $this->user->id]));
    }

    /**
     * Select the delivery channels for a new user registration.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice for whom channels are selected; this method does not inspect recipient fields.
     *
     * @return list<string> Available mail, Slack and Pushover channel names or classes.
     */
    public function via(OwnerNotifiable $notifiable): array
    {
        return ReturnsAvailableChannels::returnChannels('owner');
    }
}
