<?php

/*
 * NewAccessToken.php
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
use FireflyIII\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\SlackMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Pushover\PushoverMessage;

/**
 * Class RuleActionFailed
 */
final class RuleActionFailed extends Notification
{
    use Queueable;

    private string $groupLink;
    private string $groupTitle;
    private string $message;
    private string $ruleLink;
    private string $ruleTitle;

    /**
     * Capture the information used to report a rule action that could not be applied.
     *
     * @param array{string, string, string, string, string} $params In order: failure message, transaction group title and URL, then rule title and URL.
     */
    public function __construct(array $params)
    {
        [$mainMessage, $groupTitle, $groupLink, $ruleTitle, $ruleLink] = $params;
        $this->message                                                 = $mainMessage;
        $this->groupTitle                                              = $groupTitle;
        $this->groupLink                                               = $groupLink;
        $this->ruleTitle                                               = $ruleTitle;
        $this->ruleLink                                                = $ruleLink;
    }

    /**
     * Leave a rule action that could not be applied out of the array notification payload.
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

    //    public function toNtfy(User $notifiable): Message
    //    {
    //        $settings = ReturnsSettings::getSettings('ntfy', 'user', $notifiable);
    //        $message  = new Message();
    //        $message->topic($settings['ntfy_topic']);
    //        $message->body($this->message);
    //
    //        return $message;
    //    }

    /**
     * Format a rule action that could not be applied for pushover alert delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return PushoverMessage Pushover alert containing the failure message.
     */
    public function toPushover(User $notifiable): PushoverMessage
    {
        return PushoverMessage::create($this->message);
    }

    /**
     * Format a rule action that could not be applied for slack message delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return SlackMessage Slack message containing the failure message and links to the transaction group and rule.
     */
    public function toSlack(User $notifiable): SlackMessage
    {
        $groupTitle = $this->groupTitle;
        $groupLink  = $this->groupLink;
        $ruleTitle  = $this->ruleTitle;
        $ruleLink   = $this->ruleLink;

        return new SlackMessage()
            ->content($this->message)
            ->attachment(static function ($attachment) use ($groupTitle, $groupLink): void {
                $attachment->title((string) trans('rules.inspect_transaction', ['title' => $groupTitle]), $groupLink);
            })
            ->attachment(static function ($attachment) use ($ruleTitle, $ruleLink): void {
                $attachment->title((string) trans('rules.inspect_rule', ['title' => $ruleTitle]), $ruleLink);
            })
        ;
    }

    /**
     * Select the delivery channels for a rule action that could not be applied.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice whose preferences determine available channels.
     *
     * @return array<int, string> Available delivery channel names or classes with mail removed.
     */
    public function via(User $notifiable): array
    {
        $channels = ReturnsAvailableChannels::returnChannels('user', $notifiable);
        if (($key = array_search('mail', $channels, true)) !== false) {
            unset($channels[$key]);
        }

        return $channels;
    }
}
