<?php

/*
 * PiggyBankObserver.php
 * Copyright (c) 2023 james@firefly-iii.org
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

namespace FireflyIII\Handlers\Observer;

use FireflyIII\Handlers\ExchangeRate\ConversionParameters;
use FireflyIII\Handlers\ExchangeRate\ConvertsAmountToPrimaryAmount;
use FireflyIII\Models\Attachment;
use FireflyIII\Models\PiggyBank;
use FireflyIII\Repositories\Attachment\AttachmentRepositoryInterface;
use Illuminate\Support\Facades\Log;

/**
 * Class PiggyBankObserver
 */
final class PiggyBankObserver
{
    /**
     * Update the primary-currency target for a newly created piggy bank.
     *
     * @param PiggyBank $piggyBank New savings goal with its target amount.
     *
     * @return void No value; the converted target is saved when applicable.
     */
    public function created(PiggyBank $piggyBank): void
    {
        Log::debug('Observe "created" of a piggy bank.');
        $this->updatePrimaryCurrencyAmount($piggyBank);
    }

    /**
     * Delete a piggy bank's attachments, events, repetitions, and notes before removing it.
     *
     * Also delete related objects.
     *
     * @param PiggyBank $piggyBank Savings goal whose dependent records and files should be removed.
     *
     * @return void No value; its dependent records and attachments are deleted.
     */
    public function deleting(PiggyBank $piggyBank): void
    {
        Log::debug('Observe "deleting" of a piggy bank.');

        $repository = app(AttachmentRepositoryInterface::class);
        $repository->setUser($piggyBank->accounts()->first()->user);

        /** @var Attachment $attachment */
        foreach ($piggyBank->attachments()->get() as $attachment) {
            $repository->destroy($attachment);
        }

        $piggyBank->piggyBankEvents()->delete();
        $piggyBank->piggyBankRepetitions()->delete();

        $piggyBank->notes()->delete();
    }

    /**
     * Refresh the primary-currency target after a piggy bank changes.
     *
     * @param PiggyBank $piggyBank Updated savings goal and its current target amount.
     *
     * @return void No value; the converted target is refreshed when applicable.
     */
    public function updated(PiggyBank $piggyBank): void
    {
        Log::debug('Observe "updated" of a piggy bank.');
        $this->updatePrimaryCurrencyAmount($piggyBank);
    }

    private function updatePrimaryCurrencyAmount(PiggyBank $piggyBank): void
    {
        $group                      = $piggyBank->accounts()->first()?->user->userGroup;
        if (null === $group) {
            Log::debug(sprintf('No account(s) yet for piggy bank #%d.', $piggyBank->id));

            return;
        }

        $params                     = new ConversionParameters();
        $params->user               = $piggyBank->accounts()->first()->user;
        $params->model              = $piggyBank;
        $params->originalCurrency   = $piggyBank->transactionCurrency;
        $params->amountField        = 'target_amount';
        $params->primaryAmountField = 'native_target_amount';
        ConvertsAmountToPrimaryAmount::convert($params);
    }
}
