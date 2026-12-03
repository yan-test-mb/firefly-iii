<?php

/*
 * EnabledMFANotification.php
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
use FireflyIII\Support\Facades\Steam;
use FireflyIII\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\SlackMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Request;
use NotificationChannels\Pushover\PushoverMessage;

final class MFABackupFewLeftNotification extends Notification
{
    use Queueable;

    /**
     * Capture the information used to report a low supply of unused multi-factor backup codes.
     *
     * @param User $user Account whose unused backup code supply is low.
     * @param int $count Number of unused backup codes remaining.
     */
    public function __construct(
        private User $user,
        private int $count
    ) {}

    /**
     * Leave a low supply of unused multi-factor backup codes out of the array notification payload.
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
     * Format a low supply of unused multi-factor backup codes for email delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return MailMessage Email containing the affected user, remaining code count and request details.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $subject   = (string) trans('email.mfa_few_backups_left_subject', ['count' => $this->count]);
        $ip        = Request::ip();
        $host      = Steam::getHostName($ip);
        $userAgent = Request::userAgent();
        $time      = now(config('app.timezone'))->isoFormat((string) trans('config.date_time_js'));

        return new MailMessage()
            ->markdown('emails.security.few-backup-codes', [
                'user'      => $this->user,
                'count'     => $this->count,
                'ip'        => $ip,
                'host'      => $host,
                'userAgent' => $userAgent,
                'time'      => $time,
            ])
            ->subject($subject)
        ;
    }

    //    public function toNtfy(User $notifiable): Message
    //    {
    //        $settings = ReturnsSettings::getSettings('ntfy', 'user', $notifiable);
    //        $message  = new Message();
    //        $message->topic($settings['ntfy_topic']);
    //        $message->title((string) trans('email.mfa_few_backups_left_subject'));
    //        $message->body((string) trans('email.mfa_few_backups_left_slack', ['email' => $this->user->email, 'count' => $this->count]));
    //
    //        return $message;
    //    }

    /**
     * Format a low supply of unused multi-factor backup codes for pushover alert delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return PushoverMessage Pushover alert containing the account address and remaining count.
     */
    public function toPushover(User $notifiable): PushoverMessage
    {
        return PushoverMessage::create((string) trans('email.mfa_few_backups_left_slack', [
            'email' => $this->user->email,
            'count' => $this->count,
        ]))->title((string) trans('email.mfa_few_backups_left_subject'));
    }

    /**
     * Format a low supply of unused multi-factor backup codes for slack message delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return SlackMessage Slack message containing the account address and remaining count.
     */
    public function toSlack(User $notifiable): SlackMessage
    {
        $message = (string) trans('email.mfa_few_backups_left_slack', ['email' => $this->user->email, 'count' => $this->count]);

        return new SlackMessage()->content($message);
    }

    /**
     * Select the delivery channels for a low supply of unused multi-factor backup codes.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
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
