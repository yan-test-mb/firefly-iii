<?php

/**
 * PopupReport.php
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

namespace FireflyIII\Helpers\Report;

use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Helpers\Collector\GroupCollectorInterface;
use FireflyIII\Models\Account;
use FireflyIII\Models\Budget;
use FireflyIII\Models\Category;
use FireflyIII\Repositories\Account\AccountRepositoryInterface;
use FireflyIII\Repositories\Currency\CurrencyRepositoryInterface;
use FireflyIII\Repositories\Journal\JournalRepositoryInterface;
use Illuminate\Support\Collection;
use Override;

/**
 * Class PopupReport.
 */
final class PopupReport implements PopupReportInterface
{
    /**
     * Collect the transactions for one account and one budget.
     *
     * @param Budget $budget Budget to filter transactions by.
     * @param Account $account Account whose transactions are collected.
     * @param array $attributes Report parameters containing 'startDate' and 'endDate' Carbon instances.
     *
     * @return array Extracted transaction journal arrays matching the account, budget, and date range.
     */
    #[Override]
    public function balanceForBudget(Budget $budget, Account $account, array $attributes): array
    {
        /** @var GroupCollectorInterface $collector */
        $collector = app(GroupCollectorInterface::class);
        $collector
            ->setAccounts(new Collection()->push($account))
            ->withAccountInformation()
            ->withBudgetInformation()
            ->withCategoryInformation()
            ->setRange($attributes['startDate'], $attributes['endDate'])
            ->setBudget($budget)
        ;

        return $collector->getExtractedJournals();
    }

    /**
     * Collect the transactions for one account and no budget.
     *
     * @param Account $account Account whose unbudgeted withdrawal transactions are collected.
     * @param array $attributes Report parameters containing 'startDate', 'endDate', and optional 'currencyId'.
     *
     * @return array Extracted withdrawal journal arrays without a budget for the account and date range.
     */
    #[Override]
    public function balanceForNoBudget(Account $account, array $attributes): array
    {
        // filter by currency, if set.
        $currencyId = $attributes['currencyId'] ?? null;
        $currency   = null;
        if (null !== $currencyId) {
            /** @var CurrencyRepositoryInterface $repos */
            $repos    = app(CurrencyRepositoryInterface::class);
            $currency = $repos->find((int) $currencyId);
        }

        /** @var GroupCollectorInterface $collector */
        $collector  = app(GroupCollectorInterface::class);
        $collector
            ->setAccounts(new Collection()->push($account))
            ->setTypes([TransactionTypeEnum::WITHDRAWAL->value])
            ->withAccountInformation()
            ->withCategoryInformation()
            ->setRange($attributes['startDate'], $attributes['endDate'])
            ->withoutBudget()
        ;

        if (null !== $currency) {
            $collector->setCurrency($currency);
        }

        return $collector->getExtractedJournals();
    }

    /**
     * Collect the transactions for a budget.
     *
     * @param Budget $budget Budget to filter by; an unsaved or zero-ID budget selects unbudgeted withdrawals.
     * @param array $attributes Report parameters containing 'accounts', 'startDate', 'endDate', and optional 'currencyId'.
     *
     * @return array Extracted transaction journal arrays for the budget (or unbudgeted withdrawals) in the date range.
     */
    #[Override]
    public function byBudget(Budget $budget, array $attributes): array
    {
        // filter by currency, if set.
        $currencyId = $attributes['currencyId'] ?? null;
        $currency   = null;
        if (null !== $currencyId) {
            /** @var CurrencyRepositoryInterface $repos */
            $repos    = app(CurrencyRepositoryInterface::class);
            $currency = $repos->find((int) $currencyId);
        }

        /** @var GroupCollectorInterface $collector */
        $collector  = app(GroupCollectorInterface::class);
        $collector
            ->setAccounts($attributes['accounts'])
            ->withAccountInformation()
            ->withBudgetInformation()
            ->withCategoryInformation()
            ->setRange($attributes['startDate'], $attributes['endDate'])
        ;

        if (null !== $currency) {
            $collector->setCurrency($currency);
        }
        if (null === $budget->id || 0 === $budget->id) {
            $collector->setTypes([TransactionTypeEnum::WITHDRAWAL->value])->withoutBudget();
        }
        if (null !== $budget->id && 0 !== $budget->id) {
            $collector->setBudget($budget);
        }

        return $collector->getExtractedJournals();
    }

    /**
     * Collect journals by a category.
     *
     * @param Category|null $category Category to filter by, or null to collect transactions without a category.
     * @param array $attributes Report parameters containing 'accounts', 'startDate', 'endDate', and optional 'currencyId'.
     *
     * @return array Extracted withdrawal, transfer, and deposit journal arrays for the category and date range.
     */
    #[Override]
    public function byCategory(?Category $category, array $attributes): array
    {
        // filter by currency, if set.
        $currencyId = $attributes['currencyId'] ?? null;
        $currency   = null;
        if (null !== $currencyId) {
            /** @var CurrencyRepositoryInterface $repos */
            $repos    = app(CurrencyRepositoryInterface::class);
            $currency = $repos->find((int) $currencyId);
        }

        /** @var GroupCollectorInterface $collector */
        $collector  = app(GroupCollectorInterface::class);

        $collector
            ->setAccounts($attributes['accounts'])
            ->setTypes([TransactionTypeEnum::WITHDRAWAL->value, TransactionTypeEnum::TRANSFER->value, TransactionTypeEnum::DEPOSIT->value])
            ->withAccountInformation()
            ->withBudgetInformation()
            ->withCategoryInformation()
            ->setRange($attributes['startDate'], $attributes['endDate'])
            ->withAccountInformation()
        ;

        if ($category instanceof Category) {
            $collector->setCategory($category);
        }
        if (!$category instanceof Category) {
            $collector->withoutCategory();
        }

        if (null !== $currency) {
            $collector->setCurrency($currency);
        }

        return $collector->getExtractedJournals();
    }

    /**
     * Group transactions by expense.
     *
     * @param Account $account Destination (expense) account to filter transactions by.
     * @param array $attributes Report parameters containing 'startDate', 'endDate', optional 'accounts' (source accounts), and optional 'currencyId'.
     *
     * @return array Extracted withdrawal and transfer journal arrays sent to the given destination account.
     */
    #[Override]
    public function byExpenses(Account $account, array $attributes): array
    {
        // filter by currency, if set.
        $currencyId        = $attributes['currencyId'] ?? null;
        $currency          = null;
        if (null !== $currencyId) {
            /** @var CurrencyRepositoryInterface $repos */
            $repos    = app(CurrencyRepositoryInterface::class);
            $currency = $repos->find((int) $currencyId);
        }

        /** @var JournalRepositoryInterface $repository */
        $repository        = app(JournalRepositoryInterface::class);
        $repository->setUser($account->user);

        $accountRepository = app(AccountRepositoryInterface::class);
        $accountRepository->setUser($account->user);

        /** @var GroupCollectorInterface $collector */
        $collector         = app(GroupCollectorInterface::class);

        // the source account must be in the set.
        $set               = $attributes['accounts'] ?? new Collection();

        $collector
            ->setDestinationAccounts(new Collection()->push($account))
            ->setSourceAccounts($set)
            ->setRange($attributes['startDate'], $attributes['endDate'])
            ->withAccountInformation()
            ->withBudgetInformation()
            ->withCategoryInformation()
            ->setTypes([TransactionTypeEnum::WITHDRAWAL->value, TransactionTypeEnum::TRANSFER->value])
        ;

        if (null !== $currency) {
            $collector->setCurrency($currency);
        }

        return $collector->getExtractedJournals();
    }

    /**
     * Collect transactions by income.
     *
     * @param Account $account Source (revenue) account to filter transactions by.
     * @param array $attributes Report parameters containing 'accounts' (destination accounts), 'startDate', and 'endDate'.
     *
     * @return array Extracted deposit and transfer journal arrays received from the given source account.
     */
    #[Override]
    public function byIncome(Account $account, array $attributes): array
    {
        /** @var JournalRepositoryInterface $repository */
        $repository = app(JournalRepositoryInterface::class);
        $repository->setUser($account->user);

        /** @var GroupCollectorInterface $collector */
        $collector  = app(GroupCollectorInterface::class);
        $collector
            ->setSourceAccounts(new Collection()->push($account))
            ->setDestinationAccounts($attributes['accounts'])
            ->setRange($attributes['startDate'], $attributes['endDate'])
            ->setTypes([TransactionTypeEnum::DEPOSIT->value, TransactionTypeEnum::TRANSFER->value])
            ->withAccountInformation()
            ->withBudgetInformation()
            ->withCategoryInformation()
            ->withAccountInformation()
        ;

        return $collector->getExtractedJournals();
    }
}
