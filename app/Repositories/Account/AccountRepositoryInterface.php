<?php

/**
 * AccountRepositoryInterface.php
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

namespace FireflyIII\Repositories\Account;

use Carbon\Carbon;
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\Account;
use FireflyIII\Models\AccountType;
use FireflyIII\Models\Location;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Models\TransactionGroup;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface AccountRepositoryInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface AccountRepositoryInterface
{
    /**
     * Moved here from account CRUD.
     *
     * @param array $types Types.
     *
     * @return int The resulting int.
     */
    public function count(array $types): int;

    /**
     * Moved here from account CRUD.
     *
     * @param Account $account Account.
     * @param Account|null $moveTo Move to.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroy(Account $account, ?Account $moveTo): bool;

    /**
     * Find account with same name OR same IBAN or both, but not the same type or ID.
     *
     * @param Collection $accounts Accounts.
     *
     * @return Collection The resulting Collection.
     */
    public function expandWithDoubles(Collection $accounts): Collection;

    /**
     * @deprecated
     *
     * @param int $accountId Account ID.
     *
     * @return Account|null The resulting Account, or null when there is none.
     */
    public function find(int $accountId): ?Account;

    /**
     * Find by account number.
     *
     * @param string $number Number.
     * @param array $types Types.
     *
     * @return Account|null The Account by account number, or null when there is none.
     */
    public function findByAccountNumber(string $number, array $types): ?Account;

    /**
     * Find by iban null.
     *
     * @param string $iban Iban.
     * @param array $types Types.
     *
     * @return Account|null The Account by iban null, or null when there is none.
     */
    public function findByIbanNull(string $iban, array $types): ?Account;

    /**
     * Find by name.
     *
     * @param string $name Name.
     * @param array $types Types.
     *
     * @return Account|null The Account by name, or null when there is none.
     */
    public function findByName(string $name, array $types): ?Account;

    /**
     * Find for group.
     *
     * @param int $accountId Account ID.
     *
     * @return Account|null The Account for group, or null when there is none.
     */
    public function findForGroup(int $accountId): ?Account;

    /**
     * Get account currency.
     *
     * @param Account $account Account.
     *
     * @return TransactionCurrency|null The account currency, or null when there is none.
     */
    public function getAccountCurrency(Account $account): ?TransactionCurrency;

    /**
     * @deprecated
     *
     * @param array $accountIds Account ids.
     *
     * @return Collection The accounts by ID.
     */
    public function getAccountsById(array $accountIds): Collection;

    /**
     * Get accounts by ID for group.
     *
     * @param array $accountIds Account ids.
     *
     * @return Collection The accounts by ID for group.
     */
    public function getAccountsByIdForGroup(array $accountIds): Collection;

    /**
     * @param array<int, int|string> $types
     *
     * @deprecated
     *
     * @param array|null $sort Sort.
     * @param array|null $filter Filter.
     * @param bool|null $filterActive Filter active.
     *
     * @return Collection The accounts by type.
     */
    public function getAccountsByType(array $types, ?array $sort = [], ?array $filter = [], ?bool $filterActive = null): Collection;

    /**
     * Get accounts by type for group.
     *
     * @param array $types Types.
     * @param array|null $sort Sort.
     *
     * @return Collection The accounts by type for group.
     */
    public function getAccountsByTypeForGroup(array $types, ?array $sort = []): Collection;

    /**
     * Return account type or null if not found.
     *
     * @param string $type Type.
     *
     * @return AccountType|null The account type by type, or null when there is none.
     */
    public function getAccountTypeByType(string $type): ?AccountType;

    /**
     * Get active accounts by type.
     *
     * @param array $types Types.
     *
     * @return Collection The active accounts by type.
     */
    public function getActiveAccountsByType(array $types): Collection;

    /**
     * Get attachments.
     *
     * @param Account $account Account.
     *
     * @return Collection The attachments.
     */
    public function getAttachments(Account $account): Collection;

    /**
     * Get cash account.
     *
     * @return Account The cash account.
     */
    public function getCashAccount(): Account;

    /**
     * Get credit transaction group.
     *
     * @param Account $account Account.
     *
     * @return TransactionGroup|null The credit transaction group, or null when there is none.
     */
    public function getCreditTransactionGroup(Account $account): ?TransactionGroup;

    /**
     * Get inactive accounts by type.
     *
     * @param array $types Types.
     *
     * @return Collection The inactive accounts by type.
     */
    public function getInactiveAccountsByType(array $types): Collection;

    /**
     * Get account location, if any.
     *
     * @param Account $account Account.
     *
     * @return Location|null The location, or null when there is none.
     */
    public function getLocation(Account $account): ?Location;

    /**
     * Return meta value for account. Null if not found.
     *
     * @param Account $account Account.
     * @param string $field Field.
     *
     * @return string|null The meta value, or null when there is none.
     */
    public function getMetaValue(Account $account, string $field): ?string;

    /**
     * Get note text or null.
     *
     * @param Account $account Account.
     *
     * @return string|null The note text, or null when there is none.
     */
    public function getNoteText(Account $account): ?string;

    /**
     * Get opening balance.
     *
     * @param Account $account Account.
     *
     * @return TransactionJournal|null The opening balance, or null when there is none.
     */
    public function getOpeningBalance(Account $account): ?TransactionJournal;

    /**
     * Returns the amount of the opening balance for this account.
     *
     * @param Account $account Account.
     * @param bool $convertToPrimary Convert to primary.
     *
     * @return string|null The opening balance amount, or null when there is none.
     */
    public function getOpeningBalanceAmount(Account $account, bool $convertToPrimary): ?string;

    /**
     * Return date of opening balance as string or null.
     *
     * @param Account $account Account.
     *
     * @return string|null The opening balance date, or null when there is none.
     */
    public function getOpeningBalanceDate(Account $account): ?string;

    /**
     * Get opening balance group.
     *
     * @param Account $account Account.
     *
     * @return TransactionGroup|null The opening balance group, or null when there is none.
     */
    public function getOpeningBalanceGroup(Account $account): ?TransactionGroup;

    /**
     * Get piggy banks.
     *
     * @param Account $account Account.
     *
     * @return Collection The piggy banks.
     */
    public function getPiggyBanks(Account $account): Collection;

    /**
     * Find or create the opposing reconciliation account.
     *
     * @param Account $account Account.
     *
     * @return Account The reconciliation.
     */
    public function getReconciliation(Account $account): Account;

    /**
     * Get used currencies.
     *
     * @param Account $account Account.
     *
     * @return Collection The used currencies.
     */
    public function getUsedCurrencies(Account $account): Collection;

    /**
     * Is liability.
     *
     * @param Account $account Account.
     *
     * @return bool True if "is liability" applies, false otherwise.
     */
    public function isLiability(Account $account): bool;

    /**
     * Max order.
     *
     * @param string $type Type.
     *
     * @return int The resulting int.
     */
    public function maxOrder(string $type): int;

    /**
     * Returns the date of the very first transaction in this account.
     *
     * @param Account $account Account.
     *
     * @return TransactionJournal|null The resulting TransactionJournal, or null when there is none.
     */
    public function oldestJournal(Account $account): ?TransactionJournal;

    /**
     * Returns the date of the very first transaction in this account.
     *
     * @param Account $account Account.
     *
     * @return Carbon|null The resulting Carbon, or null when there is none.
     */
    public function oldestJournalDate(Account $account): ?Carbon;

    /**
     * Period collection.
     *
     * @param Account $account Account.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The resulting array.
     */
    public function periodCollection(Account $account, Carbon $start, Carbon $end): array;

    /**
     * Reset order types of the mentioned accounts.
     *
     * @return void Nothing is returned.
     */
    public function resetAccountOrder(): void;

    /**
     * Search account.
     *
     * @param string $query Query.
     * @param array $types Types.
     * @param int $limit Limit.
     *
     * @return Collection The account.
     */
    public function searchAccount(string $query, array $types, int $limit): Collection;

    /**
     * Search account including inactive.
     *
     * @param string $query Query.
     * @param array $types Types.
     * @param int $limit Limit.
     *
     * @return Collection The account including inactive.
     */
    public function searchAccountIncludingInactive(string $query, array $types, int $limit): Collection;

    /**
     * Search account nr.
     *
     * @param string $query Query.
     * @param array $types Types.
     * @param int $limit Limit.
     *
     * @return Collection The account nr.
     */
    public function searchAccountNr(string $query, array $types, int $limit): Collection;

    /**
     * Store.
     *
     * @param array $data Data.
     *
     * @return Account The resulting Account.
     */
    public function store(array $data): Account;

    /**
     * Update.
     *
     * @param Account $account Account.
     * @param array $data Data.
     *
     * @return Account The resulting Account.
     */
    public function update(Account $account, array $data): Account;
}
