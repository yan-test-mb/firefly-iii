<?php

/**
 * PiggyBankRepositoryInterface.php
 * Copyright (c) 2019 james@firefly-iii.org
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

namespace FireflyIII\Repositories\PiggyBank;

use Carbon\Carbon;
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\Account;
use FireflyIII\Models\PiggyBank;
use FireflyIII\Models\PiggyBankRepetition;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface PiggyBankRepositoryInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface PiggyBankRepositoryInterface
{
    /**
     * Add amount.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param Account $account Account.
     * @param string $amount Amount.
     * @param TransactionJournal|null $journal Journal.
     *
     * @return bool True on success, false otherwise.
     */
    public function addAmount(PiggyBank $piggyBank, Account $account, string $amount, ?TransactionJournal $journal = null): bool;

    /**
     * Add amount to piggy bank.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param string $amount Amount.
     * @param TransactionJournal $journal Journal.
     *
     * @return void Nothing is returned.
     */
    public function addAmountToPiggyBank(PiggyBank $piggyBank, string $amount, TransactionJournal $journal): void;

    /**
     * Can add amount.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param Account $account Account.
     * @param string $amount Amount.
     *
     * @return bool True if "can add amount" applies, false otherwise.
     */
    public function canAddAmount(PiggyBank $piggyBank, Account $account, string $amount): bool;

    /**
     * Can remove amount.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param Account $account Account.
     * @param string $amount Amount.
     *
     * @return bool True if "can remove amount" applies, false otherwise.
     */
    public function canRemoveAmount(PiggyBank $piggyBank, Account $account, string $amount): bool;

    /**
     * Destroy piggy bank.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroy(PiggyBank $piggyBank): bool;

    /**
     * Destroy all.
     *
     * @return void Nothing is returned.
     */
    public function destroyAll(): void;

    /**
     * Find.
     *
     * @param int $piggyBankId Piggy bank ID.
     *
     * @return PiggyBank|null The resulting PiggyBank, or null when there is none.
     */
    public function find(int $piggyBankId): ?PiggyBank;

    /**
     * Find by name or return NULL.
     *
     * @param string $name Name.
     *
     * @return PiggyBank|null The PiggyBank by name, or null when there is none.
     */
    public function findByName(string $name): ?PiggyBank;

    /**
     * Find piggy bank.
     *
     * @param int|null $piggyBankId Piggy bank ID.
     * @param string|null $piggyBankName Piggy bank name.
     *
     * @return PiggyBank|null The piggy bank, or null when there is none.
     */
    public function findPiggyBank(?int $piggyBankId, ?string $piggyBankName): ?PiggyBank;

    /**
     * Get attachments.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     *
     * @return Collection The attachments.
     */
    public function getAttachments(PiggyBank $piggyBank): Collection;

    /**
     * Get current amount saved in piggy bank.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param Account|null $account Account.
     *
     * @return string The current amount.
     */
    public function getCurrentAmount(PiggyBank $piggyBank, ?Account $account = null): string;

    /**
     * Get current primary currency amount.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param Account|null $account Account.
     *
     * @return string The current primary currency amount.
     */
    public function getCurrentPrimaryCurrencyAmount(PiggyBank $piggyBank, ?Account $account = null): string;

    /**
     * Get all events.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     *
     * @return Collection The events.
     */
    public function getEvents(PiggyBank $piggyBank): Collection;

    /**
     * Get current amount saved in piggy bank.
     */

    /**
     * Used for connecting to a piggy bank.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param TransactionJournal $journal Journal.
     *
     * @return string The exact amount.
     */
    public function getExactAmount(PiggyBank $piggyBank, TransactionJournal $journal): string;

    /**
     * Return note for piggy bank.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     *
     * @return string The note text.
     */
    public function getNoteText(PiggyBank $piggyBank): string;

    /**
     * Return all piggy banks.
     *
     * @return Collection The piggy banks.
     */
    public function getPiggyBanks(): Collection;

    /**
     * Also add amount in name.
     *
     * @return Collection The piggy banks with amount.
     */
    public function getPiggyBanksWithAmount(): Collection;

    /**
     * Get repetition.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param bool $overrule Overrule.
     *
     * @return PiggyBankRepetition|null The repetition, or null when there is none.
     */
    public function getRepetition(PiggyBank $piggyBank, bool $overrule = false): ?PiggyBankRepetition;

    /**
     * Get for piggy account what is left to put in piggies.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param Account $account Account.
     * @param Carbon $date Date.
     *
     * @return string The resulting string.
     */
    public function leftOnAccount(PiggyBank $piggyBank, Account $account, Carbon $date): string;

    /**
     * Purge all.
     *
     * @return void Nothing is returned.
     */
    public function purgeAll(): void;

    /**
     * Remove amount.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param Account $account Account.
     * @param string $amount Amount.
     * @param TransactionJournal|null $journal Journal.
     *
     * @return bool True on success, false otherwise.
     */
    public function removeAmount(PiggyBank $piggyBank, Account $account, string $amount, ?TransactionJournal $journal = null): bool;

    /**
     * Remove amount from all.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param string $amount Amount.
     *
     * @return void Nothing is returned.
     */
    public function removeAmountFromAll(PiggyBank $piggyBank, string $amount): void;

    /**
     * Remove object group.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     *
     * @return PiggyBank The resulting PiggyBank.
     */
    public function removeObjectGroup(PiggyBank $piggyBank): PiggyBank;

    /**
     * Reset history.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     *
     * @return void Nothing is returned.
     */
    public function resetHistory(PiggyBank $piggyBank): void;

    /**
     * Reset order.
     *
     * @return void Nothing is returned.
     */
    public function resetOrder(): void;

    /**
     * Search for piggy banks.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The piggy bank.
     */
    public function searchPiggyBank(string $query, int $limit): Collection;

    /**
     * Set current amount.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param string $amount Amount.
     *
     * @return PiggyBank The resulting PiggyBank.
     */
    public function setCurrentAmount(PiggyBank $piggyBank, string $amount): PiggyBank;

    /**
     * Set object group.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param string $objectGroupTitle Object group title.
     *
     * @return PiggyBank The resulting PiggyBank.
     */
    public function setObjectGroup(PiggyBank $piggyBank, string $objectGroupTitle): PiggyBank;

    /**
     * Set specific piggy bank to specific order.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param int $newOrder New order.
     *
     * @return bool True on success, false otherwise.
     */
    public function setOrder(PiggyBank $piggyBank, int $newOrder): bool;

    /**
     * Store new piggy bank.
     *
     * @throws FireflyException
     *
     * @param array $data Data.
     *
     * @return PiggyBank The resulting PiggyBank.
     */
    public function store(array $data): PiggyBank;

    /**
     * Update existing piggy bank.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param array $data Data.
     *
     * @return PiggyBank The resulting PiggyBank.
     */
    public function update(PiggyBank $piggyBank, array $data): PiggyBank;

    /**
     * Update note.
     *
     * @param PiggyBank $piggyBank Piggy bank.
     * @param string $note Note.
     *
     * @return void Nothing is returned.
     */
    public function updateNote(PiggyBank $piggyBank, string $note): void;
}
