<?php

/*
 * VersionCheckResult.php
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
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\SlackMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use NotificationChannels\Pushover\PushoverMessage;

/**
 * Class VersionCheckResult
 */
final class VersionCheckResult extends Notification
{
    use Queueable;

    /**
     * Capture the information used to report a Firefly III release check.
     *
     * @param string $message Version-check text to show to the instance owner.
     */
    public function __construct(
        private string $message
    ) {}

    /**
     * Leave a Firefly III release check out of the array notification payload.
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
     * Format a Firefly III release check for email delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice; message content does not read recipient fields.
     *
     * @return MailMessage Email containing the supplied version-check message.
     */
    public function toMail(OwnerNotifiable $notifiable): MailMessage
    {
        return new MailMessage()
            ->markdown('emails.new-version', ['message' => $this->message])
            ->subject((string) trans('email.new_version_email_subject'))
        ;
    }

    //    /**
    //     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
    //     */
    //    public function toNtfy(OwnerNotifiable $notifiable): Message
    //    {
    //        Log::debug('Now in toNtfy() for VersionCheckResult');
    //        $settings = ReturnsSettings::getSettings('ntfy', 'owner', null);
    //        $message  = new Message();
    //        $message->topic($settings['ntfy_topic']);
    //        $message->title((string) trans('email.new_version_email_subject'));
    //        $message->body($this->message);
    //
    //        return $message;
    //    }

    /**
     * Format a Firefly III release check for pushover alert delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice; message content does not read recipient fields.
     *
     * @return PushoverMessage Pushover alert containing the supplied version-check message.
     */
    public function toPushover(OwnerNotifiable $notifiable): PushoverMessage
    {
        Log::debug('Now in toPushover() for VersionCheckResult');

        return PushoverMessage::create($this->message)->title((string) trans('email.new_version_email_subject'));
    }

    /**
     * Format a Firefly III release check for slack message delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param OwnerNotifiable $notifiable Instance owner receiving the notice; message content does not read recipient fields.
     *
     * @return SlackMessage Slack message containing the version-check message and a link to the release list.
     */
    public function toSlack(OwnerNotifiable $notifiable): SlackMessage
    {
        return new SlackMessage()
            ->content($this->message)
            ->attachment(static function ($attachment): void {
                $attachment->title('Firefly III @ GitHub', 'https://github.com/firefly-iii/firefly-iii/releases');
            })
        ;
    }

    /**
     * Select the delivery channels for a Firefly III release check.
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
