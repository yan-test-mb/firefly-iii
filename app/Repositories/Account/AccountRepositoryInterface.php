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
     * @param list<string> $types Stored account type names to include, such as Asset account or Expense account; an empty list matches none.
     *
     * @return int Number of matching accounts, including inactive ones.
     */
    public function count(array $types): int;

    /**
     * Moved here from account CRUD.
     *
     * @param Account $account Account to remove.
     * @param Account|null $moveTo Replacement account for transactions that can be moved, or null to supply no replacement.
     *
     * @return true True once the destruction service completes; failures can throw instead of returning false.
     */
    public function destroy(Account $account, ?Account $moveTo): bool;

    /**
     * Find account with same name OR same IBAN or both, but not the same type or ID.
     *
     * @param Collection<int, Account> $accounts Accounts to keep and check by exact name, then by IBAN when no same-name account exists.
     *
     * @return Collection<int, Account> Input accounts with each first matching duplicate inserted directly after its original; duplicate rows are not deduplicated.
     */
    public function expandWithDoubles(Collection $accounts): Collection;

    /**
     * Look up an account by ID within the repository user's accounts.
     *
     * @deprecated
     *
     * @param int $accountId Database ID of the account.
     *
     * @return Account|null Account if owned by the repository user, otherwise null.
     */
    public function find(int $accountId): ?Account;

    /**
     * Match a user’s active account by its exact account-number metadata.
     *
     * @param string $number Account number to compare against the stored JSON-encoded account_number value.
     * @param list<string> $types Stored account type names to allow; empty means any type.
     *
     * @return Account|null First active account with the exact number and an allowed type, or null if none matches.
     */
    public function findByAccountNumber(string $number, array $types): ?Account;

    /**
     * Find a user account with an exact, nonempty IBAN after removing spaces from the input.
     *
     * @param string $iban IBAN to normalize and compare with the stored value.
     * @param list<string> $types Stored account type names to allow; empty means any type.
     *
     * @return Account|null First matching account, including inactive accounts, or null if none has that IBAN and type.
     */
    public function findByIbanNull(string $iban, array $types): ?Account;

    /**
     * Find a user account with the supplied name and optional type restriction.
     *
     * @param string $name Account name to match using database equality.
     * @param list<string> $types Stored account type names to allow; empty means any type.
     *
     * @return Account|null First account matching the name and allowed types, regardless of active status, or null when none matches.
     */
    public function findByName(string $name, array $types): ?Account;

    /**
     * Resolve an account ID across the current financial administration.
     *
     * @param int $accountId Database ID of the account to find in the user group.
     *
     * @return Account|null Matching account in the repository’s user group, or null if missing or outside the group.
     */
    public function findForGroup(int $accountId): ?Account;

    /**
     * Resolve the currency configured in a compatible account’s metadata.
     *
     * @param Account $account Account whose type and currency_id metadata determine whether it has a configured currency.
     *
     * @return TransactionCurrency|null Configured currency, or null when the type does not support this metadata or no positive currency ID is available.
     */
    public function getAccountCurrency(Account $account): ?TransactionCurrency;

    /**
     * List the repository user’s accounts for a set of IDs.
     *
     * @deprecated
     *
     * @param list<int> $accountIds Database account IDs to include; empty selects every account owned by the user.
     *
     * @return Collection<int, Account> Matching accounts ordered by display order, active status and name.
     */
    public function getAccountsById(array $accountIds): Collection;

    /**
     * List accounts for a set of IDs across the current financial administration.
     *
     * @param list<int> $accountIds Database account IDs to include; empty selects all accounts belonging to the group.
     *
     * @return Collection<int, Account> Matching group accounts ordered by display order, active status and name.
     */
    public function getAccountsByIdForGroup(array $accountIds): Collection;

    /**
     * List the repository user’s accounts with optional type, status, text and object-group filters.
     *
     * @param array<int, int|string> $types
     *
     * @deprecated
     *
     * @param list<array{string, string}>|null $sort Column and direction pairs; invalid columns are ignored and null, empty or entirely invalid sorting uses the default order.
     * @param array<string, mixed>|null $filter Field-keyed filters such as name text, account_number_and_iban text, or object_group_id (zero for ungrouped); null applies no text or group filters.
     * @param bool|null $filterActive True for active only, false for inactive only, or null for both.
     *
     * @return Collection<int, Account> User accounts satisfying the supplied filters in the requested or default order.
     */
    public function getAccountsByType(array $types, ?array $sort = [], ?array $filter = [], ?bool $filterActive = null): Collection;

    /**
     * List accounts by type across the repository’s financial administration.
     *
     * @param list<string> $types Stored account type names; empty means all types.
     * @param list<array{string, string}> $sort Column and direction pairs; an empty or entirely invalid list uses the default order. The declared null input is not handled by count().
     *
     * @return Collection<int, Account> Group accounts of the selected types, sorted as requested or by the default order.
     */
    public function getAccountsByTypeForGroup(array $types, ?array $sort = []): Collection;

    /**
     * Return account type or null if not found.
     *
     * @param string $type Account type name; its initial character is uppercased before querying.
     *
     * @return AccountType|null Type record with that name, or null if the type is not defined.
     */
    public function getAccountTypeByType(string $type): ?AccountType;

    /**
     * List active accounts of the specified types for the repository user.
     *
     * @param list<string> $types Stored type names to select; empty allows every type.
     *
     * @return Collection<int, Account> Active matching accounts with role metadata and attachments loaded, sorted by type, order and name.
     */
    public function getActiveAccountsByType(array $types): Collection;

    /**
     * Read an account’s attachments with note and file status information.
     *
     * @param Account $account Account whose file attachments should be loaded.
     *
     * @return Collection<int, Attachment> Account attachments augmented with file_exists and notes_text for display.
     */
    public function getAttachments(Account $account): Collection;

    /**
     * Resolve or create the repository user's cash account.
     *
     * @return Account The user’s Cash account model, created if it did not already exist.
     */
    public function getCashAccount(): Account;

    /**
     * Find the transaction group containing the account’s liability-credit journal.
     *
     * @param Account $account Account used to locate a posting in a liability-credit journal.
     *
     * @return TransactionGroup|null Group for the first matching journal, or null if no such journal or group is available.
     */
    public function getCreditTransactionGroup(Account $account): ?TransactionGroup;

    /**
     * List inactive accounts of the specified types for the repository user.
     *
     * @param list<string> $types Stored type names to select; empty allows every type.
     *
     * @return Collection<int, Account> Inactive matching accounts with role metadata loaded, sorted by type, order and name.
     */
    public function getInactiveAccountsByType(array $types): Collection;

    /**
     * Get account location, if any.
     *
     * @param Account $account Account whose polymorphic locations are queried.
     *
     * @return Location|null First location record, or null when none is attached.
     */
    public function getLocation(Account $account): ?Location;

    /**
     * Return meta value for account. Null if not found.
     *
     * @param Account $account Account holding the metadata entries.
     * @param string $field Metadata name, such as currency_id or account_role, matched case-insensitively.
     *
     * @return string|null The matching value as a string if exactly one entry matches; null for zero or multiple matches.
     */
    public function getMetaValue(Account $account, string $field): ?string;

    /**
     * Get note text or null.
     *
     * @param Account $account Account whose attached notes are queried.
     *
     * @return string|null First attached note’s text, or null when there is no note.
     */
    public function getNoteText(Account $account): ?string;

    /**
     * Find the first opening-balance journal with a posting for the account.
     *
     * @param Account $account Account whose postings identify the opening-balance journal.
     *
     * @return TransactionJournal|null Journal with the opening-balance transaction type, or null if none is found.
     */
    public function getOpeningBalance(Account $account): ?TransactionJournal;

    /**
     * Returns the amount of the opening balance for this account.
     *
     * @param Account $account Account whose posting supplies the amount.
     * @param bool $convertToPrimary Whether to read the posting’s primary-currency amount rather than its original amount.
     *
     * @return string|null Signed amount as a decimal string; primary-currency mode uses '0' if the converted amount is missing. Null means no journal or account posting was found.
     */
    public function getOpeningBalanceAmount(Account $account, bool $convertToPrimary): ?string;

    /**
     * Return date of opening balance as string or null.
     *
     * @param Account $account Account whose opening-balance or liability-credit posting is used.
     *
     * @return string|null Journal date formatted as YYYY-MM-DD HH:MM:SS, or null if no such journal exists.
     */
    public function getOpeningBalanceDate(Account $account): ?string;

    /**
     * Resolve the group containing the account’s opening-balance journal.
     *
     * @param Account $account Account whose opening-balance posting should be located.
     *
     * @return TransactionGroup|null Opening-balance transaction group, or null if the opening journal or its group does not exist.
     */
    public function getOpeningBalanceGroup(Account $account): ?TransactionGroup;

    /**
     * List piggy banks linked to the account.
     *
     * @param Account $account Account whose piggy-bank relationship is queried.
     *
     * @return Collection<int, PiggyBank> Savings goals funded through this account, empty when none are linked.
     */
    public function getPiggyBanks(Account $account): Collection;

    /**
     * Find or create the opposing reconciliation account.
     *
     * @param Account $account Asset account to reconcile; other account types raise FireflyException.
     *
     * @return Account Existing or newly created reconciliation account for the asset account and its currency, defaulting to the primary currency if unset.
     */
    public function getReconciliation(Account $account): Account;

    /**
     * Resolve currency records for the account’s existing postings.
     *
     * @param Account $account Account whose ordinary transaction_currency_id values are examined.
     *
     * @return Collection<int, TransactionCurrency> Distinct currencies used as the main currency on the account’s postings; foreign-currency IDs alone do not qualify.
     */
    public function getUsedCurrencies(Account $account): Collection;

    /**
     * Determine whether an account belongs to a supported liability type.
     *
     * @param Account $account Account whose related type is checked.
     *
     * @return bool True for credit-card, loan, debt or mortgage accounts; false for any other type.
     */
    public function isLiability(Account $account): bool;

    /**
     * Find the largest display position in the account type’s ordering group.
     *
     * @param string $type Stored account type name that selects the related ordering group, with special accounts as the fallback.
     *
     * @return int Largest order in the selected group for the repository user, or zero if no accounts match.
     */
    public function maxOrder(string $type): int;

    /**
     * Returns the date of the very first transaction in this account.
     *
     * @param Account $account Account whose transaction postings are searched.
     *
     * @return TransactionJournal|null Earliest journal by date, breaking ties by descending order and ascending ID; null if none is found.
     */
    public function oldestJournal(Account $account): ?TransactionJournal;

    /**
     * Returns the date of the very first transaction in this account.
     *
     * @param Account $account Account whose oldest journal is queried.
     *
     * @return Carbon|null Date of that journal as Carbon, or null when none is found.
     */
    public function oldestJournalDate(Account $account): ?Carbon;

    /**
     * Fetch a projection of the account’s postings for an inclusive timestamp interval.
     *
     * @param Account $account Account whose transaction postings are selected.
     * @param Carbon $start Inclusive lower bound on journal date and time.
     * @param Carbon $end Inclusive upper bound on journal date and time.
     *
     * @return list<array<string, mixed>> Posting rows with the journal date and type, signed amounts, primary-currency amount, and main and foreign currency details.
     */
    public function periodCollection(Account $account, Carbon $start, Carbon $end): array;

    /**
     * Reset order types of the mentioned accounts.
     *
     * @return void No value; saves consecutive order values for active accounts in each set and clears nonzero order for inactive or other applicable accounts.
     */
    public function resetAccountOrder(): void;

    /**
     * Find active accounts whose name contains every space-delimited search fragment.
     *
     * @param string $query Name search fragments; an empty string applies no name filter.
     * @param list<string> $types Stored type names to allow; empty allows all types.
     * @param int $limit Maximum number of matching accounts to fetch.
     *
     * @return Collection<int, Account> Active matches with account type loaded, capped at the requested limit.
     */
    public function searchAccount(string $query, array $types, int $limit): Collection;

    /**
     * Search account names without requiring an active account.
     *
     * @param string $query Name search fragments separated by spaces; all must match, or pass an empty string for all names.
     * @param list<string> $types Stored type names to allow; empty allows all types.
     * @param int $limit Maximum number of matching accounts to fetch.
     *
     * @return Collection<int, Account> Matching active and inactive accounts with account types loaded.
     */
    public function searchAccountIncludingInactive(string $query, array $types, int $limit): Collection;

    /**
     * Search the user’s active accounts by fragments of IBAN or account-number metadata.
     *
     * @param string $query Space-delimited fragments; each must occur in the IBAN or account_number metadata, and an empty string skips the text filter.
     * @param list<string> $types Stored account type names to allow; empty allows all types.
     * @param int $limit Maximum number of matching accounts to fetch.
     *
     * @return Collection<int, Account> Distinct active matches with account type and metadata loaded.
     */
    public function searchAccountNr(string $query, array $types, int $limit): Collection;

    /**
     * Create an account for the repository user through the account factory.
     *
     * @param array<string, mixed> $data Account creation attributes, including name, type ID or name, and optional currency, account role, opening balance and metadata.
     *
     * @return Account Account persisted by the factory.
     */
    public function store(array $data): Account;

    /**
     * Apply account changes through the account update service.
     *
     * @param Account $account Persisted account to change.
     * @param array<string, mixed> $data Change set keyed by account field, such as name, active, IBAN, currency ID or code, virtual balance, notes and grouping.
     *
     * @return Account Account after the service applies the supplied changes.
     */
    public function update(Account $account, array $data): Account;
}
