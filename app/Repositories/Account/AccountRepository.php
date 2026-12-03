<?php

/**
 * AccountRepository.php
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
use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Factory\AccountFactory;
use FireflyIII\Models\Account;
use FireflyIII\Models\AccountMeta;
use FireflyIII\Models\AccountType;
use FireflyIII\Models\Attachment;
use FireflyIII\Models\Location;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Models\TransactionGroup;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Services\Internal\Destroy\AccountDestroyService;
use FireflyIII\Services\Internal\Update\AccountUpdateService;
use FireflyIII\Support\Facades\Amount;
use FireflyIII\Support\Facades\Steam;
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Override;

use function Safe\json_encode;

/**
 * Class AccountRepository.
 */
final class AccountRepository implements AccountRepositoryInterface, UserGroupInterface
{
    use UserGroupTrait;

    /**
     * Count accounts owned by the repository user whose stored account type is in the supplied list.
     *
     * @param list<string> $types Stored account type names to include, such as Asset account or Expense account; an empty list matches none.
     *
     * @return int Number of matching accounts, including inactive ones.
     */
    #[Override]
    public function count(array $types): int
    {
        return $this->user->accounts()->accountTypeIn($types)->count();
    }

    /**
     * Moved here from account CRUD.
     *
     * @param Account $account Account to remove.
     * @param Account|null $moveTo Replacement account for transactions that can be moved, or null to supply no replacement.
     *
     * @return true True once the destruction service completes; failures can throw instead of returning false.
     */
    #[Override]
    public function destroy(Account $account, ?Account $moveTo): bool
    {
        /** @var AccountDestroyService $service */
        $service = app(AccountDestroyService::class);
        $service->destroy($account, $moveTo);

        return true;
    }

    /**
     * Find account with same name OR same IBAN or both, but not the same type or ID.
     *
     * @param Collection<int, Account> $accounts Accounts to keep and check by exact name, then by IBAN when no same-name account exists.
     *
     * @return Collection<int, Account> Input accounts with each first matching duplicate inserted directly after its original; duplicate rows are not deduplicated.
     */
    #[Override]
    public function expandWithDoubles(Collection $accounts): Collection
    {
        $result = new Collection();

        /** @var Account $account */
        foreach ($accounts as $account) {
            $byName = $this->user->accounts()->where('name', $account->name)->where('id', '!=', $account->id)->first();
            if (null !== $byName) {
                $result->push($account);
                $result->push($byName);

                continue;
            }
            if (null !== $account->iban) {
                $byIban = $this->user->accounts()->where('iban', $account->iban)->where('id', '!=', $account->id)->first();
                if (null !== $byIban) {
                    $result->push($account);
                    $result->push($byIban);

                    continue;
                }
            }
            $result->push($account);
        }

        return $result;
    }

    /**
     * Look up an account by ID within the repository user's accounts.
     *
     * @deprecated
     *
     * @param int $accountId Database ID of the account.
     *
     * @return Account|null Account if owned by the repository user, otherwise null.
     */
    #[Override]
    public function find(int $accountId): ?Account
    {
        /** @var null|Account */
        return $this->user->accounts()->find($accountId);
    }

    /**
     * Match a user’s active account by its exact account-number metadata.
     *
     * @param string $number Account number to compare against the stored JSON-encoded account_number value.
     * @param list<string> $types Stored account type names to allow; empty means any type.
     *
     * @return Account|null First active account with the exact number and an allowed type, or null if none matches.
     */
    #[Override]
    public function findByAccountNumber(string $number, array $types): ?Account
    {
        $dbQuery = $this->user->accounts()
            ->leftJoin('account_meta', 'accounts.id', '=', 'account_meta.account_id')
            ->where('accounts.active', true)
            ->where(static function (EloquentBuilder $q1) use ($number): void {
                $json = json_encode($number);
                $q1->where('account_meta.name', '=', 'account_number');
                $q1->where('account_meta.data', '=', $json);
            })
        ;

        if (0 !== count($types)) {
            $dbQuery->leftJoin('account_types', 'accounts.account_type_id', '=', 'account_types.id');
            $dbQuery->whereIn('account_types.type', $types);
        }

        /** @var null|Account */
        return $dbQuery->first(['accounts.*']);
    }

    /**
     * Find a user account with an exact, nonempty IBAN after removing spaces from the input.
     *
     * @param string $iban IBAN to normalize and compare with the stored value.
     * @param list<string> $types Stored account type names to allow; empty means any type.
     *
     * @return Account|null First matching account, including inactive accounts, or null if none has that IBAN and type.
     */
    #[Override]
    public function findByIbanNull(string $iban, array $types): ?Account
    {
        $iban  = Steam::filterSpaces($iban);
        $query = $this->user->accounts()->where('iban', '!=', '')->whereNotNull('iban');

        if (0 !== count($types)) {
            $query->leftJoin('account_types', 'accounts.account_type_id', '=', 'account_types.id');
            $query->whereIn('account_types.type', $types);
        }

        /** @var null|Account */
        return $query->where('iban', $iban)->first(['accounts.*']);
    }

    /**
     * Find a user account with the supplied name and optional type restriction.
     *
     * @param string $name Account name to match using database equality.
     * @param list<string> $types Stored account type names to allow; empty means any type.
     *
     * @return Account|null First account matching the name and allowed types, regardless of active status, or null when none matches.
     */
    #[Override]
    public function findByName(string $name, array $types): ?Account
    {
        $query   = $this->user->accounts();

        if (0 !== count($types)) {
            $query->leftJoin('account_types', 'accounts.account_type_id', '=', 'account_types.id');
            $query->whereIn('account_types.type', $types);
        }
        Log::debug(sprintf('Searching for account named "%s" (of user #%d) of the following type(s)', $name, $this->user->id), ['types' => $types]);

        $query->where('accounts.name', $name);

        /** @var null|Account $account */
        $account = $query->first(['accounts.*']);
        if (null === $account) {
            Log::debug(sprintf('There is no account with name "%s" of types', $name), $types);

            return null;
        }
        Log::debug(sprintf('Found #%d (%s) with type id %d', $account->id, $account->name, $account->account_type_id));

        return $account;
    }

    /**
     * Resolve an account ID across the current financial administration.
     *
     * @param int $accountId Database ID of the account to find in the user group.
     *
     * @return Account|null Matching account in the repository’s user group, or null if missing or outside the group.
     */
    #[Override]
    public function findForGroup(int $accountId): ?Account
    {
        /** @var null|Account */
        return $this->userGroup->accounts()->find($accountId);
    }

    /**
     * Resolve the currency configured in a compatible account’s metadata.
     *
     * @param Account $account Account whose type and currency_id metadata determine whether it has a configured currency.
     *
     * @return TransactionCurrency|null Configured currency, or null when the type does not support this metadata or no positive currency ID is available.
     */
    #[Override]
    public function getAccountCurrency(Account $account): ?TransactionCurrency
    {
        $type       = $account->accountType->type;
        $list       = config('firefly.valid_currency_account_types');

        // return null if not in this list.
        if (!in_array($type, $list, true)) {
            return null;
        }
        $currencyId = (int) $this->getMetaValue($account, 'currency_id');
        if ($currencyId > 0) {
            return Amount::getTransactionCurrencyById($currencyId);
        }

        return null;
    }

    /**
     * List the repository user’s accounts for a set of IDs.
     *
     * @param list<int> $accountIds Database account IDs to include; empty selects every account owned by the user.
     *
     * @return Collection<int, Account> Matching accounts ordered by display order, active status and name.
     */
    #[Override]
    public function getAccountsById(array $accountIds): Collection
    {
        $query = $this->user->accounts();

        if (0 !== count($accountIds)) {
            $query->whereIn('accounts.id', $accountIds);
        }
        $query->orderBy('accounts.order', 'ASC');
        $query->orderBy('accounts.active', 'DESC');
        $query->orderBy('accounts.name', 'ASC');

        return $query->get(['accounts.*']);
    }

    /**
     * List accounts for a set of IDs across the current financial administration.
     *
     * @param list<int> $accountIds Database account IDs to include; empty selects all accounts belonging to the group.
     *
     * @return Collection<int, Account> Matching group accounts ordered by display order, active status and name.
     */
    #[Override]
    public function getAccountsByIdForGroup(array $accountIds): Collection
    {
        $query = $this->userGroup->accounts();

        if (0 !== count($accountIds)) {
            $query->whereIn('accounts.id', $accountIds);
        }
        $query->orderBy('accounts.order', 'ASC');
        $query->orderBy('accounts.active', 'DESC');
        $query->orderBy('accounts.name', 'ASC');

        return $query->get(['accounts.*']);
    }

    /**
     * List the repository user’s accounts with optional type, status, text and object-group filters.
     *
     * @param list<string> $types Stored account type names; empty does not restrict type.
     * @param list<array{string, string}>|null $sort Column and direction pairs; invalid columns are ignored and null, empty or entirely invalid sorting uses the default order.
     * @param array<string, mixed>|null $filter Field-keyed filters such as name text, account_number_and_iban text, or object_group_id (zero for ungrouped); null applies no text or group filters.
     * @param bool|null $filterActive True for active only, false for inactive only, or null for both.
     *
     * @return Collection<int, Account> User accounts satisfying the supplied filters in the requested or default order.
     */
    #[Override]
    public function getAccountsByType(array $types, ?array $sort = [], ?array $filter = [], ?bool $filterActive = null): Collection
    {
        $res     = array_intersect([
            AccountTypeEnum::ASSET->value,
            AccountTypeEnum::MORTGAGE->value,
            AccountTypeEnum::LOAN->value,
            AccountTypeEnum::DEBT->value,
        ], $types);
        $query   = $this->user->accounts();
        if (0 !== count($types)) {
            $query->accountTypeIn($types);
        }
        if (null !== $filterActive) {
            $query->where('accounts.active', $filterActive);
        }

        // add sort parameters
        $allowed = config('firefly.allowed_db_sort_parameters.Account', []);
        $sorted  = 0;
        $sort   ??= [];
        $filter ??= [];
        if (0 !== count($sort)) {
            foreach ($sort as $param) {
                // basic sort:
                if (in_array($param[0], $allowed, true)) {
                    $query->orderBy($param[0], $param[1]);
                    ++$sorted;
                }
            }
        }
        // add filter parameters.
        $allowed = config('firefly.allowed_filter_parameters.Account', []);
        if (0 !== count($filter)) {
            foreach ($filter as $field => $search) {
                if ('object_group_id' === $field) {
                    // left join object_groupables ON object_groupables.object_groupable_id = accounts.id AND object_groupables.object_groupable_type = "FireflyIII\\Models\\Account"
                    // where object_groupables.object_group_id=1
                    $query->leftJoin('object_groupables', function (JoinClause $join): void {
                        $join->on('accounts.id', '=', 'object_groupables.object_groupable_id');
                        $join->on('object_groupables.object_groupable_type', '=', DB::raw("'FireflyIII\\\\Models\\\\Account'"));
                    });
                    $search = (int) $search;
                    if (0 !== $search) {
                        $query->where('object_groupables.object_group_id', $search);
                    }
                    if (0 === $search) {
                        $query->whereNull('object_groupables.object_group_id');
                    }

                    continue;
                }

                if ('account_number_and_iban' === $field) {
                    $query->leftJoin('account_meta', function (JoinClause $join): void {
                        $join->on('accounts.id', '=', 'account_meta.account_id');
                        $join->on('account_meta.name', '=', DB::raw("'account_number'"));
                    });

                    $query->where(function (EloquentBuilder $q1) use ($search): void {
                        $q1->whereLike('account_meta.data', sprintf('%%%s%%', $search));
                        $q1->orWhereLike('accounts.iban', sprintf('%%%s%%', $search));
                    });

                    continue;
                }
                if (in_array($field, $allowed, true)) {
                    if ('' !== (string) $search) {
                        $query->whereLike(sprintf('accounts.%s', $field), sprintf('%%%s%%', $search));
                    }
                }
            }
        }

        if (0 === $sorted) {
            if (0 !== count($res)) {
                $query->orderBy('accounts.order', 'ASC');
            }
            $query->orderBy('accounts.active', 'DESC');
            $query->orderBy('accounts.name', 'ASC');
            $query->orderBy('accounts.account_type_id', 'ASC');
            $query->orderBy('accounts.id', 'ASC');
        }

        // add post-db filter:

        return $query->get(['accounts.*']);
    }

    /**
     * List accounts by type across the repository’s financial administration.
     *
     * @param list<string> $types Stored account type names; empty means all types.
     * @param list<array{string, string}> $sort Column and direction pairs; an empty or entirely invalid list uses the default order. The declared null input is not handled by count().
     *
     * @return Collection<int, Account> Group accounts of the selected types, sorted as requested or by the default order.
     */
    #[Override]
    public function getAccountsByTypeForGroup(array $types, ?array $sort = []): Collection
    {
        $res     = array_intersect([
            AccountTypeEnum::ASSET->value,
            AccountTypeEnum::MORTGAGE->value,
            AccountTypeEnum::LOAN->value,
            AccountTypeEnum::DEBT->value,
        ], $types);
        $query   = $this->userGroup->accounts();
        if (0 !== count($types)) {
            $query->accountTypeIn($types);
        }

        // add sort parameters
        $allowed = config('firefly.allowed_db_sort_parameters.Account', []);
        $sorted  = 0;
        if (0 !== count($sort)) {
            foreach ($sort as $param) {
                if (in_array($param[0], $allowed, true)) {
                    $query->orderBy($param[0], $param[1]);
                    ++$sorted;
                }
            }
        }

        if (0 === $sorted) {
            if (0 !== count($res)) {
                $query->orderBy('accounts.order', 'ASC');
            }
            $query->orderBy('accounts.active', 'DESC');
            $query->orderBy('accounts.name', 'ASC');
            $query->orderBy('accounts.account_type_id', 'ASC');
            $query->orderBy('accounts.id', 'ASC');
        }

        return $query->get(['accounts.*']);
    }

    /**
     * Return account type or null if not found.
     *
     * @param string $type Account type name; its initial character is uppercased before querying.
     *
     * @return AccountType|null Type record with that name, or null if the type is not defined.
     */
    #[Override]
    public function getAccountTypeByType(string $type): ?AccountType
    {
        return AccountType::whereType(ucfirst($type))->first();
    }

    /**
     * List active accounts of the specified types for the repository user.
     *
     * @param list<string> $types Stored type names to select; empty allows every type.
     *
     * @return Collection<int, Account> Active matching accounts with role metadata and attachments loaded, sorted by type, order and name.
     */
    #[Override]
    public function getActiveAccountsByType(array $types): Collection
    {
        $query = $this->user->accounts()
            ->with([
                'accountmeta' => static function (HasMany $query): void {
                    $query->where('name', 'account_role');
                },
                'attachments',
            ])
        ;
        if (0 !== count($types)) {
            $query->accountTypeIn($types);
        }
        $query->where('active', true);
        $query->orderBy('accounts.account_type_id', 'ASC');
        $query->orderBy('accounts.order', 'ASC');
        $query->orderBy('accounts.name', 'ASC');

        return $query->get(['accounts.*']);
    }

    /**
     * Read an account’s attachments with note and file status information.
     *
     * @param Account $account Account whose file attachments should be loaded.
     *
     * @return Collection<int, Attachment> Account attachments augmented with file_exists and notes_text for display.
     */
    #[Override]
    public function getAttachments(Account $account): Collection
    {
        $set  = $account->attachments()->get();

        /** @var Storage $disk */
        $disk = Storage::disk('upload');

        return $set->each(static function (Attachment $attachment) use ($disk): Attachment {
            $notes                   = $attachment->notes()->first();
            $attachment->file_exists = $disk->exists($attachment->fileName());
            $attachment->notes_text  = null !== $notes ? $notes->text : '';

            return $attachment;
        });
    }

    /**
     * Resolve or create the repository user's cash account.
     *
     * @throws FireflyException
     *
     * @return Account The user’s Cash account model, created if it did not already exist.
     */
    #[Override]
    public function getCashAccount(): Account
    {
        /** @var AccountType $type */
        $type    = AccountType::query()->where('type', AccountTypeEnum::CASH->value)->first();

        /** @var AccountFactory $factory */
        $factory = app(AccountFactory::class);
        $factory->setUser($this->user);

        return $factory->findOrCreate('Cash account', $type->type);
    }

    /**
     * Find the transaction group containing the account’s liability-credit journal.
     *
     * @param Account $account Account used to locate a posting in a liability-credit journal.
     *
     * @return TransactionGroup|null Group for the first matching journal, or null if no such journal or group is available.
     */
    #[Override]
    public function getCreditTransactionGroup(Account $account): ?TransactionGroup
    {
        $journal = TransactionJournal::leftJoin('transactions', 'transactions.transaction_journal_id', '=', 'transaction_journals.id')
            ->where('transactions.account_id', $account->id)
            ->transactionTypes([TransactionTypeEnum::LIABILITY_CREDIT->value])
            ->first(['transaction_journals.*'])
        ;

        return $journal?->transactionGroup;
    }

    /**
     * List inactive accounts of the specified types for the repository user.
     *
     * @param list<string> $types Stored type names to select; empty allows every type.
     *
     * @return Collection<int, Account> Inactive matching accounts with role metadata loaded, sorted by type, order and name.
     */
    #[Override]
    public function getInactiveAccountsByType(array $types): Collection
    {
        $query = $this->user->accounts()
            ->with(['accountmeta' => static function (HasMany $query): void {
                $query->where('name', 'account_role');
            }])
        ;
        if (0 !== count($types)) {
            $query->accountTypeIn($types);
        }
        $query->where('active', 0);
        $query->orderBy('accounts.account_type_id', 'ASC');
        $query->orderBy('accounts.order', 'ASC');
        $query->orderBy('accounts.name', 'ASC');

        return $query->get(['accounts.*']);
    }

    /**
     * Read the first saved location on an account.
     *
     * @param Account $account Account whose polymorphic locations are queried.
     *
     * @return Location|null First location record, or null when none is attached.
     */
    #[Override]
    public function getLocation(Account $account): ?Location
    {
        /** @var null|Location */
        return $account->locations()->first();
    }

    /**
     * Return meta value for account. Null if not found.
     *
     * @param Account $account Account holding the metadata entries.
     * @param string $field Metadata name, such as currency_id or account_role, matched case-insensitively.
     *
     * @return string|null The matching value as a string if exactly one entry matches; null for zero or multiple matches.
     */
    #[Override]
    public function getMetaValue(Account $account, string $field): ?string
    {
        $result = $account->accountMeta->filter(static fn (AccountMeta $meta): bool => strtolower($meta->name) === strtolower($field));
        if (0 === $result->count()) {
            return null;
        }
        if (1 === $result->count()) {
            return (string) $result->first()->data;
        }

        return null;
    }

    /**
     * Get note text or null.
     *
     * @param Account $account Account whose attached notes are queried.
     *
     * @return string|null First attached note’s text, or null when there is no note.
     */
    #[Override]
    public function getNoteText(Account $account): ?string
    {
        return $account->notes()->first()?->text;
    }

    /**
     * Find the first opening-balance journal with a posting for the account.
     *
     * @param Account $account Account whose postings identify the opening-balance journal.
     *
     * @return TransactionJournal|null Journal with the opening-balance transaction type, or null if none is found.
     */
    #[Override]
    public function getOpeningBalance(Account $account): ?TransactionJournal
    {
        return TransactionJournal::leftJoin('transactions', 'transactions.transaction_journal_id', '=', 'transaction_journals.id')
            ->where('transactions.account_id', $account->id)
            ->transactionTypes([TransactionTypeEnum::OPENING_BALANCE->value])
            ->first(['transaction_journals.*'])
        ;
    }

    /**
     * Returns the amount of the opening balance for this account.
     *
     * @param Account $account Account whose posting supplies the amount.
     * @param bool $convertToPrimary Whether to read the posting’s primary-currency amount rather than its original amount.
     *
     * @return string|null Signed amount as a decimal string; primary-currency mode uses '0' if the converted amount is missing. Null means no journal or account posting was found.
     */
    #[Override]
    public function getOpeningBalanceAmount(Account $account, bool $convertToPrimary): ?string
    {
        $journal     = TransactionJournal::leftJoin('transactions', 'transactions.transaction_journal_id', '=', 'transaction_journals.id')
            ->where('transactions.account_id', $account->id)
            ->transactionTypes([TransactionTypeEnum::OPENING_BALANCE->value, TransactionTypeEnum::LIABILITY_CREDIT->value])
            ->first(['transaction_journals.*'])
        ;
        if (null === $journal) {
            return null;
        }
        $transaction = $journal->transactions()->where('account_id', $account->id)->first();
        if (null === $transaction) {
            return null;
        }
        if ($convertToPrimary) {
            return $transaction->native_amount ?? '0';
        }

        return $transaction->amount;
    }

    /**
     * Return date of opening balance as string or null.
     *
     * @param Account $account Account whose opening-balance or liability-credit posting is used.
     *
     * @return string|null Journal date formatted as YYYY-MM-DD HH:MM:SS, or null if no such journal exists.
     */
    #[Override]
    public function getOpeningBalanceDate(Account $account): ?string
    {
        return TransactionJournal::leftJoin('transactions', 'transactions.transaction_journal_id', '=', 'transaction_journals.id')
            ->where('transactions.account_id', $account->id)
            ->transactionTypes([TransactionTypeEnum::OPENING_BALANCE->value, TransactionTypeEnum::LIABILITY_CREDIT->value])
            ->first(['transaction_journals.*'])
            ?->date->format('Y-m-d H:i:s')
        ;
    }

    /**
     * Resolve the group containing the account’s opening-balance journal.
     *
     * @param Account $account Account whose opening-balance posting should be located.
     *
     * @return TransactionGroup|null Opening-balance transaction group, or null if the opening journal or its group does not exist.
     */
    #[Override]
    public function getOpeningBalanceGroup(Account $account): ?TransactionGroup
    {
        $journal = $this->getOpeningBalance($account);

        return $journal?->transactionGroup;
    }

    /**
     * List piggy banks linked to the account.
     *
     * @param Account $account Account whose piggy-bank relationship is queried.
     *
     * @return Collection<int, PiggyBank> Savings goals funded through this account, empty when none are linked.
     */
    #[Override]
    public function getPiggyBanks(Account $account): Collection
    {
        return $account->piggyBanks()->get();
    }

    /**
     * Resolve or create the currency-specific companion account used to reconcile an asset account.
     *
     * @throws FireflyException
     *
     * @param Account $account Asset account to reconcile; other account types raise FireflyException.
     *
     * @return Account Existing or newly created reconciliation account for the asset account and its currency, defaulting to the primary currency if unset.
     */
    #[Override]
    public function getReconciliation(Account $account): Account
    {
        if (AccountTypeEnum::ASSET->value !== $account->accountType->type) {
            throw new FireflyException(sprintf('%s is not an asset account.', $account->name));
        }
        $currency = $this->getAccountCurrency($account) ?? Amount::getPrimaryCurrency();
        $name     = trans('firefly.reconciliation_account_name', ['name' => $account->name, 'currency' => $currency->code]);

        /** @var AccountType $type */
        $type     = AccountType::query()->where('type', AccountTypeEnum::RECONCILIATION->value)->first();

        /** @var null|Account $current */
        $current  = $this->user->accounts()->where('account_type_id', $type->id)->where('name', $name)->first();

        if (null !== $current) {
            return $current;
        }

        $data     = [
            'account_type_id'   => null,
            'account_type_name' => AccountTypeEnum::RECONCILIATION->value,
            'active'            => true,
            'name'              => $name,
            'currency_id'       => $currency->id,
            'currency_code'     => $currency->code,
        ];

        /** @var AccountFactory $factory */
        $factory  = app(AccountFactory::class);
        $factory->setUser($account->user);

        return $factory->create($data);
    }

    /**
     * Resolve currency records for the account’s existing postings.
     *
     * @param Account $account Account whose ordinary transaction_currency_id values are examined.
     *
     * @return Collection<int, TransactionCurrency> Distinct currencies used as the main currency on the account’s postings; foreign-currency IDs alone do not qualify.
     */
    #[Override]
    public function getUsedCurrencies(Account $account): Collection
    {
        $info        = $account->transactions()->distinct()->groupBy('transaction_currency_id')->get(['transaction_currency_id'])->toArray();
        $currencyIds = [];
        foreach ($info as $entry) {
            $currencyIds[] = (int) $entry['transaction_currency_id'];
        }
        $currencyIds = array_unique($currencyIds);

        return TransactionCurrency::query()->whereIn('id', $currencyIds)->get();
    }

    /**
     * Determine whether an account belongs to a supported liability type.
     *
     * @param Account $account Account whose related type is checked.
     *
     * @return bool True for credit-card, loan, debt or mortgage accounts; false for any other type.
     */
    #[Override]
    public function isLiability(Account $account): bool
    {
        return in_array(
            $account->accountType->type,
            [AccountTypeEnum::CREDITCARD->value, AccountTypeEnum::LOAN->value, AccountTypeEnum::DEBT->value, AccountTypeEnum::MORTGAGE->value],
            true
        );
    }

    /**
     * Find the largest display position in the account type’s ordering group.
     *
     * @param string $type Stored account type name that selects the related ordering group, with special accounts as the fallback.
     *
     * @return int Largest order in the selected group for the repository user, or zero if no accounts match.
     */
    #[Override]
    public function maxOrder(string $type): int
    {
        $sets     = [
            AccountTypeEnum::ASSET->value    => [AccountTypeEnum::DEFAULT->value, AccountTypeEnum::ASSET->value],
            AccountTypeEnum::EXPENSE->value  => [AccountTypeEnum::EXPENSE->value, AccountTypeEnum::BENEFICIARY->value],
            AccountTypeEnum::REVENUE->value  => [AccountTypeEnum::REVENUE->value],
            AccountTypeEnum::LOAN->value     => [
                AccountTypeEnum::LOAN->value,
                AccountTypeEnum::DEBT->value,
                AccountTypeEnum::CREDITCARD->value,
                AccountTypeEnum::MORTGAGE->value,
            ],
            AccountTypeEnum::DEBT->value     => [
                AccountTypeEnum::LOAN->value,
                AccountTypeEnum::DEBT->value,
                AccountTypeEnum::CREDITCARD->value,
                AccountTypeEnum::MORTGAGE->value,
            ],
            AccountTypeEnum::MORTGAGE->value => [
                AccountTypeEnum::LOAN->value,
                AccountTypeEnum::DEBT->value,
                AccountTypeEnum::CREDITCARD->value,
                AccountTypeEnum::MORTGAGE->value,
            ],
        ];
        if (array_key_exists(ucfirst($type), $sets)) {
            $order = (int) $this->getAccountsByType($sets[ucfirst($type)])->max('order');
            Log::debug(sprintf('Return max order of "%s" set: %d', $type, $order));

            return $order;
        }
        $specials = [
            AccountTypeEnum::CASH->value,
            AccountTypeEnum::INITIAL_BALANCE->value,
            AccountTypeEnum::IMPORT->value,
            AccountTypeEnum::RECONCILIATION->value,
        ];

        $order    = (int) $this->getAccountsByType($specials)->max('order');
        Log::debug(sprintf('Return max order of "%s" set (specials!): %d', $type, $order));

        return $order;
    }

    /**
     * Returns the date of the very first transaction in this account.
     *
     * @param Account $account Account whose transaction postings are searched.
     *
     * @return TransactionJournal|null Earliest journal by date, breaking ties by descending order and ascending ID; null if none is found.
     */
    #[Override]
    public function oldestJournal(Account $account): ?TransactionJournal
    {
        /** @var null|TransactionJournal $first */
        $first = $account
            ->transactions()
            ->leftJoin('transaction_journals', 'transaction_journals.id', '=', 'transactions.transaction_journal_id')
            ->orderBy('transaction_journals.date', 'ASC')
            ->orderBy('transaction_journals.order', 'DESC')
            ->where('transaction_journals.user_id', $this->user->id)
            ->orderBy('transaction_journals.id', 'ASC') // ASC, because the oldest must come FIRST
            ->first(['transaction_journals.id'])
        ;
        if (null !== $first) {
            /** @var null|TransactionJournal */
            return TransactionJournal::find($first->id);
        }

        return null;
    }

    /**
     * Returns the date of the very first transaction in this account.
     *
     * @param Account $account Account whose oldest journal is queried.
     *
     * @return Carbon|null Date of that journal as Carbon, or null when none is found.
     */
    #[Override]
    public function oldestJournalDate(Account $account): ?Carbon
    {
        $journal = $this->oldestJournal($account);

        return $journal?->date;
    }

    /**
     * Fetch a projection of the account’s postings for an inclusive timestamp interval.
     *
     * @param Account $account Account whose transaction postings are selected.
     * @param Carbon $start Inclusive lower bound on journal date and time.
     * @param Carbon $end Inclusive upper bound on journal date and time.
     *
     * @return list<array<string, mixed>> Posting rows with the journal date and type, signed amounts, primary-currency amount, and main and foreign currency details.
     */
    #[Override]
    public function periodCollection(Account $account, Carbon $start, Carbon $end): array
    {
        Log::debug(sprintf('periodCollection(#%d, %s, %s)', $account->id, $start->format('Y-m-d'), $end->format('Y-m-d')));

        return $account
            ->transactions()
            ->leftJoin('transaction_journals', 'transaction_journals.id', '=', 'transactions.transaction_journal_id')
            ->leftJoin('transaction_types', 'transaction_types.id', '=', 'transaction_journals.transaction_type_id')
            ->leftJoin('transaction_currencies', 'transaction_currencies.id', '=', 'transactions.transaction_currency_id')
            ->leftJoin('transaction_currencies as foreign_currencies', 'foreign_currencies.id', '=', 'transactions.foreign_currency_id')
            ->where('transaction_journals.date', '>=', $start)
            ->where('transaction_journals.date', '<=', $end)
            ->get([
                // currencies
                'transaction_currencies.id as currency_id',
                'transaction_currencies.code as currency_code',
                'transaction_currencies.name as currency_name',
                'transaction_currencies.symbol as currency_symbol',
                'transaction_currencies.decimal_places as currency_decimal_places',

                // foreign
                'foreign_currencies.id as foreign_currency_id',
                'foreign_currencies.code as foreign_currency_code',
                'foreign_currencies.name as foreign_currency_name',
                'foreign_currencies.symbol as foreign_currency_symbol',
                'foreign_currencies.decimal_places as foreign_currency_decimal_places',

                // fields
                'transaction_journals.date',
                'transaction_types.type',
                'transaction_journals.transaction_currency_id',
                'transactions.amount',
                'transactions.native_amount as pc_amount',
                'transactions.foreign_amount',
            ])
            ->toArray()
        ;
    }

    /**
     * Normalize the repository user’s display order for assets and liabilities.
     *
     * @return void No value; saves consecutive order values for active accounts in each set and clears nonzero order for inactive or other applicable accounts.
     */
    #[Override]
    public function resetAccountOrder(): void
    {
        Log::debug('Now in resetAccountOrder()');
        $sets = [
            [AccountTypeEnum::ASSET->value],
            [AccountTypeEnum::LOAN->value, AccountTypeEnum::DEBT->value, AccountTypeEnum::CREDITCARD->value, AccountTypeEnum::MORTGAGE->value],
        ];
        foreach ($sets as $set) {
            $list  = $this->getAccountsByType($set);
            $index = 0;
            foreach ($list as $account) {
                if (false === $account->active) {
                    if (0 !== (int) $account->order) {
                        Log::debug(sprintf('Inactive account #%d ("%s"): order should be ZERO be but is %d.', $account->id, $account->name, $account->order));
                        $account->order = 0;
                        $account->save();
                    }

                    continue;
                }
                if ($index !== (int) $account->order) {
                    $account->order = $index;
                    $account->save();
                }
                ++$index;
            }
        }
        // reset the rest to zero.
        $all  = [
            AccountTypeEnum::DEFAULT->value,
            AccountTypeEnum::ASSET->value,
            AccountTypeEnum::LOAN->value,
            AccountTypeEnum::DEBT->value,
            AccountTypeEnum::CREDITCARD->value,
            AccountTypeEnum::MORTGAGE->value,
        ];
        $this->user->accounts()
            ->leftJoin('account_types', 'account_types.id', '=', 'accounts.account_type_id')
            ->where(function (EloquentBuilder $q1) use ($all): void {
                $q1->where('accounts.order', '!=', 0)->whereNotIn('account_types.type', $all);
            })
            ->update(['accounts.order' => 0])
        ;
    }

    /**
     * Find active accounts whose name contains every space-delimited search fragment.
     *
     * @param string $query Name search fragments; an empty string applies no name filter.
     * @param list<string> $types Stored type names to allow; empty allows all types.
     * @param int $limit Maximum number of matching accounts to fetch.
     *
     * @return Collection<int, Account> Active matches with account type loaded, capped at the requested limit.
     */
    #[Override]
    public function searchAccount(string $query, array $types, int $limit): Collection
    {
        $dbQuery = $this->user->accounts()
            ->where('active', true)
            ->orderBy('accounts.account_type_id', 'ASC')
            ->orderBy('accounts.order', 'ASC')
            ->orderBy('accounts.updated_at', 'DESC')
            ->orderBy('accounts.name', 'ASC')
            ->with(['accountType'])
        ;
        if ('' !== $query) {
            // split query on spaces just in case:
            $parts = explode(' ', $query);
            foreach ($parts as $part) {
                $search = sprintf('%%%s%%', $part);
                $dbQuery->whereLike('name', $search);
            }
        }
        if (0 !== count($types)) {
            $dbQuery->leftJoin('account_types', 'accounts.account_type_id', '=', 'account_types.id');
            $dbQuery->whereIn('account_types.type', $types);
        }

        return $dbQuery->take($limit)->get(['accounts.*']);
    }

    /**
     * Search account names without requiring an active account.
     *
     * @param string $query Name search fragments separated by spaces; all must match, or pass an empty string for all names.
     * @param list<string> $types Stored type names to allow; empty allows all types.
     * @param int $limit Maximum number of matching accounts to fetch.
     *
     * @return Collection<int, Account> Matching active and inactive accounts with account types loaded.
     */
    #[Override]
    public function searchAccountIncludingInactive(string $query, array $types, int $limit): Collection
    {
        $dbQuery = $this->user->accounts()
            ->orderBy('accounts.order', 'ASC')
            ->orderBy('accounts.account_type_id', 'ASC')
            ->orderBy('accounts.name', 'ASC')
            ->with(['accountType'])
        ;
        if ('' !== $query) {
            // split query on spaces just in case:
            $parts = explode(' ', $query);
            foreach ($parts as $part) {
                $search = sprintf('%%%s%%', $part);
                $dbQuery->whereLike('name', $search);
            }
        }
        if (0 !== count($types)) {
            $dbQuery->leftJoin('account_types', 'accounts.account_type_id', '=', 'account_types.id');
            $dbQuery->whereIn('account_types.type', $types);
        }

        return $dbQuery->take($limit)->get(['accounts.*']);
    }

    /**
     * Search the user’s active accounts by fragments of IBAN or account-number metadata.
     *
     * @param string $query Space-delimited fragments; each must occur in the IBAN or account_number metadata, and an empty string skips the text filter.
     * @param list<string> $types Stored account type names to allow; empty allows all types.
     * @param int $limit Maximum number of matching accounts to fetch.
     *
     * @return Collection<int, Account> Distinct active matches with account type and metadata loaded.
     */
    #[Override]
    public function searchAccountNr(string $query, array $types, int $limit): Collection
    {
        $dbQuery = $this->user->accounts()
            ->distinct()
            ->leftJoin('account_meta', 'accounts.id', '=', 'account_meta.account_id')
            ->where('accounts.active', true)
            ->orderBy('accounts.order', 'ASC')
            ->orderBy('accounts.account_type_id', 'ASC')
            ->orderBy('accounts.name', 'ASC')
            ->with(['accountType', 'accountMeta'])
        ;
        if ('' !== $query) {
            // split query on spaces just in case:
            $parts = explode(' ', $query);
            foreach ($parts as $part) {
                $search = sprintf('%%%s%%', $part);
                $dbQuery->where(static function (EloquentBuilder $q1) use ($search): void {
                    $q1->whereLike('accounts.iban', $search);
                    $q1->orWhere(static function (EloquentBuilder $q2) use ($search): void {
                        $q2->where('account_meta.name', '=', 'account_number');
                        $q2->whereLike('account_meta.data', $search);
                    });
                });
            }
        }
        if (0 !== count($types)) {
            $dbQuery->leftJoin('account_types', 'accounts.account_type_id', '=', 'account_types.id');
            $dbQuery->whereIn('account_types.type', $types);
        }

        return $dbQuery->take($limit)->get(['accounts.*']);
    }

    /**
     * Create an account for the repository user through the account factory.
     *
     * @throws FireflyException
     *
     * @param array<string, mixed> $data Account creation attributes, including name, type ID or name, and optional currency, account role, opening balance and metadata.
     *
     * @return Account Account persisted by the factory.
     */
    #[Override]
    public function store(array $data): Account
    {
        /** @var AccountFactory $factory */
        $factory = app(AccountFactory::class);
        $factory->setUser($this->user);

        return $factory->create($data);
    }

    /**
     * Apply account changes through the account update service.
     *
     * @throws FireflyException
     *
     * @param Account $account Persisted account to change.
     * @param array<string, mixed> $data Change set keyed by account field, such as name, active, IBAN, currency ID or code, virtual balance, notes and grouping.
     *
     * @return Account Account after the service applies the supplied changes.
     */
    #[Override]
    public function update(Account $account, array $data): Account
    {
        /** @var AccountUpdateService $service */
        $service = app(AccountUpdateService::class);

        return $service->update($account, $data);
    }
}
