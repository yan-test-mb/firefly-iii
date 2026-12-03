<?php

/*
 * SubscriptionsAreOverdueForPayment.php
 * Copyright (c) 2026 james@firefly-iii.org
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

namespace FireflyIII\Events\Model\Subscription;

use FireflyIII\Events\Event;
use FireflyIII\User;
use Illuminate\Queue\SerializesModels;

final class SubscriptionsAreOverdueForPayment extends Event
{
    use SerializesModels;

    /**
     * Group a user's overdue subscriptions for a single payment reminder.
     *
     * @param User $user Owner of the overdue subscriptions.
     * @param array $overdue List of bill-and-dates entries, with expected and actual payment dates for each overdue subscription.
     */
    public function __construct(
        public User $user,
        public array $overdue
    ) {}
}
