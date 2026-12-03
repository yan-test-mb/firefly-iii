<?php

/*
 * Amount.php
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

namespace FireflyIII\View\Components\Generic;

use FireflyIII\Models\Account;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

final class Amount extends Component
{
    /**
     * Create a new component instance.
     *
     * @param Account $account Account whose list shows the transaction.
     * @param array $transaction Transaction from the group collector, with keys such as transaction_type_type, amount, currency_symbol, foreign_amount and pc_amount.
     */
    public function __construct(
        public Account $account,
        public array $transaction
    ) {}

    /**
     * Get the view / contents that represent the component.
     *
     * @return View The components/generic/amount.blade.php view that renders this component.
     */
    #[Override]
    public function render(): View
    {
        return view('components.generic.amount');
    }
}
