<?php

/**
 * MetaCollection.php
 * Copyright (c) 2020 james@firefly-iii.org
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

namespace FireflyIII\Helpers\Collector\Extensions;

use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Helpers\Collector\GroupCollectorInterface;
use FireflyIII\Models\Bill;
use FireflyIII\Models\Budget;
use FireflyIII\Models\Category;
use FireflyIII\Models\Tag;
use FireflyIII\Models\TransactionJournal;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

use function Safe\json_encode;

/**
 * Trait MetaCollection
 */
trait MetaCollection
{
    /**
     * Exclude transactions linked to any of the given bills (unlinked transactions remain included).
     *
     * @param Collection $bills Collection of Bill models whose IDs are excluded.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function excludeBills(Collection $bills): GroupCollectorInterface
    {
        $this->withBillInformation();
        $this->query->where(static function (EloquentBuilder $q1) use ($bills): void {
            $q1->whereNotIn('transaction_journals.bill_id', $bills->pluck('id')->toArray());
            $q1->orWhereNull('transaction_journals.bill_id');
        });

        return $this;
    }

    /**
     * Exclude a specific budget.
     *
     * @param Budget $budget Budget model to exclude from results (unbudgeted transactions remain included).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function excludeBudget(Budget $budget): GroupCollectorInterface
    {
        $this->withBudgetInformation();

        $this->query->where(static function (EloquentBuilder $q2) use ($budget): void {
            $q2->where('budgets.id', '!=', $budget->id);
            $q2->orWhereNull('budgets.id');
        });

        return $this;
    }

    /**
     * Exclude transactions linked to any of the given budgets (unbudgeted transactions remain included).
     *
     * @param Collection $budgets Collection of Budget models whose IDs are excluded.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function excludeBudgets(Collection $budgets): GroupCollectorInterface
    {
        if ($budgets->count() > 0) {
            $this->withBudgetInformation();
            $this->query->where(static function (EloquentBuilder $q1) use ($budgets): void {
                $q1->whereNotIn('budgets.id', $budgets->pluck('id')->toArray());
                $q1->orWhereNull('budgets.id');
            });
        }

        return $this;
    }

    /**
     * Exclude transactions linked to any of the given categories (uncategorized transactions remain included).
     *
     * @param Collection $categories Collection of Category models whose IDs are excluded.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function excludeCategories(Collection $categories): GroupCollectorInterface
    {
        if ($categories->count() > 0) {
            $this->withCategoryInformation();
            $this->query->where(static function (EloquentBuilder $q1) use ($categories): void {
                $q1->whereNotIn('categories.id', $categories->pluck('id')->toArray());
                $q1->orWhereNull('categories.id');
            });
        }

        return $this;
    }

    /**
     * Exclude a specific category.
     *
     * @param Category $category Category model to exclude from results (uncategorized transactions remain included).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function excludeCategory(Category $category): GroupCollectorInterface
    {
        $this->withCategoryInformation();

        $this->query->where(static function (EloquentBuilder $q2) use ($category): void {
            $q2->where('categories.id', '!=', $category->id);
            $q2->orWhereNull('categories.id');
        });

        return $this;
    }

    /**
     * Exclude transactions whose active external_id metadata equals the given value.
     *
     * @param string $externalId External ID string to exclude.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function excludeExternalId(string $externalId): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'external_id');
        $this->query->where('journal_meta.data', '!=', json_encode($externalId));
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Exclude transactions whose external_url metadata equals the given URL.
     *
     * @param string $url External URL string to exclude.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function excludeExternalUrl(string $url): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'external_url');
        $this->query->where('journal_meta.data', '!=', json_encode($url));

        return $this;
    }

    /**
     * Exclude transactions whose internal_reference metadata contains the given substring.
     *
     * @param string $internalReference Internal reference substring to exclude.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function excludeInternalReference(string $internalReference): GroupCollectorInterface
    {
        $internalReference = json_encode($internalReference);
        $internalReference = str_replace('\\', '\\\\', trim($internalReference, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'internal_reference');
        $this->query->whereNotLike('journal_meta.data', sprintf('%%%s%%', $internalReference));

        return $this;
    }

    /**
     * Exclude transactions whose recurrence_id metadata equals the given recurring transaction ID.
     *
     * @param string $recurringId Recurring transaction ID string to exclude.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function excludeRecurrenceId(string $recurringId): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'recurrence_id');
        $this->query->where('journal_meta.data', '!=', json_encode($recurringId));

        return $this;
    }

    /**
     * Filter transactions to those whose external_id metadata contains the given substring.
     *
     * @param string $externalId Substring to match within the external_id metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function externalIdContains(string $externalId): GroupCollectorInterface
    {
        $externalId = json_encode($externalId);
        $externalId = str_replace('\\', '\\\\', trim($externalId, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'external_id');
        $this->query->whereLike('journal_meta.data', sprintf('%%%s%%', $externalId));

        return $this;
    }

    /**
     * Filter transactions to those whose external_id metadata does not contain the given substring.
     *
     * @param string $externalId Substring that must not appear in the external_id metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function externalIdDoesNotContain(string $externalId): GroupCollectorInterface
    {
        $externalId = json_encode($externalId);
        $externalId = str_replace('\\', '\\\\', trim($externalId, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'external_id');
        $this->query->whereNotLike('journal_meta.data', sprintf('%%%s%%', $externalId));

        return $this;
    }

    /**
     * Filter transactions to those whose external_id metadata does not end with the given suffix.
     *
     * @param string $externalId Suffix that the external_id metadata value must not end with.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function externalIdDoesNotEnd(string $externalId): GroupCollectorInterface
    {
        $externalId = json_encode($externalId);
        $externalId = str_replace('\\', '\\\\', trim($externalId, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'external_id');
        $this->query->whereNotLike('journal_meta.data', sprintf('%%%s"', $externalId));

        return $this;
    }

    /**
     * Filter transactions by external_id metadata prefix match.
     *
     * @param string $externalId Prefix string matched against the external_id metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function externalIdDoesNotStart(string $externalId): GroupCollectorInterface
    {
        $externalId = json_encode($externalId);
        $externalId = str_replace('\\', '\\\\', trim($externalId, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'external_id');
        $this->query->whereLike('journal_meta.data', sprintf('"%s%%', $externalId));

        return $this;
    }

    /**
     * Filter transactions to those whose external_id metadata ends with the given suffix.
     *
     * @param string $externalId Suffix to match at the end of the external_id metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function externalIdEnds(string $externalId): GroupCollectorInterface
    {
        $externalId = json_encode($externalId);
        $externalId = str_replace('\\', '\\\\', trim($externalId, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'external_id');
        $this->query->whereLike('journal_meta.data', sprintf('%%%s"', $externalId));

        return $this;
    }

    /**
     * Filter transactions to those whose external_id metadata starts with the given prefix.
     *
     * @param string $externalId Prefix to match at the start of the external_id metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function externalIdStarts(string $externalId): GroupCollectorInterface
    {
        $externalId = json_encode($externalId);
        $externalId = str_replace('\\', '\\\\', trim($externalId, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'external_id');
        $this->query->whereLike('journal_meta.data', sprintf('"%s%%', $externalId));

        return $this;
    }

    /**
     * Filter transactions to those whose external_url metadata contains the given substring.
     *
     * @param string $url Substring to match within the external_url metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function externalUrlContains(string $url): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $url = json_encode($url);
        $url = str_replace('\\', '\\\\', trim($url, '"'));
        $this->query->where('journal_meta.name', '=', 'external_url');
        $this->query->whereLike('journal_meta.data', sprintf('%%%s%%', $url));

        return $this;
    }

    /**
     * Filter transactions to those whose external_url metadata does not contain the given substring.
     *
     * @param string $url Substring that must not appear in the external_url metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function externalUrlDoesNotContain(string $url): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $url = json_encode($url);
        $url = str_replace('\\', '\\\\', trim($url, '"'));
        $this->query->where('journal_meta.name', '=', 'external_url');
        $this->query->whereNotLike('journal_meta.data', sprintf('%%%s%%', $url));

        return $this;
    }

    /**
     * Filter transactions to those whose external_url metadata does not end with the given suffix.
     *
     * @param string $url Suffix that the external_url metadata value must not end with.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function externalUrlDoesNotEnd(string $url): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $url = json_encode($url);
        $url = str_replace('\\', '\\\\', ltrim($url, '"'));
        $this->query->where('journal_meta.name', '=', 'external_url');
        $this->query->whereNotLike('journal_meta.data', sprintf('%%%s', $url));

        return $this;
    }

    /**
     * Filter transactions to those whose external_url metadata does not start with the given prefix.
     *
     * @param string $url Prefix that the external_url metadata value must not start with.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function externalUrlDoesNotStart(string $url): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $url = json_encode($url);
        $url = str_replace('\\', '\\\\', rtrim($url, '"'));
        // var_dump($url);

        $this->query->where('journal_meta.name', '=', 'external_url');
        $this->query->whereNotLike('journal_meta.data', sprintf('%s%%', $url));

        return $this;
    }

    /**
     * Filter transactions to those whose external_url metadata ends with the given suffix.
     *
     * @param string $url Suffix to match at the end of the external_url metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function externalUrlEnds(string $url): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $url = json_encode($url);
        $url = str_replace('\\', '\\\\', ltrim($url, '"'));
        $this->query->where('journal_meta.name', '=', 'external_url');
        $this->query->whereLike('journal_meta.data', sprintf('%%%s', $url));

        return $this;
    }

    /**
     * Filter transactions to those whose external_url metadata starts with the given prefix.
     *
     * @param string $url Prefix to match at the start of the external_url metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function externalUrlStarts(string $url): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $url = json_encode($url);
        $url = str_replace('\\', '\\\\', rtrim($url, '"'));
        // var_dump($url);

        $this->query->where('journal_meta.name', '=', 'external_url');
        $this->query->whereLike('journal_meta.data', sprintf('%s%%', $url));

        return $this;
    }

    /**
     * Where has no tags.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function hasAnyTag(): GroupCollectorInterface
    {
        $this->withTagInformation();
        $this->query->whereNotNull('tag_transaction_journal.tag_id');

        return $this;
    }

    /**
     * Filter transactions to those whose active internal_reference metadata contains the given substring.
     *
     * @param string $internalReference Substring to match within the internal_reference metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function internalReferenceContains(string $internalReference): GroupCollectorInterface
    {
        $internalReference = json_encode($internalReference);
        $internalReference = str_replace('\\', '\\\\', trim($internalReference, '"'));
        // var_dump($internalReference);
        // exit;

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'internal_reference');
        $this->query->whereLike('journal_meta.data', sprintf('%%%s%%', $internalReference));
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Filter transactions to those whose active internal_reference metadata does not contain the given substring.
     *
     * @param string $internalReference Substring that must not appear in the internal_reference metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function internalReferenceDoesNotContain(string $internalReference): GroupCollectorInterface
    {
        $internalReference = json_encode($internalReference);
        $internalReference = str_replace('\\', '\\\\', trim($internalReference, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'internal_reference');
        $this->query->whereNotLike('journal_meta.data', sprintf('%%%s%%', $internalReference));
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Filter transactions to those whose active internal_reference metadata does not end with the given suffix.
     *
     * @param string $internalReference Suffix that the internal_reference metadata value must not end with.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function internalReferenceDoesNotEnd(string $internalReference): GroupCollectorInterface
    {
        $internalReference = json_encode($internalReference);
        $internalReference = str_replace('\\', '\\\\', trim($internalReference, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'internal_reference');
        $this->query->whereNotLike('journal_meta.data', sprintf('%%%s"', $internalReference));
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Filter transactions by active internal_reference metadata prefix match.
     *
     * @param string $internalReference Prefix string matched against the internal_reference metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function internalReferenceDoesNotStart(string $internalReference): GroupCollectorInterface
    {
        $internalReference = json_encode($internalReference);
        $internalReference = str_replace('\\', '\\\\', trim($internalReference, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'internal_reference');
        $this->query->whereLike('journal_meta.data', sprintf('"%s%%', $internalReference));
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Filter transactions to those whose active internal_reference metadata ends with the given suffix.
     *
     * @param string $internalReference Suffix to match at the end of the internal_reference metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function internalReferenceEnds(string $internalReference): GroupCollectorInterface
    {
        $internalReference = json_encode($internalReference);
        $internalReference = str_replace('\\', '\\\\', trim($internalReference, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'internal_reference');
        $this->query->whereLike('journal_meta.data', sprintf('%%%s"', $internalReference));
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Filter transactions to those whose active internal_reference metadata starts with the given prefix.
     *
     * @param string $internalReference Prefix to match at the start of the internal_reference metadata value.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function internalReferenceStarts(string $internalReference): GroupCollectorInterface
    {
        $internalReference = json_encode($internalReference);
        $internalReference = str_replace('\\', '\\\\', trim($internalReference, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'internal_reference');
        $this->query->whereLike('journal_meta.data', sprintf('"%s%%', $internalReference));
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Filter transactions to those whose notes contain the given substring.
     *
     * @param string $value Substring to search for in transaction notes.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function notesContain(string $value): GroupCollectorInterface
    {
        $this->withNotes();
        $this->query->whereLike('notes.text', sprintf('%%%s%%', $value));

        return $this;
    }

    /**
     * Filter transactions to those without notes or whose notes do not contain the given substring.
     *
     * @param string $value Substring that must not appear in transaction notes.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function notesDoNotContain(string $value): GroupCollectorInterface
    {
        $this->withNotes();
        $this->query->where(static function (EloquentBuilder $q) use ($value): void {
            $q->whereNull('notes.text');
            $q->orWhereNotLike('notes.text', sprintf('%%%s%%', $value));
        });

        return $this;
    }

    /**
     * Filter transactions to those without notes or whose notes do not end with the given suffix.
     *
     * @param string $value Suffix that transaction notes must not end with.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function notesDontEndWith(string $value): GroupCollectorInterface
    {
        $this->withNotes();
        $this->query->where(static function (EloquentBuilder $q) use ($value): void {
            $q->whereNull('notes.text');
            $q->orWhereNotLike('notes.text', sprintf('%%%s', $value));
        });

        return $this;
    }

    /**
     * Filter transactions to those without notes or whose notes do not start with the given prefix.
     *
     * @param string $value Prefix that transaction notes must not start with.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function notesDontStartWith(string $value): GroupCollectorInterface
    {
        $this->withNotes();
        $this->query->where(static function (EloquentBuilder $q) use ($value): void {
            $q->whereNull('notes.text');
            $q->orWhereNotLike('notes.text', sprintf('%s%%', $value));
        });

        return $this;
    }

    /**
     * Filter transactions to those whose notes end with the given suffix.
     *
     * @param string $value Suffix to match at the end of transaction notes.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function notesEndWith(string $value): GroupCollectorInterface
    {
        $this->withNotes();
        $this->query->whereLike('notes.text', sprintf('%%%s', $value));

        return $this;
    }

    /**
     * Filter transactions to those whose notes match the given text exactly.
     *
     * @param string $value Exact note text to match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function notesExactly(string $value): GroupCollectorInterface
    {
        $this->withNotes();
        $this->query->where('notes.text', '=', $value);

        return $this;
    }

    /**
     * Filter transactions to those without notes or whose notes do not equal the given text.
     *
     * @param string $value Exact note text to exclude.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function notesExactlyNot(string $value): GroupCollectorInterface
    {
        $this->withNotes();
        $this->query->where(static function (EloquentBuilder $q) use ($value): void {
            $q->whereNull('notes.text');
            $q->orWhere('notes.text', '!=', $value);
        });

        return $this;
    }

    /**
     * Filter transactions to those whose notes start with the given prefix.
     *
     * @param string $value Prefix to match at the start of transaction notes.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function notesStartWith(string $value): GroupCollectorInterface
    {
        $this->withNotes();
        $this->query->whereLike('notes.text', sprintf('%s%%', $value));

        return $this;
    }

    /**
     * Limit results to a SPECIFIC set of tags.
     *
     * @param Collection $tags Collection of Tag models that every matched journal must possess (case-insensitive).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setAllTags(Collection $tags): GroupCollectorInterface
    {
        Log::debug(sprintf('Now in setAllTags(%d tag(s))', $tags->count()));
        $this->withTagInformation();
        $this->query->whereNotNull('tag_transaction_journal.tag_id');

        // this method adds a "postFilter" to the collector.
        $list                = $tags->pluck('tag')->toArray();
        $list                = array_map(strtolower(...), $list);
        $filter              = static function (array $object) use ($list): array|bool {
            $includedJournals       = [];
            $return                 = $object;
            unset($return['transactions']);
            $return['transactions'] = [];
            Log::debug(sprintf('Now in setAllTags(%s) filter', implode(', ', $list)));
            $expectedTagCount       = count($list);
            $foundTagCount          = 0;
            foreach ($object['transactions'] as $transaction) {
                $transactionTagCount = count($transaction['tags']);
                Log::debug(sprintf('Transaction #%d has %d tag(s)', $transaction['transaction_journal_id'], $transactionTagCount));
                if ($transactionTagCount < $expectedTagCount) {
                    Log::debug(sprintf('Transaction has %d tag(s), we expect %d tag(s), return false.', $transactionTagCount, $expectedTagCount));

                    return false;
                }
                foreach ($transaction['tags'] as $tag) {
                    Log::debug(sprintf('"%s" versus', strtolower((string) $tag['name'])), $list);
                    if (in_array(strtolower((string) $tag['name']), $list, true)) {
                        Log::debug(sprintf('Transaction has tag "%s" so count++.', $tag['name']));
                        ++$foundTagCount;
                        $journalId = $transaction['transaction_journal_id'];
                        // #8377 prevent adding a transaction twice when multiple tag searches find this transaction
                        if (!in_array($journalId, $includedJournals, true)) {
                            $includedJournals[]       = $journalId;
                            $return['transactions'][] = $transaction;
                        }
                    }
                }
            }
            Log::debug(sprintf('Found %d tags, need at least %d.', $foundTagCount, $expectedTagCount));

            // found at least the expected tags.
            $result                 = $foundTagCount >= $expectedTagCount;
            if ($result) {
                return $return;
            }

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Limit the search to a specific bill.
     *
     * @param Bill $bill Bill model whose ID transactions must be linked to.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setBill(Bill $bill): GroupCollectorInterface
    {
        $this->withBillInformation();
        $this->query->where('transaction_journals.bill_id', '=', $bill->id);

        return $this;
    }

    /**
     * Limit the search to a specific set of bills.
     *
     * @param Collection $bills Collection of Bill models whose IDs transactions must match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setBills(Collection $bills): GroupCollectorInterface
    {
        $this->withBillInformation();
        $this->query->whereIn('transaction_journals.bill_id', $bills->pluck('id')->toArray());

        return $this;
    }

    /**
     * Limit the search to a specific budget.
     *
     * @param Budget $budget Budget model whose ID transactions must be linked to.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setBudget(Budget $budget): GroupCollectorInterface
    {
        $this->withBudgetInformation();
        $this->query->where('budgets.id', $budget->id);

        return $this;
    }

    /**
     * Limit the search to a specific set of budgets.
     *
     * @param Collection $budgets Collection of Budget models whose IDs transactions must match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setBudgets(Collection $budgets): GroupCollectorInterface
    {
        if ($budgets->count() > 0) {
            $this->withBudgetInformation();
            $this->query->whereIn('budgets.id', $budgets->pluck('id')->toArray());
        }

        return $this;
    }

    /**
     * Limit the search to a specific bunch of categories.
     *
     * @param Collection $categories Collection of Category models whose IDs transactions must match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setCategories(Collection $categories): GroupCollectorInterface
    {
        if ($categories->count() > 0) {
            $this->withCategoryInformation();
            $this->query->whereIn('categories.id', $categories->pluck('id')->toArray());
        }

        return $this;
    }

    /**
     * Limit the search to a specific category.
     *
     * @param Category $category Category model whose ID transactions must be linked to.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setCategory(Category $category): GroupCollectorInterface
    {
        $this->withCategoryInformation();
        $this->query->where('categories.id', $category->id);

        return $this;
    }

    /**
     * Filter transactions to those with an active external_id metadata entry equal to the given value.
     *
     * @param string $externalId Exact external ID string to match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setExternalId(string $externalId): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'external_id');
        $this->query->where('journal_meta.data', '=', json_encode($externalId));
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Filter transactions to those with an active external_url metadata entry equal to the given URL.
     *
     * @param string $url Exact external URL string to match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setExternalUrl(string $url): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'external_url');
        $this->query->where('journal_meta.data', '=', json_encode($url));
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Filter transactions to those with an active internal_reference metadata entry equal to the given value.
     *
     * @param string $internalReference Exact internal reference string to match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setInternalReference(string $internalReference): GroupCollectorInterface
    {
        $internalReference = json_encode($internalReference);
        $internalReference = str_replace('\\', '\\\\', trim($internalReference, '"'));

        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'internal_reference');
        $this->query->where('journal_meta.data', '=', json_encode($internalReference));
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Filter transactions to those with an active recurrence_id metadata entry equal to the given ID.
     *
     * @param string $recurringId Recurring transaction ID string to match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setRecurrenceId(string $recurringId): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'recurrence_id');
        $this->query->where('journal_meta.data', '=', json_encode($recurringId));
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Filter transactions to those with an active sepa_ct_id metadata entry equal to the given value.
     *
     * @param string $sepaCT SEPA Credit Transfer identifier string to match.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setSepaCT(string $sepaCT): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'sepa_ct_id');
        $this->query->where('journal_meta.data', '=', json_encode($sepaCT));
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Limit results to a specific tag.
     *
     * @param Tag $tag Tag model that matched transactions must carry.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setTag(Tag $tag): GroupCollectorInterface
    {
        $this->withTagInformation();
        $this->setTags(new Collection()->push($tag));

        return $this;
    }

    /**
     * Limit results to any of the tags in the list.
     *
     * @param Collection $tags Collection of Tag models where at least one tag name must match (case-insensitive).
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setTags(Collection $tags): GroupCollectorInterface
    {
        Log::debug(sprintf('Now in setTags(%d tag(s))', $tags->count()));
        $this->withTagInformation();
        $this->query->whereNotNull('tag_transaction_journal.tag_id');

        // Added this while fixing #10898, not sure why a post filter was ever necessary.
        // Removed again for #11473 because it breaks multiple tag filters.
        // $this->query->whereIn('tag_transaction_journal.tag_id', $tags->pluck('id')->toArray());

        // this method adds a "postFilter" to the collector.
        $list                = $tags->pluck('tag')->toArray();
        $list                = array_map(strtolower(...), $list);
        $filter              = static function (array $object) use ($list): bool {
            Log::debug(sprintf('Now in setTags (any) filter: %s', implode(', ', $list)));
            foreach ($object['transactions'] as $transaction) {
                foreach ($transaction['tags'] as $tag) {
                    Log::debug(sprintf('"%s" versus', strtolower((string) $tag['name'])), $list);
                    if (in_array(strtolower((string) $tag['name']), $list, true)) {
                        Log::debug(sprintf('Transaction has tag "%s" so return true.', $tag['name']));

                        return true;
                    }
                }
            }
            Log::debug('Transaction has no tags from the list, so return false.');

            return false;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Without tags
     *
     * @param Collection $tags Collection of Tag models whose tag names must not appear on matched transactions.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function setWithoutSpecificTags(Collection $tags): GroupCollectorInterface
    {
        $this->withTagInformation();

        // this method adds a "postFilter" to the collector.
        $list                = $tags->pluck('tag')->toArray();
        $list                = array_map(strtolower(...), $list);
        $filter              = static function (array $object) use ($list): bool {
            Log::debug(sprintf('Now in setWithoutSpecificTags(%s) filter', implode(', ', $list)));
            foreach ($object['transactions'] as $transaction) {
                Log::debug(sprintf('Transaction has %d tag(s)', count($transaction['tags'])));
                foreach ($transaction['tags'] as $tag) {
                    Log::debug(sprintf('"%s" versus', strtolower((string) $tag['name'])), $list);
                    if (in_array(strtolower((string) $tag['name']), $list, true)) {
                        Log::debug(sprintf('Transaction has tag "%s", but should not have it, return false.', $tag['name']));

                        return false;
                    }
                }
            }

            return true;
        };
        $this->postFilters[] = $filter;

        return $this;
    }

    /**
     * Limit results to transactions that have non-null notes attached.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withAnyNotes(): GroupCollectorInterface
    {
        $this->withNotes();
        $this->query->whereNotNull('notes.text');

        return $this;
    }

    /**
     * Limit results to transactions without a bill.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withBill(): GroupCollectorInterface
    {
        $this->withBillInformation();
        $this->query->whereNotNull('transaction_journals.bill_id');

        return $this;
    }

    /**
     * Will include bill name + ID, if any.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withBillInformation(): GroupCollectorInterface
    {
        if (false === $this->hasBillInformation) {
            // join bill table
            $this->query->leftJoin('bills', 'bills.id', '=', 'transaction_journals.bill_id');
            // add fields
            $this->fields[]           = 'bills.id as bill_id';
            $this->fields[]           = 'bills.name as bill_name';
            $this->hasBillInformation = true;
        }

        return $this;
    }

    /**
     * Limit results to a transactions without a budget..
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withBudget(): GroupCollectorInterface
    {
        $this->withBudgetInformation();
        $this->query->whereNotNull('budget_transaction_journal.budget_id');

        return $this;
    }

    /**
     * Will include budget ID + name, if any.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withBudgetInformation(): GroupCollectorInterface
    {
        if (false === $this->hasBudgetInformation) {
            // join link table
            $this->query->leftJoin('budget_transaction_journal', 'budget_transaction_journal.transaction_journal_id', '=', 'transaction_journals.id');
            // join cat table
            $this->query->leftJoin('budgets', 'budget_transaction_journal.budget_id', '=', 'budgets.id');
            // add fields
            $this->fields[]             = 'budgets.id as budget_id';
            $this->fields[]             = 'budgets.name as budget_name';
            $this->hasBudgetInformation = true;
        }

        return $this;
    }

    /**
     * Limit results to a transactions without a category.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withCategory(): GroupCollectorInterface
    {
        $this->withCategoryInformation();
        $this->query->whereNotNull('category_transaction_journal.category_id');

        return $this;
    }

    /**
     * Will include category ID + name, if any.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withCategoryInformation(): GroupCollectorInterface
    {
        if (false === $this->hasCatInformation) {
            // join link table
            $this->query->leftJoin('category_transaction_journal', 'category_transaction_journal.transaction_journal_id', '=', 'transaction_journals.id');
            // join cat table
            $this->query->leftJoin('categories', 'category_transaction_journal.category_id', '=', 'categories.id');
            // add fields
            $this->fields[]          = 'categories.id as category_id';
            $this->fields[]          = 'categories.name as category_name';
            $this->hasCatInformation = true;
        }

        return $this;
    }

    /**
     * Limit results to transactions that have a non-null active external_id metadata entry.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withExternalId(): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'external_id');
        $this->query->whereNotNull('journal_meta.data');
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Limit results to transactions that have a non-null active external_url metadata entry.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withExternalUrl(): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        $this->query->where('journal_meta.name', '=', 'external_url');
        $this->query->whereNotNull('journal_meta.data');
        $this->query->whereNull('journal_meta.deleted_at');

        return $this;
    }

    /**
     * Join the notes table and include transaction journal notes text in query results.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withNotes(): GroupCollectorInterface
    {
        if (false === $this->hasNotesInformation) {
            // join bill table
            $this->query->leftJoin('notes', static function (JoinClause $join): void {
                $join->on('notes.noteable_id', '=', 'transaction_journals.id');
                $join->where('notes.noteable_type', '=', TransactionJournal::class);
                $join->whereNull('notes.deleted_at');
            });
            // add fields
            $this->fields[]            = 'notes.text as notes';
            $this->hasNotesInformation = true;
        }

        return $this;
    }

    /**
     * Limit results to a transactions without a bill.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withoutBill(): GroupCollectorInterface
    {
        $this->query->whereNull('transaction_journals.bill_id');

        return $this;
    }

    /**
     * Limit results to a transactions without a budget..
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withoutBudget(): GroupCollectorInterface
    {
        $this->withBudgetInformation();
        $this->query->whereNull('budget_transaction_journal.budget_id');

        return $this;
    }

    /**
     * Limit results to a transactions without a category.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withoutCategory(): GroupCollectorInterface
    {
        $this->withCategoryInformation();
        $this->query->whereNull('category_transaction_journal.category_id');
        // better fix for #10507
        $this->query->whereNotIn('transaction_types.type', [TransactionTypeEnum::OPENING_BALANCE->value]);

        return $this;
    }

    /**
     * Limit results to transactions without a non-null active external_id metadata entry.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withoutExternalId(): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        // TODO not sure if this will work properly.
        $this->query->where(static function (EloquentBuilder $q1): void {
            $q1->where(static function (EloquentBuilder $q2): void {
                $q2->where('journal_meta.name', '=', 'external_id');
                $q2->whereNull('journal_meta.data');
                $q2->whereNull('journal_meta.deleted_at');
            })->orWhere(static function (EloquentBuilder $q3): void {
                $q3->where('journal_meta.name', '!=', 'external_id');
                $q3->whereNull('journal_meta.deleted_at');
            })->orWhere(static function (EloquentBuilder $q4): void {
                $q4->whereNull('journal_meta.name');
                $q4->whereNull('journal_meta.deleted_at');
            });
        });

        return $this;
    }

    /**
     * Limit results to transactions without a non-null active external_url metadata entry.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withoutExternalUrl(): GroupCollectorInterface
    {
        $this->joinMetaDataTables();
        // TODO not sure if this will work properly.
        $this->query->where(static function (EloquentBuilder $q1): void {
            $q1->where(static function (EloquentBuilder $q2): void {
                $q2->where('journal_meta.name', '=', 'external_url');
                $q2->whereNull('journal_meta.data');
                $q2->whereNull('journal_meta.deleted_at');
            })->orWhere(static function (EloquentBuilder $q3): void {
                $q3->where('journal_meta.name', '!=', 'external_url');
                $q3->whereNull('journal_meta.deleted_at');
            })->orWhere(static function (EloquentBuilder $q4): void {
                $q4->whereNull('journal_meta.name');
                $q4->whereNull('journal_meta.deleted_at');
            });
        });

        return $this;
    }

    /**
     * Limit results to transactions that have no notes or empty notes text.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withoutNotes(): GroupCollectorInterface
    {
        $this->withNotes();
        $this->query->where(static function (EloquentBuilder $q): void {
            $q->whereNull('notes.text');
            $q->orWhere('notes.text', '');
        });

        return $this;
    }

    /**
     * Where has no tags.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withoutTags(): GroupCollectorInterface
    {
        $this->withTagInformation();
        $this->query->whereNull('tag_transaction_journal.tag_id');

        return $this;
    }

    /**
     * Join the tags tables and include tag ID, name, date, and description fields in query results.
     *
     * @return GroupCollectorInterface This collector instance for method chaining.
     */
    public function withTagInformation(): GroupCollectorInterface
    {
        $this->fields[] = 'tags.id as tag_id';
        $this->fields[] = 'tags.tag as tag_name';
        $this->fields[] = 'tags.date as tag_date';
        $this->fields[] = 'tags.description as tag_description';
        //        $this->fields[] = 'tags.latitude as tag_latitude';
        //        $this->fields[] = 'tags.longitude as tag_longitude';
        // $this->fields[] = 'tags.zoomLevel as tag_zoom_level';

        $this->joinTagTables();

        return $this;
    }

    /**
     * Join table to get tag information.
     */
    protected function joinMetaDataTables(): void
    {
        if (false === $this->hasJoinedMetaTables) {
            $this->hasJoinedMetaTables = true;
            $this->query->leftJoin('journal_meta', 'transaction_journals.id', '=', 'journal_meta.transaction_journal_id');
            $this->fields[]            = 'journal_meta.name as meta_name';
            $this->fields[]            = 'journal_meta.data as meta_data';
        }
    }

    /**
     * Join table to get tag information.
     */
    protected function joinTagTables(): void
    {
        if (false === $this->hasJoinedTagTables) {
            // join some extra tables:
            $this->hasJoinedTagTables = true;
            $this->query->leftJoin('tag_transaction_journal', 'tag_transaction_journal.transaction_journal_id', '=', 'transaction_journals.id');
            $this->query->leftJoin('tags', 'tag_transaction_journal.tag_id', '=', 'tags.id');
        }
    }
}
