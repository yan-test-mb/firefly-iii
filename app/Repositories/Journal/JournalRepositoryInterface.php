<?php

/**
 * JournalRepositoryInterface.php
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

namespace FireflyIII\Repositories\Journal;

use Carbon\Carbon;
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\Account;
use FireflyIII\Models\TransactionGroup;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\TransactionJournalLink;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface JournalRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface JournalRepositoryInterface
{
    /**
     * Count by description.
     *
     * @param string $value Value.
     * @param bool $includeDeleted Include deleted.
     *
     * @return int The resulting int.
     */
    public function countByDescription(string $value, bool $includeDeleted): int;

    /**
     * Count by meta.
     *
     * @param string $field Field.
     * @param string $value Value.
     * @param bool $includeDeleted Include deleted.
     *
     * @return int The resulting int.
     */
    public function countByMeta(string $field, string $value, bool $includeDeleted): int;

    /**
     * Count by notes.
     *
     * @param string $value Value.
     * @param bool $includeDeleted Include deleted.
     *
     * @return int The resulting int.
     */
    public function countByNotes(string $value, bool $includeDeleted): int;

    /**
     * Deletes a transaction group.
     *
     * @param TransactionGroup $transactionGroup Transaction group.
     *
     * @return void Nothing is returned.
     */
    public function destroyGroup(TransactionGroup $transactionGroup): void;

    /**
     * Deletes a journal.
     *
     * @param TransactionJournal $journal Journal.
     *
     * @return void Nothing is returned.
     */
    public function destroyJournal(TransactionJournal $journal): void;

    /**
     * Find a specific journal.
     *
     * @param int $journalId Journal ID.
     *
     * @return TransactionJournal|null The resulting TransactionJournal, or null when there is none.
     */
    public function find(int $journalId): ?TransactionJournal;

    /**
     * Find by type.
     *
     * @param array $types Types.
     *
     * @return Collection The Collection by type.
     */
    public function findByType(array $types): Collection;

    /**
     * Get users very first transaction journal.
     *
     * @return TransactionJournal|null The TransactionJournal null, or null when there is none.
     */
    public function firstNull(): ?TransactionJournal;

    /**
     * Get all uncompleted journals.
     *
     * @return Collection The Collection all uncompleted journals.
     */
    public function getAllUncompletedJournals(): Collection;

    /**
     * Returns the destination account of the journal.
     *
     * @throws FireflyException
     *
     * @param TransactionJournal $journal Journal.
     *
     * @return Account The destination account.
     */
    public function getDestinationAccount(TransactionJournal $journal): Account;

    /**
     * Return total amount of journal. Is always positive.
     *
     * @param TransactionJournal $journal Journal.
     *
     * @return string The journal total.
     */
    public function getJournalTotal(TransactionJournal $journal): string;

    /**
     * Get last.
     *
     * @return TransactionJournal|null The last, or null when there is none.
     */
    public function getLast(): ?TransactionJournal;

    /**
     * Get link note text.
     *
     * @param TransactionJournalLink $link Link.
     *
     * @return string The link note text.
     */
    public function getLinkNoteText(TransactionJournalLink $link): string;

    /**
     * Return Carbon value of a meta field (or NULL).
     *
     * @param int $journalId Journal ID.
     * @param string $field Field.
     *
     * @return Carbon|null The meta date by ID, or null when there is none.
     */
    public function getMetaDateById(int $journalId, string $field): ?Carbon;

    /**
     * Returns the source account of the journal.
     *
     * @throws FireflyException
     *
     * @param TransactionJournal $journal Journal.
     *
     * @return Account The source account.
     */
    public function getSourceAccount(TransactionJournal $journal): Account;

    /**
     * Get uncompleted journals.
     *
     * @return Collection The uncompleted journals.
     */
    public function getUncompletedJournals(): Collection;

    /**
     * Mark as completed.
     *
     * @param Collection $set Set.
     *
     * @return void Nothing is returned.
     */
    public function markAsCompleted(Collection $set): void;

    /**
     * TODO Maybe to account repository? Do this wen reconcile is API only.
     *
     * @param int $journalId Journal ID.
     *
     * @return void Nothing is returned.
     */
    public function reconcileById(int $journalId): void;

    /**
     * Search in journal descriptions.
     *
     * @param string $search Search.
     * @param int $limit Limit.
     *
     * @return Collection The journal descriptions.
     */
    public function searchJournalDescriptions(string $search, int $limit): Collection;

    /**
     * TODO Maybe to account repository? Do this wen reconcile is API only.
     *
     * @param int $journalId Journal ID.
     *
     * @return void Nothing is returned.
     */
    public function unreconcileById(int $journalId): void;

    /**
     * Update budget for a journal.
     *
     * @param TransactionJournal $journal Journal.
     * @param int $budgetId Budget ID.
     *
     * @return TransactionJournal The resulting TransactionJournal.
     */
    public function updateBudget(TransactionJournal $journal, int $budgetId): TransactionJournal;

    /**
     * Update category for a journal.
     *
     * @param TransactionJournal $journal Journal.
     * @param string $category Category.
     *
     * @return TransactionJournal The resulting TransactionJournal.
     */
    public function updateCategory(TransactionJournal $journal, string $category): TransactionJournal;

    /**
     * Update tag(s) for a journal.
     *
     * @param TransactionJournal $journal Journal.
     * @param array $tags Tags.
     *
     * @return TransactionJournal The resulting TransactionJournal.
     */
    public function updateTags(TransactionJournal $journal, array $tags): TransactionJournal;
}
