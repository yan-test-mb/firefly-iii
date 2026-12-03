<?php

/*
 * PiggyBanks.php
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

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

final class PiggyBanks extends Component
{
    /**
     * Create a new component instance.
     */
    public array $piggyBanks;

    /**
     * Creates the piggy bank list component.
     *
     * @param array $piggyBanks Piggy banks grouped by object group order; each group has a piggy_banks list and per-currency sums.
     */
    public function __construct(array $piggyBanks)
    {
        $this->piggyBanks = $piggyBanks;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View The components/lists/piggy-banks.blade.php view that renders this component.
     */
    #[Override]
    public function render(): View
    {
        return view('components.lists.piggy-banks');
    }
}
