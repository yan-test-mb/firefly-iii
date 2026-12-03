<?php

/*
 * UserFailedLoginAttempt.php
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

namespace FireflyIII\Notifications\Security;

use FireflyIII\Notifications\ReturnsAvailableChannels;
use FireflyIII\Support\Facades\AppConfiguration;
use FireflyIII\Support\Facades\Steam;
use FireflyIII\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\SlackMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Request;
use NotificationChannels\Pushover\PushoverMessage;

final class UserFailedLoginAttempt extends Notification
{
    use Queueable;

    /**
     * Capture the information used to report a failed sign-in to a known account.
     *
     * @param User $user Account targeted by the unsuccessful login attempt.
     */
    public function __construct(
        private User $user
    ) {}

    /**
     * Leave a failed sign-in to a known account out of the array notification payload.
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
     * Format a failed sign-in to a known account for email delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return MailMessage Email containing the affected user, request details and an instance link.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $subject   = (string) trans('email.failed_login_subject');
        $ip        = Request::ip();
        $host      = Steam::getHostName($ip);
        $userAgent = Request::userAgent();
        $time      = now(config('app.timezone'))->isoFormat((string) trans('config.date_time_js'));
        $link      = route('index');

        return new MailMessage()
            ->markdown('emails.security.failed-login', [
                'user'      => $this->user,
                'ip'        => $ip,
                'host'      => $host,
                'userAgent' => $userAgent,
                'time'      => $time,
                'link'      => $link,
            ])
            ->subject($subject)
        ;
    }

    //    public function toNtfy(User $notifiable): Message
    //    {
    //        $settings = ReturnsSettings::getSettings('ntfy', 'user', $notifiable);
    //        $message  = new Message();
    //        $ip       = Request::ip();
    //        $message->topic($settings['ntfy_topic']);
    //        $message->title((string) trans('email.failed_login_subject'));
    //        $message->body((string) trans('email.failed_login_message', ['ip' => $ip, 'email' => $this->user->email]));
    //
    //        return $message;
    //    }

    /**
     * Format a failed sign-in to a known account for pushover alert delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return PushoverMessage Pushover alert containing the account email and client IP.
     */
    public function toPushover(User $notifiable): PushoverMessage
    {
        $ip = Request::ip();

        return PushoverMessage::create((string) trans('email.failed_login_message', ['ip' => $ip, 'email' => $this->user->email]))->title((string) trans(
            'email.failed_login_subject'
        ));
    }

    /**
     * Format a failed sign-in to a known account for slack message delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return SlackMessage Slack message containing the account email and client IP.
     */
    public function toSlack(User $notifiable): SlackMessage
    {
        $ip      = Request::ip();
        $message = (string) trans('email.failed_login_message', ['ip' => $ip, 'email' => $this->user->email]);

        return new SlackMessage()->content($message);
    }

    /**
     * Select the delivery channels for a failed sign-in to a known account.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice whose preferences determine available channels.
     *
     * @return array<int, string> Available delivery channel names or classes, with mail removed on demo sites.
     */
    public function via(User $notifiable): array
    {
        $channels   = ReturnsAvailableChannels::returnChannels('user', $notifiable);
        $isDemoSite = AppConfiguration::get('is_demo_site', false)->data;
        if (true === $isDemoSite) {
            return array_diff($channels, ['mail']);
        }

        return $channels;
    }
}
