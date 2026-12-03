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
     * Bill ends with.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The resulting Collection.
     */
    public function billEndsWith(string $query, int $limit): Collection;

    /**
     * Bill starts with.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The resulting Collection.
     */
    public function billStartsWith(string $query, int $limit): Collection;

    /**
     * Add correct order to bills.
     *
     * @return void Nothing is returned.
     */
    public function correctOrder(): void;

    /**
     * Correct transfers.
     *
     * @return void Nothing is returned.
     */
    public function correctTransfers(): void;

    /**
     * Destroy.
     *
     * @param Bill $bill Bill.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroy(Bill $bill): bool;

    /**
     * Destroy all.
     *
     * @return void Nothing is returned.
     */
    public function destroyAll(): void;

    /**
     * Find a bill by ID.
     *
     * @param int $billId Bill ID.
     *
     * @return Bill|null The resulting Bill, or null when there is none.
     */
    public function find(int $billId): ?Bill;

    /**
     * Find bill by parameters.
     *
     * @param int|null $billId Bill ID.
     * @param string|null $billName Bill name.
     *
     * @return Bill|null The bill, or null when there is none.
     */
    public function findBill(?int $billId, ?string $billName): ?Bill;

    /**
     * Find a bill by name.
     *
     * @param string $name Name.
     *
     * @return Bill|null The Bill by name, or null when there is none.
     */
    public function findByName(string $name): ?Bill;

    /**
     * Get active bills.
     *
     * @return Collection The active bills.
     */
    public function getActiveBills(): Collection;

    /**
     * Get all attachments.
     *
     * @param Bill $bill Bill.
     *
     * @return Collection The attachments.
     */
    public function getAttachments(Bill $bill): Collection;

    /**
     * Get bills.
     *
     * @return Collection The bills.
     */
    public function getBills(): Collection;

    /**
     * Gets the bills which have some kind of relevance to the accounts mentioned.
     *
     * @param Collection $accounts Accounts.
     *
     * @return Collection The bills for accounts.
     */
    public function getBillsForAccounts(Collection $accounts): Collection;

    /**
     * Get all bills with these ID's.
     *
     * @param array $billIds Bill ids.
     *
     * @return Collection The Collection by ids.
     */
    public function getByIds(array $billIds): Collection;

    /**
     * Get text or return empty string.
     *
     * @param Bill $bill Bill.
     *
     * @return string The note text.
     */
    public function getNoteText(Bill $bill): string;

    /**
     * Get overall average.
     *
     * @param Bill $bill Bill.
     *
     * @return array The overall average.
     */
    public function getOverallAverage(Bill $bill): array;

    /**
     * Get paginator.
     *
     * @param int $size Size.
     *
     * @return LengthAwarePaginator The paginator.
     */
    public function getPaginator(int $size): LengthAwarePaginator;

    /**
     * Get paid dates in range.
     *
     * @param Bill $bill Bill.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return Collection The paid dates in range.
     */
    public function getPaidDatesInRange(Bill $bill, Carbon $start, Carbon $end): Collection;

    /**
     * Between start and end, tells you on which date(s) the bill is expected to hit.
     *
     * @param Bill $bill Bill.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return Collection The pay dates in range.
     */
    public function getPayDatesInRange(Bill $bill, Carbon $start, Carbon $end): Collection;

    /**
     * Return all rules for one bill
     *
     * @param Bill $bill Bill.
     *
     * @return Collection The rules for bill.
     */
    public function getRulesForBill(Bill $bill): Collection;

    /**
     * Return all rules related to the bills in the collection, in an associative array:
     * 5= billid
     *
     * 5 => [['id' => 1, 'title' => 'Some rule'],['id' => 2, 'title' => 'Some other rule']]
     *
     * @param Collection $collection Collection.
     *
     * @return array The rules for bills.
     */
    public function getRulesForBills(Collection $collection): array;

    /**
     * Get year average.
     *
     * @param Bill $bill Bill.
     * @param Carbon $date Date.
     *
     * @return array The year average.
     */
    public function getYearAverage(Bill $bill, Carbon $date): array;

    /**
     * Link a set of journals to a bill.
     *
     * @param Bill $bill Bill.
     * @param array $transactions Transactions.
     *
     * @return void Nothing is returned.
     */
    public function linkCollectionToBill(Bill $bill, array $transactions): void;

    /**
     * Given a bill and a date, this method will tell you at which moment this bill expects its next
     * transaction. Whether or not it is there already, is not relevant.
     *
     * @param Bill $bill Bill.
     * @param Carbon $date Date.
     *
     * @return Carbon The resulting Carbon.
     */
    public function nextDateMatch(Bill $bill, Carbon $date): Carbon;

    /**
     * Next expected match.
     *
     * @param Bill $bill Bill.
     * @param Carbon $date Date.
     *
     * @return Carbon The resulting Carbon.
     */
    public function nextExpectedMatch(Bill $bill, Carbon $date): Carbon;

    /**
     * Remove object group.
     *
     * @param Bill $bill Bill.
     *
     * @return Bill The resulting Bill.
     */
    public function removeObjectGroup(Bill $bill): Bill;

    /**
     * Search bill.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The bill.
     */
    public function searchBill(string $query, int $limit): Collection;

    /**
     * Set object group.
     *
     * @param Bill $bill Bill.
     * @param string $objectGroupTitle Object group title.
     *
     * @return Bill The resulting Bill.
     */
    public function setObjectGroup(Bill $bill, string $objectGroupTitle): Bill;

    /**
     * Set specific piggy bank to specific order.
     *
     * @param Bill $bill Bill.
     * @param int $order Order.
     *
     * @return void Nothing is returned.
     */
    public function setOrder(Bill $bill, int $order): void;

    /**
     * @throws FireflyException
     *
     * @param array $data Data.
     *
     * @return Bill The resulting Bill.
     */
    public function store(array $data): Bill;

    /**
     * Collect multi-currency of sum of bills already paid.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The resulting array.
     */
    public function sumPaidInRange(Carbon $start, Carbon $end): array;

    /**
     * Collect multi-currency of sum of bills yet to pay.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The resulting array.
     */
    public function sumUnpaidInRange(Carbon $start, Carbon $end): array;

    /**
     * Unlink all.
     *
     * @param Bill $bill Bill.
     *
     * @return void Nothing is returned.
     */
    public function unlinkAll(Bill $bill): void;

    /**
     * Update.
     *
     * @param Bill $bill Bill.
     * @param array $data Data.
     *
     * @return Bill The resulting Bill.
     */
    public function update(Bill $bill, array $data): Bill;
}
