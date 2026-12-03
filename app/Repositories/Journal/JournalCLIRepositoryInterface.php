<?php

/**
 * JournalCLIRepositoryInterface.php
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
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface JournalCLIRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface JournalCLIRepositoryInterface
{
    /**
     * Get all transaction journals with a specific type, regardless of user.
     *
     * @param array<string> $types Stored transaction type names such as Withdrawal, Deposit or Transfer.
     *
     * @return Collection<int, TransactionJournal> Matching transaction journals.
     */
    public function getAllJournals(array $types): Collection;

    /**
     * Return the ID of the budget linked to the journal (if any) or the transactions (if any).
     *
     * @param TransactionJournal $journal Transaction journal whose associations or metadata to inspect.
     *
     * @return int Budget ID, or 0 when neither the journal nor its transactions have a budget.
     */
    public function getJournalBudgetId(TransactionJournal $journal): int;

    /**
     * Return the ID of the category linked to the journal (if any) or to the transactions (if any).
     *
     * @param TransactionJournal $journal Transaction journal whose associations or metadata to inspect.
     *
     * @return int Category ID, or 0 when neither the journal nor its transactions have a category.
     */
    public function getJournalCategoryId(TransactionJournal $journal): int;

    /**
     * Return all journals without a group, used in an upgrade routine.
     *
     * @return array Rows containing each orphaned journal’s id and user_id.
     */
    public function getJournalsWithoutGroup(): array;

    /**
     * Return Carbon value of a meta field (or NULL).
     *
     * @param TransactionJournal $journal Transaction journal whose associations or metadata to inspect.
     * @param string $field Stored journal metadata key to look up.
     *
     * @return Carbon|null Stored metadata date, or null when the field does not exist.
     */
    public function getMetaDate(TransactionJournal $journal, string $field): ?Carbon;

    /**
     * Return value of a meta field (or NULL).
     *
     * @param TransactionJournal $journal Transaction journal whose associations or metadata to inspect.
     * @param string $field Stored journal metadata key to look up.
     *
     * @return string|null Stored metadata rendered as text, with arrays joined by commas, or null if the field does not exist.
     */
    public function getMetaField(TransactionJournal $journal, string $field): ?string;

    /**
     * Return text of a note attached to journal, or NULL
     *
     * @param TransactionJournal $journal Transaction journal whose associations or metadata to inspect.
     *
     * @return string|null Note text, or null when no note is attached.
     */
    public function getNoteText(TransactionJournal $journal): ?string;

    /**
     * Returns all journals with more than 2 transactions. Should only return empty collections
     * in Firefly III > v4.8,0.
     *
     * @return Collection<int, TransactionJournal> Split transaction journals with their transactions loaded.
     */
    public function getSplitJournals(): Collection;

    /**
     * Return all tags as strings in an array.
     *
     * @param TransactionJournal $journal Transaction journal whose associations or metadata to inspect.
     *
     * @return array<string> Tag names assigned to the journal.
     */
    public function getTags(TransactionJournal $journal): array;
}
