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
use FireflyIII\Models\AutoBudget;
use Illuminate\Support\Facades\Log;

final class AutoBudgetObserver
{
    /**
     * Update the primary-currency amount after an automatic budget is created.
     *
     * @param AutoBudget $autoBudget New automatic budget and its configured amount.
     *
     * @return void No value; the converted automatic budget amount is saved when applicable.
     */
    public function created(AutoBudget $autoBudget): void
    {
        Log::debug('Observe "created" of an auto budget.');
        $this->updatePrimaryCurrencyAmount($autoBudget);
    }

    /**
     * Refresh the primary-currency amount when an automatic budget changes.
     *
     * @param AutoBudget $autoBudget Updated automatic budget and its current configured amount.
     *
     * @return void No value; the stored converted amount is refreshed when applicable.
     */
    public function updated(AutoBudget $autoBudget): void
    {
        Log::debug('Observe "updated" of an auto budget.');
        $this->updatePrimaryCurrencyAmount($autoBudget);
    }

    private function updatePrimaryCurrencyAmount(AutoBudget $autoBudget): void
    {
        $params                     = new ConversionParameters();
        $params->user               = $autoBudget->budget->user;
        $params->model              = $autoBudget;
        $params->originalCurrency   = $autoBudget->transactionCurrency;
        $params->amountField        = 'amount';
        $params->primaryAmountField = 'native_amount';
        ConvertsAmountToPrimaryAmount::convert($params);
    }
}
