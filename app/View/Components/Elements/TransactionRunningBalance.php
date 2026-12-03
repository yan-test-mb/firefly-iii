<?php

/*
 * TransactionRunningBalance.php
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

namespace FireflyIII\View\Components\Elements;

use FireflyIII\Models\Account;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

final class TransactionRunningBalance extends Component
{
    public bool $balanceDirty;
    public array $currency;
    public array $foreign;
    public array $source;
    public array $destination;
    public string $type;
    public ?Account $account;

    /**
     * Create a new component instance.
     *
     * @param bool|null $balanceDirty True when the stored running balances may be wrong and should not be shown; null is treated as false.
     * @param array $source Source account of the transaction, as an array with keys id, type and balance_after.
     * @param array $destination Destination account of the transaction, as an array with keys id, type and balance_after.
     * @param array $currency Transaction currency, as an array with keys symbol and decimal_places.
     * @param array $foreign Foreign currency, as an array with keys id, symbol and decimal_places; id is null when there is none.
     * @param string $type Transaction type name, such as "Deposit" or "Withdrawal".
     * @param Account|null $account Account whose page is showing the transaction, used to pick which balance to show; null outside an account page.
     */
    public function __construct(
        ?bool $balanceDirty,
        array $source,
        array $destination,
        array $currency,
        array $foreign,
        string $type,
        ?Account $account
    ) {
        $this->balanceDirty = $balanceDirty ?? false;
        $this->currency     = $currency;
        $this->foreign      = $foreign;
        $this->type         = $type;
        $this->source       = $source;
        $this->destination  = $destination;
        $this->account      = $account;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View The components/elements/transaction-running-balance.blade.php view that renders this component.
     */
    #[Override]
    public function render(): View
    {
        return view('components.elements.transaction-running-balance');
    }
}
