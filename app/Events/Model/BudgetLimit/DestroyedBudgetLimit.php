<?php

/*
 * DestroyedBudgetLimit.php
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

namespace FireflyIII\Events\Model\BudgetLimit;

use Carbon\Carbon;
use FireflyIII\Events\Event;
use FireflyIII\Models\Budget;
use FireflyIII\User;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

final class DestroyedBudgetLimit extends Event
{
    use SerializesModels;

    /**
     * Capture the identity and period of a removed budget limit without retaining the deleted limit model.
     *
     * @param User $user User on whose behalf the limit was removed.
     * @param Budget $budget Budget that contained the removed limit.
     * @param Carbon $start Start of the deleted limit's period.
     * @param Carbon $end End of the deleted limit's period.
     * @param bool $createWebhookMessages Whether listeners should generate webhook messages for the deletion.
     */
    public function __construct(
        public User $user,
        public Budget $budget,
        public Carbon $start,
        public Carbon $end,
        public bool $createWebhookMessages
    ) {
        Log::debug(sprintf('DestroyedBudgetLimit(#%d) Event', $budget->id));
    }
}
