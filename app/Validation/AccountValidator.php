<?php

/**
 * AccountValidator.php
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

namespace FireflyIII\Validation;

use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Models\Account;
use FireflyIII\Models\UserGroup;
use FireflyIII\Repositories\Account\AccountRepositoryInterface;
use FireflyIII\User;
use FireflyIII\Validation\Account\DepositValidation;
use FireflyIII\Validation\Account\LiabilityValidation;
use FireflyIII\Validation\Account\OBValidation;
use FireflyIII\Validation\Account\ReconciliationValidation;
use FireflyIII\Validation\Account\TransferValidation;
use FireflyIII\Validation\Account\WithdrawalValidation;
use Illuminate\Support\Facades\Log;
use Override;

/**
 * Class AccountValidator
 */
final class AccountValidator
{
    use DepositValidation;
    use LiabilityValidation;
    use OBValidation;
    use ReconciliationValidation;
    use TransferValidation;
    use WithdrawalValidation;

    public bool         $createMode  = false;
    public string       $destError   = 'No error yet.';
    public ?Account $destination     = null;
    public ?Account $source          = null;
    public string       $sourceError = 'No error yet.';
    private AccountRepositoryInterface $accountRepository;
    private array $combinations;
    private string $transactionType;

    /**
     * AccountValidator constructor.
     */
    public function __construct()
    {
        $this->combinations      = config('firefly.source_dests');
        $this->accountRepository = app(AccountRepositoryInterface::class);
    }

    /**
     * Returns the source account found by validateSource().
     *
     * @return Account|null The source account, or null when none was found.
     */
    public function getSource(): ?Account
    {
        return $this->source;
    }

    /**
     * Sets the destination account found during validation.
     *
     * @param Account|null $account The destination account, or null.
     *
     * @return void Nothing is returned.
     */
    public function setDestination(?Account $account): void
    {
        if (!$account instanceof Account) {
            Log::debug('AccountValidator destination is set to NULL');
        }
        if ($account instanceof Account) {
            Log::debug(sprintf('AccountValidator destination is set to #%d: "%s" (%s)', $account->id, $account->name, $account->accountType->type));
        }
        $this->destination = $account;
    }

    /**
     * Sets the source account found during validation.
     *
     * @param Account|null $account The source account, or null.
     *
     * @return void Nothing is returned.
     */
    public function setSource(?Account $account): void
    {
        if (!$account instanceof Account) {
            Log::debug('AccountValidator source is set to NULL');
        }
        if ($account instanceof Account) {
            Log::debug(sprintf('AccountValidator source is set to #%d: "%s" (%s)', $account->id, $account->name, $account->accountType->type));
        }
        $this->source = $account;
    }

    /**
     * Sets the transaction type that decides which accounts are valid.
     *
     * @param string $transactionType The type, such as "withdrawal" or "transfer"; the first letter is capitalised.
     *
     * @return void Nothing is returned.
     */
    public function setTransactionType(string $transactionType): void
    {
        Log::debug(sprintf('Transaction type for validator is now "%s".', ucfirst($transactionType)));
        $this->transactionType = ucfirst($transactionType);
    }

    /**
     * Sets the user whose accounts are searched.
     *
     * @param User $user The owner of the accounts.
     *
     * @return void Nothing is returned.
     */
    public function setUser(User $user): void
    {
        $this->accountRepository->setUser($user);
    }

    /**
     * Sets the financial administration whose accounts are searched.
     *
     * @param UserGroup $userGroup The financial administration.
     *
     * @return void Nothing is returned.
     */
    public function setUserGroup(UserGroup $userGroup): void
    {
        $this->accountRepository->setUserGroup($userGroup);
    }

    /**
     * Checks the destination account of a transaction for the transaction type.
     *
     * @param array<string, mixed> $array The submitted account fields, such as id, name, iban and number.
     *
     * @return bool True when the destination is valid; false otherwise, with the reason in destError (also when no source was validated first).
     */
    public function validateDestination(array $array): bool
    {
        Log::debug('Now in AccountValidator::validateDestination()', $array);
        if (!$this->source instanceof Account) {
            Log::error('Source is NULL, always FALSE.');
            $this->destError = 'No source account validation has taken place yet. Please do this first or overrule the object.';

            return false;
        }

        switch ($this->transactionType) {
            default:
                $this->destError = sprintf('AccountValidator::validateDestination cannot handle "%s", so it will always return false.', $this->transactionType);
                Log::error(sprintf('AccountValidator::validateDestination cannot handle "%s", so it will always return false.', $this->transactionType));

                $result          = false;

                break;

            case TransactionTypeEnum::WITHDRAWAL->value:
                $result          = $this->validateWithdrawalDestination($array);

                break;

            case TransactionTypeEnum::DEPOSIT->value:
                $result          = $this->validateDepositDestination($array);

                break;

            case TransactionTypeEnum::TRANSFER->value:
                $result          = $this->validateTransferDestination($array);

                break;

            case TransactionTypeEnum::OPENING_BALANCE->value:
                $result          = $this->validateOBDestination($array);

                break;

            case TransactionTypeEnum::LIABILITY_CREDIT->value:
                $result          = $this->validateLCDestination($array);

                break;

            case TransactionTypeEnum::RECONCILIATION->value:
                $result          = $this->validateReconciliationDestination($array);

                break;
        }

        return $result;
    }

    /**
     * Checks the source account of a transaction for the transaction type.
     *
     * @param array<string, mixed> $array The submitted account fields, such as id, name, iban and number.
     *
     * @return bool True when the source is valid; false otherwise, with the reason in sourceError.
     */
    public function validateSource(array $array): bool
    {
        Log::debug('Now in AccountValidator::validateSource()', $array);

        switch ($this->transactionType) {
            default:
                Log::error(sprintf('AccountValidator::validateSource cannot handle "%s", so it will do a generic check.', $this->transactionType));
                $result = $this->validateGenericSource($array);

                break;

            case TransactionTypeEnum::WITHDRAWAL->value:
                $result = $this->validateWithdrawalSource($array);

                break;

            case TransactionTypeEnum::DEPOSIT->value:
                $result = $this->validateDepositSource($array);

                break;

            case TransactionTypeEnum::TRANSFER->value:
                $result = $this->validateTransferSource($array);

                break;

            case TransactionTypeEnum::OPENING_BALANCE->value:
                $result = $this->validateOBSource($array);

                break;

            case TransactionTypeEnum::LIABILITY_CREDIT->value:
                $result = $this->validateLCSource($array);

                break;

            case TransactionTypeEnum::RECONCILIATION->value:
                Log::debug('Calling validateReconciliationSource');
                $result = $this->validateReconciliationSource($array);

                break;
        }

        return $result;
    }

    #[Override]
    protected function canCreateTypes(array $accountTypes): bool
    {
        Log::debug('Can we create any of these types?', $accountTypes);

        /** @var string $accountType */
        foreach ($accountTypes as $accountType) {
            if ($this->canCreateType($accountType)) {
                Log::debug(sprintf('YES, we can create a %s', $accountType));

                return true;
            }
        }
        Log::debug('NO, we cant create any of those.');

        return false;
    }

    /**
     * It's a long and fairly complex method, but I don't mind.
     *
     * @SuppressWarnings("PHPMD.CyclomaticComplexity")
     * @SuppressWarnings("PHPMD.BooleanArgumentFlag")
     * @SuppressWarnings("PHPMD.NPathComplexity")
     */
    #[Override]
    protected function findExistingAccount(array $validTypes, array $data, bool $inverse = false): ?Account
    {
        Log::debug('Now in findExistingAccount', [$validTypes, $data]);
        Log::debug('The search will be reversed!');
        $accountId     = $data['id'] ?? null;
        $accountIban   = $data['iban'] ?? null;
        $accountNumber = $data['number'] ?? null;
        $accountName   = $data['name'] ?? null;

        // find by ID
        if (null !== $accountId && $accountId > 0) {
            $first       = $this->accountRepository->find($accountId);
            $accountType = $first instanceof Account ? $first->accountType->type : 'invalid';
            $check       = in_array($accountType, $validTypes, true);
            $check       = $inverse ? !$check : $check; // reverse the validation check if necessary.
            if ($first instanceof Account && $check) {
                Log::debug(sprintf(
                    'ID: Found %s account #%d ("%s", IBAN "%s")',
                    $first->accountType->type,
                    $first->id,
                    $first->name,
                    $first->iban ?? 'no iban'
                ));

                return $first;
            }
        }

        // find by iban
        if (null !== $accountIban && '' !== (string) $accountIban) {
            $first       = $this->accountRepository->findByIbanNull($accountIban, $validTypes);
            $accountType = $first instanceof Account ? $first->accountType->type : 'invalid';
            $check       = in_array($accountType, $validTypes, true);
            $check       = $inverse ? !$check : $check; // reverse the validation check if necessary.
            if ($first instanceof Account && $check) {
                Log::debug(sprintf(
                    'Iban: Found %s account #%d ("%s", IBAN "%s")',
                    $first->accountType->type,
                    $first->id,
                    $first->name,
                    $first->iban ?? 'no iban'
                ));

                return $first;
            }
        }

        // find by number
        if (null !== $accountNumber && '' !== (string) $accountNumber) {
            $first       = $this->accountRepository->findByAccountNumber($accountNumber, $validTypes);
            $accountType = $first instanceof Account ? $first->accountType->type : 'invalid';
            $check       = in_array($accountType, $validTypes, true);
            $check       = $inverse ? !$check : $check; // reverse the validation check if necessary.
            if ($first instanceof Account && $check) {
                Log::debug(sprintf(
                    'Number: Found %s account #%d ("%s", IBAN "%s")',
                    $first->accountType->type,
                    $first->id,
                    $first->name,
                    $first->iban ?? 'no iban'
                ));

                return $first;
            }
        }

        // find by name:
        if ('' !== (string) $accountName) {
            $first = $this->accountRepository->findByName($accountName, $validTypes);
            if ($first instanceof Account) {
                Log::debug(sprintf(
                    'Name: Found %s account #%d ("%s", IBAN "%s")',
                    $first->accountType->type,
                    $first->id,
                    $first->name,
                    $first->iban ?? 'no iban'
                ));

                return $first;
            }
        }
        Log::debug('Found nothing in findExistingAccount()');

        return null;
    }

    private function canCreateType(string $accountType): bool
    {
        $canCreate = [
            AccountTypeEnum::EXPENSE->value,
            AccountTypeEnum::REVENUE->value,
            AccountTypeEnum::INITIAL_BALANCE->value,
            AccountTypeEnum::LIABILITY_CREDIT->value,
        ];

        return in_array($accountType, $canCreate, true);
    }
}
