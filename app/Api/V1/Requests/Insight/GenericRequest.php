<?php

/*
 * GenericRequest.php
 * Copyright (c) 2021 james@firefly-iii.org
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

namespace FireflyIII\Api\V1\Requests\Insight;

use Carbon\Carbon;
use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Models\Account;
use FireflyIII\Repositories\Account\AccountRepositoryInterface;
use FireflyIII\Repositories\Bill\BillRepositoryInterface;
use FireflyIII\Repositories\Budget\BudgetRepositoryInterface;
use FireflyIII\Repositories\Category\CategoryRepositoryInterface;
use FireflyIII\Repositories\Tag\TagRepositoryInterface;
use FireflyIII\Support\Request\ChecksLogin;
use FireflyIII\Support\Request\ConvertsDataTypes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;

/**
 * Class GenericRequest
 */
final class GenericRequest extends FormRequest
{
    use ChecksLogin;
    use ConvertsDataTypes;

    protected array $acceptedRoles = [];

    private Collection $accounts;
    private Collection $bills;
    private Collection $budgets;
    private Collection $categories;
    private Collection $tags;

    /**
     * Parse the date range used by insight queries without moving its time boundaries.
     *
     * Get all data from the request.
     *
     * @return array Start and end dates from the insight request.
     */
    public function getAll(): array
    {
        return ['start' => $this->getCarbonDate('start'), 'end' => $this->getCarbonDate('end')];
    }

    /**
     * Select the resolved accounts usable as asset-side accounts in insight reports.
     *
     * @return Collection Collection of matching asset and liability account models from the submitted account IDs.
     */
    public function getAssetAccounts(): Collection
    {
        $this->parseAccounts();
        $return = new Collection();

        /** @var Account $account */
        foreach ($this->accounts as $account) {
            $type = $account->accountType->type;
            if (in_array(
                $type,
                [AccountTypeEnum::ASSET->value, AccountTypeEnum::LOAN->value, AccountTypeEnum::DEBT->value, AccountTypeEnum::MORTGAGE->value],
                strict: true
            )) {
                $return->push($account);
            }
        }

        return $return;
    }

    /**
     * Resolve subscription IDs submitted as insight filters.
     *
     * @return Collection Collection of subscription models found for the submitted IDs, skipping IDs not found.
     */
    public function getBills(): Collection
    {
        $this->parseBills();

        return $this->bills;
    }

    /**
     * Resolve budget IDs submitted as insight filters.
     *
     * @return Collection Collection of budgets found for the submitted IDs, skipping IDs not found.
     */
    public function getBudgets(): Collection
    {
        $this->parseBudgets();

        return $this->budgets;
    }

    /**
     * Resolve category IDs submitted as insight filters.
     *
     * @return Collection Collection of categories found for the submitted IDs, skipping IDs not found.
     */
    public function getCategories(): Collection
    {
        $this->parseCategories();

        return $this->categories;
    }

    /**
     * Normalize the insight range's last day to the close of that day.
     *
     * @return Carbon Parsed end date at the end of the day when available.
     */
    public function getEnd(): Carbon
    {
        $date = $this->getCarbonDate('end');
        $date->endOfDay();

        return $date;
    }

    /**
     * Select expense accounts from the account IDs submitted as insight filters.
     *
     * @return Collection Collection of matching expense account models.
     */
    public function getExpenseAccounts(): Collection
    {
        $this->parseAccounts();
        $return = new Collection();

        /** @var Account $account */
        foreach ($this->accounts as $account) {
            $type = $account->accountType->type;
            if (AccountTypeEnum::EXPENSE->value === $type) {
                $return->push($account);
            }
        }

        return $return;
    }

    /**
     * Select revenue accounts from the account IDs submitted as insight filters.
     *
     * @return Collection Collection of matching revenue account models.
     */
    public function getRevenueAccounts(): Collection
    {
        $this->parseAccounts();
        $return = new Collection();

        /** @var Account $account */
        foreach ($this->accounts as $account) {
            $type = $account->accountType->type;
            if (AccountTypeEnum::REVENUE->value === $type) {
                $return->push($account);
            }
        }

        return $return;
    }

    /**
     * Normalize the insight range's first day to the beginning of that day.
     *
     * @return Carbon Parsed start date at the start of the day when available.
     */
    public function getStart(): Carbon
    {
        $date = $this->getCarbonDate('start');
        $date->startOfDay();

        return $date;
    }

    /**
     * Resolve tag IDs submitted as insight filters.
     *
     * @return Collection Collection of tags found for the submitted IDs, skipping IDs not found.
     */
    public function getTags(): Collection
    {
        $this->parseTags();

        return $this->tags;
    }

    /**
     * Require the reporting dates for an insight query while permitting a single-day range.
     *
     * The rules that the incoming request must be matched against.
     *
     * @return array Field rules requiring two dates with the end on or after the start.
     */
    public function rules(): array
    {
        // this is cheating, but it works to initialize the collections.
        $this->accounts   = new Collection();
        $this->budgets    = new Collection();
        $this->categories = new Collection();
        $this->bills      = new Collection();
        $this->tags       = new Collection();

        return ['start' => ['required', 'date'], 'end' => ['required', 'date', 'after_or_equal:start']];
    }

    private function parseAccounts(): void
    {
        if (0 !== $this->accounts->count()) {
            return;
        }
        $repository = app(AccountRepositoryInterface::class);
        $repository->setUser(auth()->user());
        $array      = $this->get('accounts');
        if (is_array($array)) {
            foreach ($array as $accountId) {
                $accountId = (int) $accountId;
                $account   = $repository->find($accountId);
                if (null !== $account) {
                    $this->accounts->push($account);
                }
            }
        }
    }

    private function parseBills(): void
    {
        if (0 !== $this->bills->count()) {
            return;
        }
        $repository = app(BillRepositoryInterface::class);
        $repository->setUser(auth()->user());
        $array      = $this->get('bills');
        if (is_array($array)) {
            foreach ($array as $billId) {
                $billId = (int) $billId;
                $bill   = $repository->find($billId);
                if (null !== $bill) {
                    $this->bills->push($bill);
                }
            }
        }
    }

    private function parseBudgets(): void
    {
        if (0 !== $this->budgets->count()) {
            return;
        }
        $repository = app(BudgetRepositoryInterface::class);
        $repository->setUser(auth()->user());
        $array      = $this->get('budgets');
        if (is_array($array)) {
            foreach ($array as $budgetId) {
                $budgetId = (int) $budgetId;
                $budget   = $repository->find($budgetId);
                if (null !== $budget) {
                    $this->budgets->push($budget);
                }
            }
        }
    }

    private function parseCategories(): void
    {
        if (0 !== $this->categories->count()) {
            return;
        }
        $repository = app(CategoryRepositoryInterface::class);
        $repository->setUser(auth()->user());
        $array      = $this->get('categories');
        if (is_array($array)) {
            foreach ($array as $categoryId) {
                $categoryId = (int) $categoryId;
                $category   = $repository->find($categoryId);
                if (null !== $category) {
                    $this->categories->push($category);
                }
            }
        }
    }

    private function parseTags(): void
    {
        if (0 !== $this->tags->count()) {
            return;
        }
        $repository = app(TagRepositoryInterface::class);
        $repository->setUser(auth()->user());
        $array      = $this->get('tags');
        if (is_array($array)) {
            foreach ($array as $tagId) {
                $tagId = (int) $tagId;
                $tag   = $repository->find($tagId);
                if (null !== $tag) {
                    $this->tags->push($tag);
                }
            }
        }
    }
}
