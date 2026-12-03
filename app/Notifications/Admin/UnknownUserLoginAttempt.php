<?php

/*
 * UnknownUserLoginAttempt.php
 * Copyright (c) 2024 james@firefly-iii.org.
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
 * along with this program.  If not, see https://www.gnu.org/licenses/.
 */

declare(strict_types=1);

namespace FireflyIII\Notifications\Admin;

use FireflyIII\Notifications\Notifiables\OwnerNotifiable;
use FireflyIII\Notifications\ReturnsAvailableChannels;
use FireflyIII\Support\Facades\AppConfiguration;
use FireflyIII\Support\Facades\Steam;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\SlackMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Request;
use NotificationChannels\Pushover\PushoverMessage;

final class UnknownUserLoginAttempt extends Notification
{
    use Queueable;

    /**
     * Capture the information used to report an unrecognized login attempt.
     *
     * @param string $address Unrecognized email address submitted at login.
     */
    public function __construct(
        private string $address
    ) {}

    /**
     * Leave an unrecognized login attempt out of the array notification payload.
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
     * Format an unrecognized login attempt for email delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice; message content does not read recipient fields.
     *
     * @return MailMessage Email containing the submitted address, client IP, hostname, user agent, time and instance link.
     */
    public function toMail(OwnerNotifiable $notifiable): MailMessage
    {
        $ip        = Request::ip();
        $host      = Steam::getHostName($ip);
        $userAgent = Request::userAgent();
        $time      = now(config('app.timezone'))->isoFormat((string) trans('config.date_time_js'));
        $link      = route('index');

        return new MailMessage()
            ->markdown('emails.owner.unknown-user', [
                'address'   => $this->address,
                'ip'        => $ip,
                'host'      => $host,
                'userAgent' => $userAgent,
                'time'      => $time,
                'link'      => $link,
            ])
            ->subject((string) trans('email.unknown_user_subject'))
        ;
    }

    //    /**
    //     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
    //     */
    //
    //    public function toNtfy(OwnerNotifiable $notifiable): Message
    //    {
    //        $settings = ReturnsSettings::getSettings('ntfy', 'owner', null);
    //        $message  = new Message();
    //        $ip       = Request::ip();
    //        $message->topic($settings['ntfy_topic']);
    //        $message->title((string) trans('email.unknown_user_subject'));
    //        $message->body((string) trans('email.unknown_user_message', ['address' => $this->address, 'ip' => $ip]));
    //
    //        return $message;
    //    }

    /**
     * Format an unrecognized login attempt for pushover alert delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice; message content does not read recipient fields.
     *
     * @return PushoverMessage Pushover alert containing the submitted address and client IP.
     */
    public function toPushover(OwnerNotifiable $notifiable): PushoverMessage
    {
        $ip = Request::ip();

        return PushoverMessage::create((string) trans('email.unknown_user_message', ['address' => $this->address, 'ip' => $ip]))->title((string) trans(
            'email.unknown_user_subject'
        ));
    }

    /**
     * Format an unrecognized login attempt for slack message delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice; message content does not read recipient fields.
     *
     * @return SlackMessage Slack message containing the submitted address and client IP.
     */
    public function toSlack(OwnerNotifiable $notifiable): SlackMessage
    {
        $ip = Request::ip();

        return new SlackMessage()->content((string) trans('email.unknown_user_body', ['address' => $this->address, 'ip' => $ip]));
    }

    /**
     * Select the delivery channels for an unrecognized login attempt.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice for whom channels are selected; this method does not inspect recipient fields.
     *
     * @return array<int, string> Available delivery channel names or classes, with mail removed on demo sites.
     */
    public function via(OwnerNotifiable $notifiable): array
    {
        $channels   = ReturnsAvailableChannels::returnChannels('owner');
        $isDemoSite = AppConfiguration::get('is_demo_site', false)->data;
        if (true === $isDemoSite) {
            return array_diff($channels, ['mail']);
        }

        return $channels;
    }
}
