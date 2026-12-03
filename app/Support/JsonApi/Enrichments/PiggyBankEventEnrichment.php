<?php

/*
 * PiggyBankEventEnrichment.php
 * Copyright (c) 2025 james@firefly-iii.org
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

namespace FireflyIII\Support\JsonApi\Enrichments;

use FireflyIII\Models\AccountMeta;
use FireflyIII\Models\PiggyBankEvent;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\UserGroup;
use FireflyIII\Support\Facades\Amount;
use FireflyIII\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Override;

final class PiggyBankEventEnrichment implements EnrichmentInterface
{
    private array $accountCurrencies = [];
    private array $accountIds        = [];
    private Collection $collection;
    private array $currencies        = [];
    private array $groupIds          = [];
    private array $ids               = [];
    private array $journalIds        = [];
    private array $piggyBankIds      = [];

    // private bool       $convertToPrimary  = false;
    // private TransactionCurrency $primaryCurrency;

    /**
     * Creates the enrichment; nothing is set up.
     *
     */
    public function __construct()
    {
        // $this->convertToPrimary = Amount::convertToPrimary();
        // $this->primaryCurrency  = Amount::getPrimaryCurrency();
    }

    /**
     * Adds currency and the IDs of the linked transaction group and journal to each of the given piggy bank events.
     *
     * @param Collection<int, PiggyBankEvent> $collection The piggy bank events to enrich.
     *
     * @return Collection<int, PiggyBankEvent> The same piggy bank events, with the collected data added.
     */
    #[Override]
    public function enrich(Collection $collection): Collection
    {
        $this->collection = $collection;
        $this->collectIds();
        $this->appendCollectedData();

        return $this->collection;
    }

    /**
     * Adds currency and the IDs of the linked transaction group and journal to a single piggy bank event.
     *
     * @param array|Model $model The piggy bank event to enrich, as a model or array.
     *
     * @return array|Model The same piggy bank event, with the collected data added.
     */
    #[Override]
    public function enrichSingle(array|Model $model): array|Model
    {
        Log::debug(__METHOD__);
        $collection = new Collection()->push($model);
        $collection = $this->enrich($collection);

        return $collection->first();
    }

    /**
     * Sets the user, and that user's financial administration, whose data is used for the enrichment.
     *
     * @param User $user The user who owns the piggy bank events.
     *
     * @return void Nothing is returned.
     */
    #[Override]
    public function setUser(User $user): void
    {
        $this->setUserGroup($user->userGroup);
    }

    /**
     * Sets the financial administration whose data is used for the enrichment.
     *
     * @param UserGroup $userGroup The financial administration that holds the piggy bank events.
     *
     * @return void Nothing is returned.
     */
    #[Override]
    public function setUserGroup(UserGroup $userGroup): void {}

    private function appendCollectedData(): void
    {
        $this->collection = $this->collection->map(function (PiggyBankEvent $item): PiggyBankEvent {
            $id         = (int) $item->id;
            $piggyId    = (int) $item->piggy_bank_id;
            $journalId  = (int) $item->transaction_journal_id;
            $currency   = null;
            if (array_key_exists($piggyId, $this->accountIds)) {
                $accountId = $this->accountIds[$piggyId];
                if (array_key_exists($accountId, $this->accountCurrencies)) {
                    $currency = $this->accountCurrencies[$accountId];
                }
            }
            $meta       = [
                'transaction_group_id' => array_key_exists($journalId, $this->groupIds) ? (string) $this->groupIds[$journalId] : null,
                'currency'             => $currency,
            ];
            $item->meta = $meta;

            return $item;
        });
    }

    private function collectIds(): void
    {
        /** @var PiggyBankEvent $event */
        foreach ($this->collection as $event) {
            $this->ids[]                          = (int) $event->id;
            $this->journalIds[(int) $event->id]   = (int) $event->transaction_journal_id;
            $this->piggyBankIds[(int) $event->id] = (int) $event->piggy_bank_id;
        }
        $this->ids = array_unique($this->ids);
        // collect groups with journal info.
        $set       = TransactionJournal::query()->whereIn('id', $this->journalIds)->get(['id', 'transaction_group_id']);

        /** @var TransactionJournal $item */
        foreach ($set as $item) {
            $this->groupIds[(int) $item->id] = (int) $item->transaction_group_id;
        }

        // collect account info.
        $set       = DB::table('account_piggy_bank')->whereIn('piggy_bank_id', $this->piggyBankIds)->get(['piggy_bank_id', 'account_id']);
        foreach ($set as $item) {
            $id = (int) $item->piggy_bank_id;
            if (!array_key_exists($id, $this->accountIds)) {
                $this->accountIds[$id] = (int) $item->account_id;
            }
        }

        // get account currency preference for ALL.
        $set       = AccountMeta::query()->whereIn('account_id', array_values($this->accountIds))->where('name', 'currency_id')->get();

        /** @var AccountMeta $item */
        foreach ($set as $item) {
            $accountId                           = (int) $item->account_id;
            $currencyId                          = (int) $item->data;
            if (!array_key_exists($currencyId, $this->currencies)) {
                $this->currencies[$currencyId] = Amount::getTransactionCurrencyById($currencyId);
            }
            $this->accountCurrencies[$accountId] = $this->currencies[$currencyId];
        }
    }
}
