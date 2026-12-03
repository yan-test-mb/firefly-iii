<?php

/*
 * DestroyedCurrencyExchangeRate.php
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

namespace FireflyIII\Events\Model\CurrencyExchangeRate;

use Carbon\Carbon;
use FireflyIII\Events\Event;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Models\UserGroup;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

final class DestroyedCurrencyExchangeRate extends Event
{
    use SerializesModels;

    /**
     * Identify an exchange rate after its deletion, without retaining the deleted model.
     *
     * @param TransactionCurrency $from Source currency of the deleted rate.
     * @param TransactionCurrency $to Target currency of the deleted rate.
     * @param UserGroup $userGroup User group that owned the rate.
     * @param Carbon $date Date on which the deleted rate applied.
     */
    public function __construct(
        public TransactionCurrency $from,
        public TransactionCurrency $to,
        public UserGroup $userGroup,
        public Carbon $date
    ) {
        Log::debug(sprintf('DestroyedCurrencyExchangeRate(%s, %s) Event', $from->code, $to->code));
    }
}
