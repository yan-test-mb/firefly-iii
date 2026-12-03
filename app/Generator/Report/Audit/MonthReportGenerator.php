<?php

/**
 * MonthReportGenerator.php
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

namespace FireflyIII\Generator\Report\Audit;

use Carbon\Carbon;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Generator\Report\ReportGeneratorInterface;
use FireflyIII\Helpers\Collector\GroupCollectorInterface;
use FireflyIII\Models\Account;
use FireflyIII\Repositories\Account\AccountRepositoryInterface;
use FireflyIII\Repositories\Journal\JournalRepositoryInterface;
use FireflyIII\Support\Facades\Amount;
use FireflyIII\Support\Facades\Steam;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Override;
use Throwable;

/**
 * Class MonthReportGenerator.
 */
class MonthReportGenerator implements ReportGeneratorInterface
{
    private Collection $accounts;
    private Carbon $end;
    private Carbon $start;

    /**
     * Render a monthly audit of the selected accounts and their journal balances.
     *
     * Generates the report.
     *
     * @throws FireflyException
     *
     * @return string Rendered HTML for the account audit, or a diagnostic string if the view cannot be rendered.
     */
    #[Override]
    public function generate(): string
    {
        $auditData   = [];
        $dayBefore   = clone $this->start;

        // set date to subday + end-of-day for account balance. so it is at $date 23:59:59
        $dayBefore->subDay()->endOfDay();

        /** @var Account $account */
        foreach ($this->accounts as $account) {
            // balance the day before:
            $id             = $account->id;
            $auditData[$id] = $this->getAuditReport($account, $dayBefore);
        }

        $defaultShow = ['icon', 'description', 'balance_before', 'amount', 'balance_after', 'date', 'to'];
        $reportType  = 'audit';
        $accountIds  = implode(',', $this->accounts->pluck('id')->toArray());
        $hideable    = [
            'buttons',
            'icon',
            'description',
            'balance_before',
            'amount',
            'balance_after',
            'date',

            'from',
            'to',
            'budget',
            'category',
            'bill',

            // more new optional fields
            'create_date',
            'update_date',

            // more
            'notes',

            // date fields.
            'interest_date',
            'book_date',
            'process_date',
            'due_date',
            'payment_date',
            'invoice_date',
        ];

        try {
            $result = view('reports.audit.report', [
                'reportType'  => $reportType,
                'accountIds'  => $accountIds,
                'auditData'   => $auditData,
                'hideable'    => $hideable,
                'defaultShow' => $defaultShow,
            ])
                ->with('start', $this->start)
                ->with('end', $this->end)
                ->with('accounts', $this->accounts)
                ->render()
            ;
        } catch (Throwable $e) {
            Log::error(sprintf('Cannot render reports.audit.report: %s', $e->getMessage()));
            Log::error($e->getTraceAsString());
            $result = sprintf('Could not render report view: %s', $e->getMessage());

            throw new FireflyException($result, 0, $e);
        }

        return $result;
    }

    /**
     * Assemble an account's audit journals with opening, per-journal, and closing balances.
     *
     * Get the audit report.
     *
     * @throws FireflyException
     *
     * @param Account $account Account whose journals and balances are audited.
     * @param Carbon $date Day preceding the report period, used to calculate the opening balance.
     *
     * @return array Journal rows with before and after balances and metadata dates, the account currency, date labels, opening and closing balances, and whether journals exist.
     */
    public function getAuditReport(Account $account, Carbon $date): array
    {
        /** @var AccountRepositoryInterface $accountRepository */
        $accountRepository = app(AccountRepositoryInterface::class);
        $accountRepository->setUser($account->user);

        /** @var JournalRepositoryInterface $journalRepository */
        $journalRepository = app(JournalRepositoryInterface::class);
        $journalRepository->setUser($account->user);

        /** @var GroupCollectorInterface $collector */
        $collector         = app(GroupCollectorInterface::class);
        $collector
            ->setAccounts(new Collection()->push($account))
            ->setRange($this->start, $this->end)
            ->withAccountInformation()
            ->withBudgetInformation()
            ->withCategoryInformation()
            ->withBillInformation()
            ->withNotes()
        ;
        $journals          = $collector->getExtractedJournals();
        $journals          = array_reverse($journals, true);

        Log::debug(sprintf('getAuditReport: Call accountsBalancesOptimized with date/time "%s"', $date->toIso8601String()));
        // 2025-10-08 replace with accountsBalancesOptimized.
        // $dayBeforeBalance  = Steam::finalAccountBalance($account, $date);
        $dayBeforeBalance  = Steam::accountsBalancesOptimized(new Collection()->push($account), $date)[$account->id];

        $startBalance      = $dayBeforeBalance['balance'];
        $primaryCurrency   = Amount::getPrimaryCurrencyByUserGroup($account->user->userGroup);
        $currency          = $accountRepository->getAccountCurrency($account) ?? $primaryCurrency;

        foreach ($journals as $index => $journal) {
            $journals[$index]['balance_before'] = $startBalance;
            $transactionAmount                  = $journal['amount'];

            // make sure amount is in the right "direction".
            if ($account->id === $journal['destination_account_id']) {
                $transactionAmount = Steam::positive($journal['amount']);
            }

            if ($currency->id === $journal['foreign_currency_id']) {
                $transactionAmount = $journal['foreign_amount'];
                if ($account->id === $journal['destination_account_id']) {
                    $transactionAmount = Steam::positive($journal['foreign_amount']);
                }
            }

            $newBalance                         = bcadd((string) $startBalance, (string) $transactionAmount);
            $journals[$index]['balance_after']  = $newBalance;
            $startBalance                       = $newBalance;

            // add meta dates for each journal.
            $journals[$index]['interest_date']  = $journalRepository->getMetaDateById($journal['transaction_journal_id'], 'interest_date');
            $journals[$index]['book_date']      = $journalRepository->getMetaDateById($journal['transaction_journal_id'], 'book_date');
            $journals[$index]['process_date']   = $journalRepository->getMetaDateById($journal['transaction_journal_id'], 'process_date');
            $journals[$index]['due_date']       = $journalRepository->getMetaDateById($journal['transaction_journal_id'], 'due_date');
            $journals[$index]['payment_date']   = $journalRepository->getMetaDateById($journal['transaction_journal_id'], 'payment_date');
            $journals[$index]['invoice_date']   = $journalRepository->getMetaDateById($journal['transaction_journal_id'], 'invoice_date');
        }
        $locale            = Steam::getLocale();
        // call is correct.
        Log::debug(sprintf('getAuditReport end: Call finalAccountBalance with date/time "%s"', $this->end->toIso8601String()));

        // 2025-10-08 replace with accountsBalancesOptimized:
        return [
            'journals'         => $journals,
            'currency'         => $currency,
            'exists'           => 0 !== count($journals),
            'end'              => $this->end->isoFormat((string) trans('config.month_and_day_moment_js', [], $locale)),
            // 'endBalance'       => Steam::finalAccountBalance($account, $this->end)['balance'],
            'endBalance'       => Steam::accountsBalancesOptimized(new Collection()->push($account), $this->end)[$account->id]['balance'],
            'dayBefore'        => $date->isoFormat((string) trans('config.month_and_day_moment_js', [], $locale)),
            'dayBeforeBalance' => $dayBeforeBalance,
        ];
    }

    /**
     * Select the accounts whose activity is included.
     *
     * Account collection setter.
     *
     * @param Collection $accounts Account models included in the report.
     *
     * @return ReportGeneratorInterface Same generator with this selection set for the account audit.
     */
    #[Override]
    public function setAccounts(Collection $accounts): ReportGeneratorInterface
    {
        $this->accounts = $accounts;

        return $this;
    }

    /**
     * Accept the shared report option without applying it to the account audit.
     *
     * Budget collection setter.
     *
     * @param Collection $budgets Budget models whose spending is included for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the account audit does not use this selection.
     */
    #[Override]
    public function setBudgets(Collection $budgets): ReportGeneratorInterface
    {
        return $this;
    }

    /**
     * Accept the shared report option without applying it to the account audit.
     *
     * Category collection setter.
     *
     * @param Collection $categories Category models whose income or spending is included for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the account audit does not use this selection.
     */
    #[Override]
    public function setCategories(Collection $categories): ReportGeneratorInterface
    {
        return $this;
    }

    /**
     * Set the final date covered by the report.
     *
     * End date setter.
     *
     * @param Carbon $date Carbon date marking the end of the report period.
     *
     * @return ReportGeneratorInterface Same generator with this selection set for the account audit.
     */
    #[Override]
    public function setEndDate(Carbon $date): ReportGeneratorInterface
    {
        $this->end = $date;

        return $this;
    }

    /**
     * Accept the shared report option without applying it to the account audit.
     *
     * Expenses collection setter.
     *
     * @param Collection $expense Counterpart account models, such as expense or revenue accounts for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the account audit does not use this selection.
     */
    #[Override]
    public function setExpense(Collection $expense): ReportGeneratorInterface
    {
        // doesn't use expense collection.
        return $this;
    }

    /**
     * Set the first date covered by the report.
     *
     * Start date collection setter.
     *
     * @param Carbon $date Carbon date marking the start of the report period.
     *
     * @return ReportGeneratorInterface Same generator with this selection set for the account audit.
     */
    #[Override]
    public function setStartDate(Carbon $date): ReportGeneratorInterface
    {
        $this->start = $date;

        return $this;
    }

    /**
     * Accept the shared report option without applying it to the account audit.
     *
     * Tags collection setter.
     *
     * @param Collection $tags Tag models whose transactions are included for report types that use this option; ignored here.
     *
     * @return ReportGeneratorInterface Same generator, unchanged because the account audit does not use this selection.
     */
    #[Override]
    public function setTags(Collection $tags): ReportGeneratorInterface
    {
        return $this;
    }
}
