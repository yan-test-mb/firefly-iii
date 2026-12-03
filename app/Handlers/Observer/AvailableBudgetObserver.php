<?php

/*
 * AutoBudgetObserver.php
 * Copyright (c) 2024 james@firefly-iii.org.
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
 * along with this program.  If not, see https://www.gnu.org/licenses/.
 */

declare(strict_types=1);

namespace FireflyIII\Handlers\Observer;

use FireflyIII\Handlers\ExchangeRate\ConversionParameters;
use FireflyIII\Handlers\ExchangeRate\ConvertsAmountToPrimaryAmount;
use FireflyIII\Models\AvailableBudget;

final class AvailableBudgetObserver
{
    /**
     * Update the primary-currency amount for a newly available budget.
     *
     * @param AvailableBudget $availableBudget New available-budget record for the budget period.
     *
     * @return void No value; the converted available amount is saved when applicable.
     */
    public function created(AvailableBudget $availableBudget): void
    {
        $this->updatePrimaryCurrencyAmount($availableBudget);
    }

    /**
     * Refresh the primary-currency amount when an available budget changes.
     *
     * @param AvailableBudget $availableBudget Updated available-budget record for the budget period.
     *
     * @return void No value; the converted available amount is refreshed when applicable.
     */
    public function updated(AvailableBudget $availableBudget): void
    {
        $this->updatePrimaryCurrencyAmount($availableBudget);
    }

    private function updatePrimaryCurrencyAmount(AvailableBudget $availableBudget): void
    {
        $params                     = new ConversionParameters();
        $params->user               = $availableBudget->user;
        $params->model              = $availableBudget;
        $params->originalCurrency   = $availableBudget->transactionCurrency;
        $params->amountField        = 'amount';
        $params->primaryAmountField = 'native_amount';
        ConvertsAmountToPrimaryAmount::convert($params);
    }
}
