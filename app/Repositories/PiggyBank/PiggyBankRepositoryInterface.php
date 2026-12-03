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
     * Increase the allocation on one linked account and dispatch a savings change event.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param Account $account Linked account whose allocation or available balance is being checked.
     * @param string $amount Decimal amount to add to this account’s allocation.
     * @param TransactionJournal|null $journal Journal associated with the savings change, or null for a manual change.
     *
     * @return bool True after saving the allocation and dispatching the event; this method does not return false.
     */
    public function addAmount(PiggyBank $piggyBank, Account $account, string $amount, ?TransactionJournal $journal = null): bool;

    /**
     * Apply a journal amount to the piggy bank using the journal’s transfer endpoints.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param string $amount Signed decimal change, where positive adds savings and negative removes savings.
     * @param TransactionJournal $journal Journal used to find the source or destination account.
     *
     * @return void No value; linked savings allocations may change.
     */
    public function addAmountToPiggyBank(PiggyBank $piggyBank, string $amount, TransactionJournal $journal): void;

    /**
     * Check the free account balance and, for a nonzero target, the remaining savings goal.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param Account $account Linked account whose allocation or available balance is being checked.
     * @param string $amount Proposed decimal addition in the piggy bank’s currency.
     *
     * @return bool True if the proposed addition does not exceed either applicable limit; false if it does.
     */
    public function canAddAmount(PiggyBank $piggyBank, Account $account, string $amount): bool;

    /**
     * Compare a proposed withdrawal with the amount saved on one account.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param Account $account Linked account whose allocation or available balance is being checked.
     * @param string $amount Decimal savings amount proposed for removal.
     *
     * @return bool True if the requested amount does not exceed the current allocation; false if it does.
     */
    public function canRemoveAmount(PiggyBank $piggyBank, Account $account, string $amount): bool;

    /**
     * Destroy piggy bank.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     *
     * @return bool True after deletion; no false result is produced.
     */
    public function destroy(PiggyBank $piggyBank): bool;

    /**
     * Delete piggy banks associated with accounts owned by the current user.
     *
     * @return void No value; matched piggy banks are deleted.
     */
    public function destroyAll(): void;

    /**
     * Look up a piggy bank by ID through the user’s accounts.
     *
     * @param int $piggyBankId Primary key of the piggy bank to find.
     *
     * @return PiggyBank|null Matching piggy bank, or null if not found on those accounts.
     */
    public function find(int $piggyBankId): ?PiggyBank;

    /**
     * Find by name or return NULL.
     *
     * @param string $name Full piggy bank name to match.
     *
     * @return PiggyBank|null Matching piggy bank, or null if the name is not found on those accounts.
     */
    public function findByName(string $name): ?PiggyBank;

    /**
     * Try the piggy bank ID first and then the name.
     *
     * @param int|null $piggyBankId Optional piggy bank ID to try first.
     * @param string|null $piggyBankName Optional name to try when the ID is absent or unmatched.
     *
     * @return PiggyBank|null Matching piggy bank, or null if neither lookup succeeds.
     */
    public function findPiggyBank(?int $piggyBankId, ?string $piggyBankName): ?PiggyBank;

    /**
     * Load piggy bank attachments with file availability and note text.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     *
     * @return Collection<int, \FireflyIII\Models\Attachment> Attachments belonging to the piggy bank with file_exists and notes_text populated.
     */
    public function getAttachments(PiggyBank $piggyBank): Collection;

    /**
     * Get current amount saved in piggy bank.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param Account|null $account Restrict to this linked account, or pass null to sum all accounts.
     *
     * @return string Decimal total of matching allocations, or '0' if none match.
     */
    public function getCurrentAmount(PiggyBank $piggyBank, ?Account $account = null): string;

    /**
     * Sum the stored primary-currency amounts on linked accounts.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param Account|null $account Restrict to this linked account, or pass null to sum all accounts.
     *
     * @return string Decimal primary-currency total; missing amounts contribute zero.
     */
    public function getCurrentPrimaryCurrencyAmount(PiggyBank $piggyBank, ?Account $account = null): string;

    /**
     * Get all events.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     *
     * @return Collection<int, \FireflyIII\Models\PiggyBankEvent> Savings events ordered by descending date, then ID.
     */
    public function getEvents(PiggyBank $piggyBank): Collection;

    /**
     * Get current amount saved in piggy bank.
     */

    /**
     * Used for connecting to a piggy bank.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param TransactionJournal $journal Journal whose source or destination account and currency determine the savings change.
     *
     * @return string Signed decimal change limited by the target and savings; '0' when there is no unambiguous matching account and currency.
     */
    public function getExactAmount(PiggyBank $piggyBank, TransactionJournal $journal): string;

    /**
     * Return note for piggy bank.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     *
     * @return string Note text, or an empty string when no note exists.
     */
    public function getNoteText(PiggyBank $piggyBank): string;

    /**
     * Return all piggy banks.
     *
     * @return Collection<int, PiggyBank> Piggy banks ordered by display position with object groups loaded.
     */
    public function getPiggyBanks(): Collection;

    /**
     * Also add amount in name.
     *
     * @return Collection<int, PiggyBank> Piggy bank models with their in-memory names suffixed by the saved amount.
     */
    public function getPiggyBanksWithAmount(): Collection;

    /**
     * Read the first legacy repetition only when the caller explicitly opts in.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param bool $overrule True to allow the legacy lookup despite its deprecation, false to reject it.
     *
     * @return PiggyBankRepetition|null First legacy repetition, or null if none exists; without opt-in the method throws.
     */
    public function getRepetition(PiggyBank $piggyBank, bool $overrule = false): ?PiggyBankRepetition;

    /**
     * Get for piggy account what is left to put in piggies.
     *
     * @param PiggyBank $piggyBank Piggy bank providing context for logging; allocations for all piggy banks are subtracted.
     * @param Account $account Linked account whose allocation or available balance is being checked.
     * @param Carbon $date Timestamp at which to measure the account’s balance.
     *
     * @return string Decimal balance left for savings after existing allocations, which may be negative.
     */
    public function leftOnAccount(PiggyBank $piggyBank, Account $account, Carbon $date): string;

    /**
     * Permanently remove deleted piggy bank rows associated with the current user’s accounts.
     *
     * @return void No value; matching deleted rows are purged.
     */
    public function purgeAll(): void;

    /**
     * Subtract savings from one linked account and dispatch a change event.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param Account $account Linked account whose allocation or available balance is being checked.
     * @param string $amount Decimal amount to subtract from the account’s allocation.
     * @param TransactionJournal|null $journal Journal associated with the savings change, or null for a manual change.
     *
     * @return bool True after saving the allocation and dispatching the event.
     */
    public function removeAmount(PiggyBank $piggyBank, Account $account, string $amount, ?TransactionJournal $journal = null): bool;

    /**
     * Subtract savings across linked accounts until the amount is covered or all allocations are exhausted.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param string $amount Total decimal amount to remove across accounts.
     *
     * @return void No value; the affected account allocations are saved.
     */
    public function removeAmountFromAll(PiggyBank $piggyBank, string $amount): void;

    /**
     * Clear the piggy bank’s object group memberships.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     *
     * @return PiggyBank Same piggy bank with its object group memberships cleared.
     */
    public function removeObjectGroup(PiggyBank $piggyBank): PiggyBank;

    /**
     * Delete the piggy bank’s savings event records.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     *
     * @return void No value; only the savings event history is deleted.
     */
    public function resetHistory(PiggyBank $piggyBank): void;

    /**
     * Reassign consecutive positions to the current piggy banks.
     *
     * @return void No value; each position is persisted.
     */
    public function resetOrder(): void;

    /**
     * Search for piggy banks.
     *
     * @param string $query Name substring to find, or an empty string to skip name filtering.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, PiggyBank> Up to the requested number of matching piggy banks.
     */
    public function searchPiggyBank(string $query, int $limit): Collection;

    /**
     * Set the saved amount on the legacy repetition subject to the target amount.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param string $amount Desired total savings, capped at the nonzero target amount.
     *
     * @return PiggyBank Piggy bank; an unavailable repetition cannot be updated and the legacy lookup may throw.
     */
    public function setCurrentAmount(PiggyBank $piggyBank, string $amount): PiggyBank;

    /**
     * Find or create a group by title and assign it to the piggy bank.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param string $objectGroupTitle Title of the object group to find or create.
     *
     * @return PiggyBank Piggy bank, with its group assignment replaced if a group resolved.
     */
    public function setObjectGroup(PiggyBank $piggyBank, string $objectGroupTitle): PiggyBank;

    /**
     * Set specific piggy bank to specific order.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param int $newOrder Requested display position for this piggy bank.
     *
     * @return bool True once the new position is stored.
     */
    public function setOrder(PiggyBank $piggyBank, int $newOrder): bool;

    /**
     * Store new piggy bank.
     *
     * @throws FireflyException
     *
     * @param array $data Piggy bank name, currency, target and start dates, target amount and linked account allocations.
     *
     * @return PiggyBank Persisted piggy bank.
     */
    public function store(array $data): PiggyBank;

    /**
     * Update existing piggy bank.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param array $data Changed goal fields and optional notes, order, accounts, and object group ID or title.
     *
     * @return PiggyBank Updated piggy bank.
     */
    public function update(PiggyBank $piggyBank, array $data): PiggyBank;

    /**
     * Replace or remove the piggy bank’s first note.
     *
     * @param PiggyBank $piggyBank Piggy bank whose savings or related records are being accessed.
     * @param string $note Replacement note text, or an empty string to delete the note.
     *
     * @return void No value; nonempty note text is saved and an empty note removes the stored note.
     */
    public function updateNote(PiggyBank $piggyBank, string $note): void;
}
