<?php

/*
 * TransactionGroupRequestsAuditLogEntry.php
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;

final class TransactionGroupRequestsAuditLogEntry extends Event
{
    use SerializesModels;

    /**
     * Request an audit record for a change to a transaction group or journal.
     *
     * @param Model $changer User or rule responsible for the change.
     * @param Model $auditable Transaction group or journal affected by the change.
     * @param string $field Audit action key identifying the operation, such as update_notes.
     * @param mixed $before Previous value or null if the action has no applicable previous value.
     * @param mixed $after New value or null if the action has no applicable new value.
     */
    public function __construct(
        public Model $changer,
        public Model $auditable,
        public string $field,
        public mixed $before,
        public mixed $after
    ) {}
}
