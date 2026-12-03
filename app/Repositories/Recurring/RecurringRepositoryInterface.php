<?php

/**
 * RecurringRepositoryInterface.php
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

namespace FireflyIII\Repositories\Recurring;

use Carbon\Carbon;
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\Recurrence;
use FireflyIII\Models\RecurrenceRepetition;
use FireflyIII\Models\RecurrenceTransaction;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Interface RecurringRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface RecurringRepositoryInterface
{
    /**
     * Created previously.
     *
     * @param Recurrence $recurrence Recurrence.
     * @param Carbon $date Date.
     *
     * @return bool True on success, false otherwise.
     */
    public function createdPreviously(Recurrence $recurrence, Carbon $date): bool;

    /**
     * Destroy a recurring transaction.
     *
     * @param Recurrence $recurrence Recurrence.
     *
     * @return void Nothing is returned.
     */
    public function destroy(Recurrence $recurrence): void;

    /**
     * Destroy all recurring transactions.
     *
     * @return void Nothing is returned.
     */
    public function destroyAll(): void;

    /**
     * Returns all of the user's recurring transactions.
     *
     * @return Collection The resulting Collection.
     */
    public function get(): Collection;

    /**
     * Get ALL recurring transactions.
     *
     * @return Collection The Collection all.
     */
    public function getAll(): Collection;

    /**
     * Get the category from a recurring transaction transaction.
     *
     * @param RecurrenceTransaction $recTransaction Rec transaction.
     *
     * @return int|null The bill ID, or null when there is none.
     */
    public function getBillId(RecurrenceTransaction $recTransaction): ?int;

    /**
     * Get the budget ID from a recurring transaction transaction.
     *
     * @param RecurrenceTransaction $recTransaction Rec transaction.
     *
     * @return int|null The budget, or null when there is none.
     */
    public function getBudget(RecurrenceTransaction $recTransaction): ?int;

    /**
     * Get the category from a recurring transaction transaction.
     *
     * @param RecurrenceTransaction $recTransaction Rec transaction.
     *
     * @return int|null The category ID, or null when there is none.
     */
    public function getCategoryId(RecurrenceTransaction $recTransaction): ?int;

    /**
     * Get the category from a recurring transaction transaction.
     *
     * @param RecurrenceTransaction $recTransaction Rec transaction.
     *
     * @return string|null The category name, or null when there is none.
     */
    public function getCategoryName(RecurrenceTransaction $recTransaction): ?string;

    /**
     * Returns the count of journals created for this recurrence, possibly limited by time.
     *
     * @param Recurrence $recurrence Recurrence.
     * @param Carbon|null $start Start.
     * @param Carbon|null $end End.
     *
     * @return int The journal count.
     */
    public function getJournalCount(Recurrence $recurrence, ?Carbon $start = null, ?Carbon $end = null): int;

    /**
     * Get journal ID's for journals created by this recurring transaction.
     *
     * @param Recurrence $recurrence Recurrence.
     *
     * @return array The journal ids.
     */
    public function getJournalIds(Recurrence $recurrence): array;

    /**
     * Get the notes.
     *
     * @param Recurrence $recurrence Recurrence.
     *
     * @return string The note text.
     */
    public function getNoteText(Recurrence $recurrence): string;

    /**
     * Generate events in the date range.
     *
     * @param RecurrenceRepetition $repetition Repetition.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The occurrences in range.
     */
    public function getOccurrencesInRange(RecurrenceRepetition $repetition, Carbon $start, Carbon $end): array;

    /**
     * Get piggy bank.
     *
     * @param RecurrenceTransaction $transaction Transaction.
     *
     * @return int|null The piggy bank, or null when there is none.
     */
    public function getPiggyBank(RecurrenceTransaction $transaction): ?int;

    /**
     * Get the tags from the recurring transaction.
     *
     * @param RecurrenceTransaction $transaction Transaction.
     *
     * @return array The tags.
     */
    public function getTags(RecurrenceTransaction $transaction): array;

    /**
     * Get transaction paginator.
     *
     * @param Recurrence $recurrence Recurrence.
     * @param int $page Page.
     * @param int $pageSize Page size.
     *
     * @return LengthAwarePaginator The transaction paginator.
     */
    public function getTransactionPaginator(Recurrence $recurrence, int $page, int $pageSize): LengthAwarePaginator;

    /**
     * Get transactions.
     *
     * @param Recurrence $recurrence Recurrence.
     *
     * @return Collection The transactions.
     */
    public function getTransactions(Recurrence $recurrence): Collection;

    /**
     * Calculate the next X iterations starting on the date given in $date.
     * Returns an array of Carbon objects.
     *
     * @throws FireflyException
     *
     * @param RecurrenceRepetition $repetition Repetition.
     * @param Carbon $date Date.
     * @param int $count Count.
     *
     * @return array The xoccurrences.
     */
    public function getXOccurrences(RecurrenceRepetition $repetition, Carbon $date, int $count): array;

    /**
     * Calculate the next X iterations starting on the date given in $date.
     * Returns an array of Carbon objects.
     *
     * Only returns them of they are after $afterDate
     *
     * @throws FireflyException
     *
     * @param RecurrenceRepetition $repetition Repetition.
     * @param Carbon $date Date.
     * @param Carbon $afterDate After date.
     * @param int $count Count.
     *
     * @return array The xoccurrences since.
     */
    public function getXOccurrencesSince(RecurrenceRepetition $repetition, Carbon $date, Carbon $afterDate, int $count): array;

    /**
     * Mark groups as now.
     *
     * @param Collection $groups Groups.
     *
     * @return void Nothing is returned.
     */
    public function markGroupsAsNow(Collection $groups): void;

    /**
     * Parse the repetition in a string that is user readable.
     *
     * @param RecurrenceRepetition $repetition Repetition.
     *
     * @return string The resulting string.
     */
    public function repetitionDescription(RecurrenceRepetition $repetition): string;

    /**
     * Search recurrence.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The recurrence.
     */
    public function searchRecurrence(string $query, int $limit): Collection;

    /**
     * Set latest date.
     *
     * @param Recurrence $recurrence Recurrence.
     * @param Carbon $date Date.
     *
     * @return Recurrence The resulting Recurrence.
     */
    public function setLatestDate(Recurrence $recurrence, Carbon $date): Recurrence;

    /**
     * Store a new recurring transaction.
     *
     * @throws FireflyException
     *
     * @param array $data Data.
     *
     * @return Recurrence The resulting Recurrence.
     */
    public function store(array $data): Recurrence;

    /**
     * Calculate how many transactions are to be expected from this recurrence.
     *
     * @param Recurrence $recurrence Recurrence.
     * @param RecurrenceRepetition $repetition Repetition.
     *
     * @return int The resulting int.
     */
    public function totalTransactions(Recurrence $recurrence, RecurrenceRepetition $repetition): int;

    /**
     * Update a recurring transaction.
     *
     * @param Recurrence $recurrence Recurrence.
     * @param array $data Data.
     *
     * @return Recurrence The resulting Recurrence.
     */
    public function update(Recurrence $recurrence, array $data): Recurrence;
}
