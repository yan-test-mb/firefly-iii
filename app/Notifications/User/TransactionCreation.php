<?php

/*
 * TransactionCreation.php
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
 * Class TransactionCreation
 */
final class TransactionCreation extends Notification
{
    use Queueable;

    /**
     * Capture the information used to report newly created transaction groups.
     *
     * @param list<array<string, mixed>> $collection Transformed transaction groups, including the transactions rendered in the report.
     */
    public function __construct(
        private array $collection
    ) {}

    /**
     * Leave newly created transaction groups out of the array notification payload.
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
     * Format newly created transaction groups for email delivery.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice; message content does not read recipient fields.
     *
     * @return MailMessage Email containing the transformed transaction groups and a subject based on their count.
     */
    public function toMail(User $notifiable): MailMessage
    {
        return new MailMessage()
            ->markdown('emails.report-new-journals', ['transformed' => $this->collection])
            ->subject(trans_choice('email.new_journals_subject', count($this->collection)))
        ;
    }

    /**
     * Select the delivery channels for newly created transaction groups.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @param User $notifiable User receiving the notice for whom channels are selected; this method does not inspect recipient fields.
     *
     * @return list<string> The mail channel only.
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }
}
