<?php

/*
 * DestroyedSingleTransactionGroup.php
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

namespace FireflyIII\Events\Model\TransactionGroup;

use FireflyIII\Events\Event;
use Illuminate\Queue\SerializesModels;

final class DestroyedSingleTransactionGroup extends Event
{
    use SerializesModels;

    /**
     * Capture the models and processing options associated with a deleted transaction group.
     *
     * Create a new event instance.
     *
     * @param TransactionGroupEventFlags $flags Switches for downstream work such as webhooks, recalculation, and batch processing.
     * @param TransactionGroupEventObjects $objects Deleted group and the related models collected for listeners.
     */
    public function __construct(
        public TransactionGroupEventFlags $flags,
        public TransactionGroupEventObjects $objects
    ) {}
}
