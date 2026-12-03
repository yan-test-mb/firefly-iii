<?php

/*
 * Subscriptions.php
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

namespace FireflyIII\View\Components\Lists;

use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

final class Subscriptions extends Component
{
    public array $bills;
    public array $sums;
    public array $totals;
    public Carbon $today;

    /**
     * Create a new component instance.
     *
     * @param array $bills Subscriptions grouped by object group order; each group has a bills list with pay dates, paid dates and rules.
     * @param array $sums Per-currency amount sums keyed by object group order.
     * @param array $totals Per-currency amount totals over all subscriptions.
     * @param Carbon $today Current date, used to show which payments are due.
     */
    public function __construct(array $bills, array $sums, array $totals, Carbon $today)
    {
        $this->bills  = $bills;
        $this->sums   = $sums;
        $this->totals = $totals;
        $this->today  = $today;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View The components/lists/subscriptions.blade.php view that renders this component.
     */
    #[Override]
    public function render(): View
    {
        return view('components.lists.subscriptions');
    }
}
