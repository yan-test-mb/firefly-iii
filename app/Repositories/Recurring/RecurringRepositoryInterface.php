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
     * Check journal metadata for an existing transaction from the recurrence on the given occurrence date.
     *
     * @param Recurrence $recurrence Recurring transaction definition that owns the schedule or generated journals.
     * @param Carbon $date Scheduled occurrence date to look for in journal metadata.
     *
     * @return bool True if both the recurrence ID and occurrence date match a journal’s metadata; false otherwise.
     */
    public function createdPreviously(Recurrence $recurrence, Carbon $date): bool;

    /**
     * Destroy a recurring transaction.
     *
     * @param Recurrence $recurrence Recurring transaction definition that owns the schedule or generated journals.
     *
     * @return void No value; the recurrence is removed.
     */
    public function destroy(Recurrence $recurrence): void;

    /**
     * Destroy all recurring transactions.
     *
     * @return void No value; the user’s recurrence definitions are deleted.
     */
    public function destroyAll(): void;

    /**
     * Returns all of the user's recurring transactions.
     *
     * @return Collection<int, Recurrence> User recurrences, active first and then ordered by transaction type and title.
     */
    public function get(): Collection;

    /**
     * Get ALL recurring transactions.
     *
     * @return Collection<int, Recurrence> All recurrences, ordered by active status and title.
     */
    public function getAll(): Collection;

    /**
     * Get the category from a recurring transaction transaction.
     *
     * @param RecurrenceTransaction $recTransaction Transaction template whose stored association metadata is being read.
     *
     * @return int|null Bill ID, or null when its metadata is absent.
     */
    public function getBillId(RecurrenceTransaction $recTransaction): ?int;

    /**
     * Get the budget ID from a recurring transaction transaction.
     *
     * @param RecurrenceTransaction $recTransaction Transaction template whose stored association metadata is being read.
     *
     * @return int|null Budget ID, or null when absent or stored as zero.
     */
    public function getBudget(RecurrenceTransaction $recTransaction): ?int;

    /**
     * Get the category from a recurring transaction transaction.
     *
     * @param RecurrenceTransaction $recTransaction Transaction template whose stored association metadata is being read.
     *
     * @return int|null Category ID, or null when its metadata is absent.
     */
    public function getCategoryId(RecurrenceTransaction $recTransaction): ?int;

    /**
     * Get the category from a recurring transaction transaction.
     *
     * @param RecurrenceTransaction $recTransaction Transaction template whose stored association metadata is being read.
     *
     * @return string|null Category name, or null when absent or empty.
     */
    public function getCategoryName(RecurrenceTransaction $recTransaction): ?string;

    /**
     * Returns the count of journals created for this recurrence, possibly limited by time.
     *
     * @param Recurrence $recurrence Recurring transaction definition that owns the schedule or generated journals.
     * @param Carbon|null $start Inclusive lower date bound at midnight, or null to omit it.
     * @param Carbon|null $end Inclusive upper date bound at midnight, or null to omit it.
     *
     * @return int Number of matching generated journals.
     */
    public function getJournalCount(Recurrence $recurrence, ?Carbon $start = null, ?Carbon $end = null): int;

    /**
     * Get journal ID's for journals created by this recurring transaction.
     *
     * @param Recurrence $recurrence Recurring transaction definition that owns the schedule or generated journals.
     *
     * @return array<int> IDs of journals linked by recurrence_id metadata.
     */
    public function getJournalIds(Recurrence $recurrence): array;

    /**
     * Get the notes.
     *
     * @param Recurrence $recurrence Recurring transaction definition that owns the schedule or generated journals.
     *
     * @return string Note text, or an empty string when no note exists.
     */
    public function getNoteText(Recurrence $recurrence): string;

    /**
     * Generate events in the date range.
     *
     * @param RecurrenceRepetition $repetition Scheduling pattern containing a frequency, timing argument, skip interval and weekend behavior.
     * @param Carbon $start Beginning of the scheduling window, normalized to the start of the day.
     * @param Carbon $end End of the scheduling window.
     *
     * @return array<Carbon> Scheduled dates after applying the weekend rules, or an empty array if no dates qualify.
     */
    public function getOccurrencesInRange(RecurrenceRepetition $repetition, Carbon $start, Carbon $end): array;

    /**
     * Read the linked piggy bank ID from the transaction template metadata.
     *
     * @param RecurrenceTransaction $transaction Transaction template whose stored metadata is being read.
     *
     * @return int|null Piggy bank ID, or null if no association is recorded.
     */
    public function getPiggyBank(RecurrenceTransaction $transaction): ?int;

    /**
     * Get the tags from the recurring transaction.
     *
     * @param RecurrenceTransaction $transaction Transaction template whose stored metadata is being read.
     *
     * @return array<string> Tag names for generated transactions, or an empty array when no tags are recorded.
     */
    public function getTags(RecurrenceTransaction $transaction): array;

    /**
     * Retrieve a page of transaction groups generated by the recurrence.
     *
     * @param Recurrence $recurrence Recurring transaction definition that owns the schedule or generated journals.
     * @param int $page One-based page of results to retrieve.
     * @param int $pageSize Maximum number of groups per page.
     *
     * @return LengthAwarePaginator Paginator of group rows with nested journal data, including total count and page metadata.
     */
    public function getTransactionPaginator(Recurrence $recurrence, int $page, int $pageSize): LengthAwarePaginator;

    /**
     * Collect the user’s transaction groups linked to the recurrence by non-deleted journals.
     *
     * @param Recurrence $recurrence Recurring transaction definition that owns the schedule or generated journals.
     *
     * @return Collection<int, array<string, mixed>> Generated group rows with nested journal data, or an empty collection when no journals qualify.
     */
    public function getTransactions(Recurrence $recurrence): Collection;

    /**
     * Calculate the next X iterations starting on the date given in $date.
     * Returns an array of Carbon objects.
     *
     * @throws FireflyException
     *
     * @param RecurrenceRepetition $repetition Scheduling pattern containing a frequency, timing argument, skip interval and weekend behavior.
     * @param Carbon $date Starting date for calculating occurrences.
     * @param int $count Requested number of occurrences, clamped to between 1 and 100.
     *
     * @return array<Carbon> Calculated dates after applying weekend rules; an unknown repetition type yields no dates.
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
     * @param RecurrenceRepetition $repetition Scheduling pattern containing a frequency, timing argument, skip interval and weekend behavior.
     * @param Carbon $date Schedule anchor, moved back four days in place before calculation.
     * @param Carbon $afterDate Cutoff for returned occurrences, moved back four days in place before calculation.
     * @param int $count Requested number of dates to calculate before filtering.
     *
     * @return array<Carbon> Calculated occurrences that are not beyond the schedule’s repeat_until date.
     */
    public function getXOccurrencesSince(RecurrenceRepetition $repetition, Carbon $date, Carbon $afterDate, int $count): array;

    /**
     * Set each journal in the supplied groups to the current application time.
     *
     * @param Collection $groups Collection of transaction groups whose journals are to be redated.
     *
     * @return void No value; journal timestamps are saved.
     */
    public function markGroupsAsNow(Collection $groups): void;

    /**
     * Parse the repetition in a string that is user readable.
     *
     * @param RecurrenceRepetition $repetition Scheduling pattern containing a frequency, timing argument, skip interval and weekend behavior.
     *
     * @return string Localized description of the interval and schedule, or an empty string for an unrecognized pattern.
     */
    public function repetitionDescription(RecurrenceRepetition $repetition): string;

    /**
     * Search the current user’s recurring transaction definitions by title.
     *
     * @param string $query Title substring to match, or an empty string to leave titles unfiltered.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, Recurrence> Limited set of matching definitions with ID, title, description and active flag selected.
     */
    public function searchRecurrence(string $query, int $limit): Collection;

    /**
     * Write the last generated occurrence’s timestamp and timezone on the recurrence.
     *
     * @param Recurrence $recurrence Recurring transaction definition that owns the schedule or generated journals.
     * @param Carbon $date Latest occurrence timestamp, or null to clear it and its timezone.
     *
     * @return Recurrence Saved recurrence with its latest date fields updated.
     */
    public function setLatestDate(Recurrence $recurrence, Carbon $date): Recurrence;

    /**
     * Store a new recurring transaction.
     *
     * @throws FireflyException
     *
     * @param array $data Recurrence details, scheduling repetitions and transaction templates for the factory.
     *
     * @return Recurrence Newly saved recurrence definition.
     */
    public function store(array $data): Recurrence;

    /**
     * Calculate how many transactions are to be expected from this recurrence.
     *
     * @param Recurrence $recurrence Recurring transaction definition that owns the schedule or generated journals.
     * @param RecurrenceRepetition $repetition Scheduling pattern containing a frequency, timing argument, skip interval and weekend behavior.
     *
     * @return int Configured repetition count, calculated date count through repeat_until, or zero for an unbounded recurrence.
     */
    public function totalTransactions(Recurrence $recurrence, RecurrenceRepetition $repetition): int;

    /**
     * Update a recurring transaction.
     *
     * @param Recurrence $recurrence Recurring transaction definition that owns the schedule or generated journals.
     * @param array $data Changes to the recurring transaction definition, schedule and transaction templates.
     *
     * @return Recurrence Updated recurrence definition.
     */
    public function update(Recurrence $recurrence, array $data): Recurrence;
}
