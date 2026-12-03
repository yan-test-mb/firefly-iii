<?php

/*
 * UserNewPassword.php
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

use FireflyIII\Notifications\ReturnsAvailableChannels;
use FireflyIII\Support\Facades\Steam;
use FireflyIII\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\SlackMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Request;
use NotificationChannels\Pushover\PushoverMessage;

/**
 * Class UserNewPassword
 */
final class UserNewPassword extends Notification
{
    use Queueable;

    /**
     * Capture the information used to report a password reset request.
     *
     * @param string $url URL containing the token the user needs to reset their password.
     */
    public function __construct(
        private string $url
    ) {}

    /**
     * Leave a password reset request out of the array notification payload.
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
     * Format a password reset request for email delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return MailMessage Email containing the reset link and request details.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $ip        = Request::ip();
        $host      = Steam::getHostName($ip);
        $userAgent = Request::userAgent();
        $time      = now(config('app.timezone'))->isoFormat((string) trans('config.date_time_js'));

        return new MailMessage()
            ->markdown('emails.password', [
                'url'       => $this->url,
                'ip'        => $ip,
                'host'      => $host,
                'userAgent' => $userAgent,
                'time'      => $time,
            ])
            ->subject((string) trans('email.reset_pw_subject'))
        ;
    }

    //    public function toNtfy(User $notifiable): Message
    //    {
    //        $settings = ReturnsSettings::getSettings('ntfy', 'user', $notifiable);
    //        $message  = new Message();
    //        $message->topic($settings['ntfy_topic']);
    //        $message->body((string) trans('email.reset_pw_message'));
    //
    //        return $message;
    //    }

    /**
     * Format a password reset request for pushover alert delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return PushoverMessage Pushover alert containing the reset-request notice without the reset link.
     */
    public function toPushover(User $notifiable): PushoverMessage
    {
        return PushoverMessage::create((string) trans('email.reset_pw_message'));
    }

    /**
     * Format a password reset request for slack message delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return SlackMessage Slack message containing the reset-request notice without the reset link.
     */
    public function toSlack(User $notifiable): SlackMessage
    {
        return new SlackMessage()->content((string) trans('email.reset_pw_message'));
    }

    /**
     * Select the delivery channels for a password reset request.
     *
     * @param User $notifiable User receiving the notice whose preferences determine available channels.
     *
     * @return list<string> Available mail, Slack and Pushover channel names or classes.
     */
    public function via(User $notifiable): array
    {
        return ReturnsAvailableChannels::returnChannels('user', $notifiable);
    }
}
