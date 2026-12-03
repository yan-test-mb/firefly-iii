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
     * Count the user’s journals whose description equals the supplied text.
     *
     * @param string $value Full journal description to match.
     * @param bool $includeDeleted True to include soft-deleted records; false to consider only non-deleted records.
     *
     * @return int Number of journals with that description.
     */
    public function countByDescription(string $value, bool $includeDeleted): int;

    /**
     * Count matching metadata rows on the user’s journals.
     *
     * @param string $field Stored journal metadata key to match.
     * @param string $value Metadata string to encode and match.
     * @param bool $includeDeleted True to include soft-deleted records; false to consider only non-deleted records.
     *
     * @return int Number of journal metadata rows matching the key and JSON-encoded value.
     */
    public function countByMeta(string $field, string $value, bool $includeDeleted): int;

    /**
     * Count notes on the user’s journals containing the supplied text.
     *
     * @param string $value Substring to match within journal notes.
     * @param bool $includeDeleted True to include soft-deleted records; false to consider only non-deleted records.
     *
     * @return int Number of matching journal notes.
     */
    public function countByNotes(string $value, bool $includeDeleted): int;

    /**
     * Deletes a transaction group.
     *
     * @param TransactionGroup $transactionGroup Group whose journals and group record are to be removed.
     *
     * @return void No value; deletion is delegated to the group service.
     */
    public function destroyGroup(TransactionGroup $transactionGroup): void;

    /**
     * Deletes a journal.
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     *
     * @return void No value; deletion is delegated to the journal service.
     */
    public function destroyJournal(TransactionJournal $journal): void;

    /**
     * Find a specific journal.
     *
     * @param int $journalId Primary key of the journal, not a transaction group or leg ID.
     *
     * @return TransactionJournal|null Matching journal, or null when not found.
     */
    public function find(int $journalId): ?TransactionJournal;

    /**
     * List the current user’s journals of the requested transaction types.
     *
     * @param array<string> $types Stored transaction type names such as Withdrawal, Deposit or Transfer.
     *
     * @return Collection<int, TransactionJournal> Journals matching the requested type names.
     */
    public function findByType(array $types): Collection;

    /**
     * Get users very first transaction journal.
     *
     * @return TransactionJournal|null Earliest journal by date, or null when the user has no journals.
     */
    public function firstNull(): ?TransactionJournal;

    /**
     * Find incomplete journals for the current administration, or across all administrations when unscoped.
     *
     * @return Collection<int, TransactionJournal> Journals whose completed flag is false.
     */
    public function getAllUncompletedJournals(): Collection;

    /**
     * Returns the destination account of the journal.
     *
     * @throws FireflyException
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     *
     * @return Account Destination account; missing legs or accounts cause an exception.
     */
    public function getDestinationAccount(TransactionJournal $journal): Account;

    /**
     * Return total amount of journal. Is always positive.
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     *
     * @return string Total incoming amount as a decimal string.
     */
    public function getJournalTotal(TransactionJournal $journal): string;

    /**
     * Find the latest dated journal for the current user.
     *
     * @return TransactionJournal|null Latest journal by date, or null when the user has no journals.
     */
    public function getLast(): ?TransactionJournal;

    /**
     * Read the note attached to a journal link.
     *
     * @param TransactionJournalLink $link Journal-to-journal link whose note is being read.
     *
     * @return string Stored note text or an empty string when the link has no note.
     */
    public function getLinkNoteText(TransactionJournalLink $link): string;

    /**
     * Return Carbon value of a meta field (or NULL).
     *
     * @param int $journalId Primary key of the journal, not a transaction group or leg ID.
     * @param string $field Stored journal metadata key to match.
     *
     * @return Carbon|null Metadata date, or null when no matching journal metadata row exists.
     */
    public function getMetaDateById(int $journalId, string $field): ?Carbon;

    /**
     * Returns the source account of the journal.
     *
     * @throws FireflyException
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     *
     * @return Account Source account; missing legs or accounts cause an exception.
     */
    public function getSourceAccount(TransactionJournal $journal): Account;

    /**
     * Find journals still marked incomplete in the current administration.
     *
     * @return Collection<int, TransactionJournal> Administration’s journals whose completed flag is false.
     */
    public function getUncompletedJournals(): Collection;

    /**
     * Set the completed flag in bulk for the supplied journals.
     *
     * @param Collection $set Collection of journal records with the IDs to mark complete.
     *
     * @return void No value; selected journal records are updated.
     */
    public function markAsCompleted(Collection $set): void;

    /**
     * TODO Maybe to account repository? Do this wen reconcile is API only.
     *
     * @param int $journalId Primary key of the journal, not a transaction group or leg ID.
     *
     * @return void No value; missing or inaccessible journals are left unchanged.
     */
    public function reconcileById(int $journalId): void;

    /**
     * Search in journal descriptions.
     *
     * @param string $search Description substring, or an empty string to leave descriptions unfiltered.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, TransactionJournal> Up to the requested number of matching journals, ordered by descending date and ID.
     */
    public function searchJournalDescriptions(string $search, int $limit): Collection;

    /**
     * TODO Maybe to account repository? Do this wen reconcile is API only.
     *
     * @param int $journalId Primary key of the journal, not a transaction group or leg ID.
     *
     * @return void No value; missing or inaccessible journals are left unchanged.
     */
    public function unreconcileById(int $journalId): void;

    /**
     * Update budget for a journal.
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     * @param int $budgetId ID of the budget to assign.
     *
     * @return TransactionJournal Refreshed journal after the budget update.
     */
    public function updateBudget(TransactionJournal $journal, int $budgetId): TransactionJournal;

    /**
     * Update category for a journal.
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     * @param string $category Name of the category to assign.
     *
     * @return TransactionJournal Refreshed journal after the category update.
     */
    public function updateCategory(TransactionJournal $journal, string $category): TransactionJournal;

    /**
     * Update tag(s) for a journal.
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     * @param array<string> $tags Names of the tags to assign.
     *
     * @return TransactionJournal Refreshed journal after the tag update.
     */
    public function updateTags(TransactionJournal $journal, array $tags): TransactionJournal;
}
