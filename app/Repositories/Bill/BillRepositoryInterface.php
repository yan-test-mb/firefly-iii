<?php

/**
 * BillRepositoryInterface.php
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

namespace FireflyIII\Repositories\Bill;

use Carbon\Carbon;
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\Bill;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Interface BillRepositoryInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface BillRepositoryInterface
{
    /**
     * Search active bill names by suffix.
     *
     * @param string $query Search suffix passed to the database LIKE pattern; empty matches all active bills.
     * @param int $limit Maximum number of bills to return.
     *
     * @return Collection<int, Bill> Matching active bills in name order.
     */
    public function billEndsWith(string $query, int $limit): Collection;

    /**
     * Search active bill names by prefix.
     *
     * @param string $query Search prefix passed to the database LIKE pattern; empty matches all active bills.
     * @param int $limit Maximum number of bills to return.
     *
     * @return Collection<int, Bill> Matching active bills in name order.
     */
    public function billStartsWith(string $query, int $limit): Collection;

    /**
     * Add correct order to bills.
     *
     * @return void No value; quietly saves corrected order values on affected bills.
     */
    public function correctOrder(): void;

    /**
     * Remove bill references from journals that are not withdrawals.
     *
     * @return void No value; clears bill IDs on matching user journals if the withdrawal type exists.
     */
    public function correctTransfers(): void;

    /**
     * Remove a bill through the bill destruction service.
     *
     * @param Bill $bill Bill to remove.
     *
     * @return true True after the destruction service completes; it does not return false on failure.
     */
    public function destroy(Bill $bill): bool;

    /**
     * Delete all bills associated with the repository user.
     *
     * @return void No value; invokes deletion across the user’s bills.
     */
    public function destroyAll(): void;

    /**
     * Find a bill by ID.
     *
     * @param int $billId Database bill ID to resolve.
     *
     * @return Bill|null Matching user-owned bill, or null when no such bill exists.
     */
    public function find(int $billId): ?Bill;

    /**
     * Find bill by parameters.
     *
     * @param int|null $billId Optional bill ID to try first; null skips the ID lookup.
     * @param string|null $billName Optional bill name for the fallback lookup when no bill was found by ID.
     *
     * @return Bill|null Bill found by ID or name, or null if neither lookup matches.
     */
    public function findBill(?int $billId, ?string $billName): ?Bill;

    /**
     * Find a bill by name.
     *
     * @param string $name Stored bill name to match.
     *
     * @return Bill|null First matching bill, including inactive bills, or null when there is no match.
     */
    public function findByName(string $name): ?Bill;

    /**
     * List the active bills owned by the repository user.
     *
     * @return Collection<int, Bill> Active bill records with their configured order applied.
     */
    public function getActiveBills(): Collection;

    /**
     * Get all attachments.
     *
     * @param Bill $bill Bill whose polymorphic attachments are queried.
     *
     * @return Collection<int, Attachment> Linked attachments with file-existence status and the first note’s text.
     */
    public function getAttachments(Bill $bill): Collection;

    /**
     * List the repository user’s subscriptions regardless of activity.
     *
     * @return Collection<int, Bill> The user’s active and inactive bill records.
     */
    public function getBills(): Collection;

    /**
     * Gets the bills which have some kind of relevance to the accounts mentioned.
     *
     * @param Collection<int, Account> $accounts Accounts whose IDs are compared with the accounts on negative postings.
     *
     * @return Collection<int, Bill> Distinct user bills with a linked non-deleted journal and a negative posting to one of the accounts.
     */
    public function getBillsForAccounts(Collection $accounts): Collection;

    /**
     * Get all bills with these ID's.
     *
     * @param list<int> $billIds Database IDs of bills to include; an empty list matches none.
     *
     * @return Collection<int, Bill> Bills whose IDs match and which are owned by the repository user.
     */
    public function getByIds(array $billIds): Collection;

    /**
     * Get text or return empty string.
     *
     * @param Bill $bill Bill whose notes are queried.
     *
     * @return string Note text, or the empty string when no note exists.
     */
    public function getNoteText(Bill $bill): string;

    /**
     * Aggregate all linked bill payments by transaction currency.
     *
     * @param Bill $bill Bill whose linked journals and negative postings are used.
     *
     * @return array Currency-ID keyed rows with currency metadata, payment counts, signed sums and averages in transaction and primary currency.
     */
    public function getOverallAverage(Bill $bill): array;

    /**
     * Paginate the repository user’s bills, active first and then by name.
     *
     * @param int $size Number of bill records per page.
     *
     * @return LengthAwarePaginator Paginator for the current page of user bills, with a total count and page metadata.
     */
    public function getPaginator(int $size): LengthAwarePaginator;

    /**
     * Retrieve payment rows linked to a bill inside the journal date range.
     *
     * @param Bill $bill Bill whose associated payment journals are searched.
     * @param Carbon $start Inclusive lower journal timestamp.
     * @param Carbon $end Inclusive upper journal timestamp.
     *
     * @return Collection<int, TransactionJournal> Projected journal rows for positive postings, with dates, group IDs, amounts and main/foreign currency information.
     */
    public function getPaidDatesInRange(Bill $bill, Carbon $start, Carbon $end): Collection;

    /**
     * Between start and end, tells you on which date(s) the bill is expected to hit.
     *
     * @param Bill $bill Bill supplying the recurrence anchor, frequency and skip interval.
     * @param Carbon $start Earliest scheduled timestamp to include.
     * @param Carbon $end Latest scheduled timestamp to include.
     *
     * @return Collection<int, Carbon> Scheduled payment dates in order; empty if no occurrence falls in the range.
     */
    public function getPayDatesInRange(Bill $bill, Carbon $start, Carbon $end): Collection;

    /**
     * Return all rules for one bill
     *
     * @param Bill $bill Bill providing the action value to match.
     *
     * @return Collection<int, Rule> User rules with an action matching the bill name.
     */
    public function getRulesForBill(Bill $bill): Collection;

    /**
     * Return all rules related to the bills in the collection, in an associative array:
     * 5= billid
     *
     * 5 => [['id' => 1, 'title' => 'Some rule'],['id' => 2, 'title' => 'Some other rule']]
     *
     * @param Collection<int, Bill> $collection Bills whose names identify the link actions.
     *
     * @return array Bill-ID keyed arrays of matching rule IDs, titles and active flags, with empty arrays for bills without links.
     */
    public function getRulesForBills(Collection $collection): array;

    /**
     * Aggregate a bill’s linked payments for a single calendar year.
     *
     * @param Bill $bill Bill whose linked payment journals are used.
     * @param Carbon $date Date whose calendar year determines the January-through-December range.
     *
     * @return array Currency-ID keyed rows with counts, currency metadata, and signed sums and averages in transaction and primary currency.
     */
    public function getYearAverage(Bill $bill, Carbon $date): array;

    /**
     * Link a set of journals to a bill.
     *
     * @param Bill $bill Bill to link to the journals.
     * @param list<array{transaction_journal_id: int|string, ...}> $transactions Transaction rows carrying the IDs of existing journals owned by the bill’s user.
     *
     * @return void No value; writes the bill ID onto each referenced journal.
     */
    public function linkCollectionToBill(Bill $bill, array $transactions): void;

    /**
     * Given a bill and a date, this method will tell you at which moment this bill expects its next
     * transaction. Whether or not it is there already, is not relevant.
     *
     * @param Bill $bill Bill supplying the schedule anchor, recurrence frequency and skipped intervals.
     * @param Carbon $date Earliest timestamp to accept in the recurrence.
     *
     * @return Carbon The matching scheduled date, even if the bill was already paid in that period.
     */
    public function nextDateMatch(Bill $bill, Carbon $date): Carbon;

    /**
     * Find the next scheduled payment date, adjusting it if a linked payment already covers that period.
     *
     * @param Bill $bill Bill supplying the recurrence schedule and linked payment journals.
     * @param Carbon $date Reference timestamp from which to look for an expected payment.
     *
     * @return Carbon Start of the matched period, or the end of that period if any payment journal is already linked inside it.
     */
    public function nextExpectedMatch(Bill $bill, Carbon $date): Carbon;

    /**
     * Detach the bill from all object groups.
     *
     * @param Bill $bill Bill whose grouping links should be removed.
     *
     * @return Bill Same bill model after its group relationship has been cleared.
     */
    public function removeObjectGroup(Bill $bill): Bill;

    /**
     * Find bills whose names contain the search text, regardless of activity.
     *
     * @param string $query Text placed between SQL LIKE wildcards to match within the name.
     * @param int $limit Maximum number of bills to fetch.
     *
     * @return Collection<int, Bill> Matching user bills sorted by name, including inactive bills.
     */
    public function searchBill(string $query, int $limit): Collection;

    /**
     * Assign the bill to the named object group.
     *
     * @param Bill $bill Bill to associate with an object group.
     * @param string $objectGroupTitle Title of the group to find or create.
     *
     * @return Bill Same bill model, whose group links are replaced if a group was resolved.
     */
    public function setObjectGroup(Bill $bill, string $objectGroupTitle): Bill;

    /**
     * Set specific piggy bank to specific order.
     *
     * @param Bill $bill Bill whose position is being adjusted.
     * @param int $order Integer display position to save.
     *
     * @return void No value; quietly saves the supplied order.
     */
    public function setOrder(Bill $bill, int $order): void;

    /**
     * Create a bill for the repository user through the bill factory.
     *
     * @throws FireflyException
     *
     * @param array<string, mixed> $data Bill attributes such as name, minimum and maximum payment, first due date, recurrence frequency, currency, and optional lifecycle dates, notes and object group.
     *
     * @return Bill Bill model returned by the factory.
     */
    public function store(array $data): Bill;

    /**
     * Collect multi-currency of sum of bills already paid.
     *
     * @param Carbon $start Inclusive lower bound for linked journal timestamps.
     * @param Carbon $end Inclusive upper bound for linked journal timestamps.
     *
     * @return array List of nonzero payment totals with currency ID, code, name, symbol and decimal places.
     */
    public function sumPaidInRange(Carbon $start, Carbon $end): array;

    /**
     * Collect multi-currency of sum of bills yet to pay.
     *
     * @param Carbon $start Start of the expected-payment range.
     * @param Carbon $end End of the expected-payment range.
     *
     * @return array Currency-ID keyed estimates with currency metadata, based on missing payments and the midpoint of each bill’s configured amount range.
     */
    public function sumUnpaidInRange(Carbon $start, Carbon $end): array;

    /**
     * Clear the bill association on journals owned by the repository user.
     *
     * @param Bill $bill Bill whose ID identifies the journal links to clear.
     *
     * @return void No value; sets bill_id to null on the matching journals.
     */
    public function unlinkAll(Bill $bill): void;

    /**
     * Apply changes to an existing bill through the bill update service.
     *
     * @param Bill $bill Bill to update.
     * @param array<string, mixed> $data Changes keyed by bill field, such as name, payment bounds, currency, schedule, activity, notes and group.
     *
     * @return Bill Bill model after the requested changes are applied.
     */
    public function update(Bill $bill, array $data): Bill;
}
