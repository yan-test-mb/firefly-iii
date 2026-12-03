<?php

/**
 * GroupCollectorInterface.php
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

namespace FireflyIII\Helpers\Collector;

use Carbon\Carbon;
use FireflyIII\Models\Bill;
use FireflyIII\Models\Budget;
use FireflyIII\Models\Category;
use FireflyIII\Models\Tag;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Models\TransactionGroup;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Interface GroupCollectorInterface
 */
interface GroupCollectorInterface
{
    /**
     * Filter transactions by comparing the source or destination account balance immediately before the transaction date.
     *
     * @param string $direction Account leg to evaluate ("source" or "destination").
     * @param string $operator Comparison operator ("==", "!=", ">", ">=", "<", or "<=").
     * @param string $value Decimal balance threshold to compare against.
     *
     * @return self This collector instance for method chaining.
     */
    public function accountBalanceIs(string $direction, string $operator, string $value): self;

    /**
     * Get transactions with a specific amount.
     *
     * @param string $amount Decimal amount string matched against the transaction's primary amount.
     *
     * @return self This collector instance for method chaining.
     */
    public function amountIs(string $amount): self;

    /**
     * Exclude transactions whose primary amount equals the given amount.
     *
     * @param string $amount Decimal amount string to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function amountIsNot(string $amount): self;

    /**
     * Get transactions where the amount is less than.
     *
     * @param string $amount Maximum decimal amount threshold (inclusive).
     *
     * @return self This collector instance for method chaining.
     */
    public function amountLess(string $amount): self;

    /**
     * Get transactions where the foreign amount is more than.
     *
     * @param string $amount Minimum decimal amount threshold (inclusive).
     *
     * @return self This collector instance for method chaining.
     */
    public function amountMore(string $amount): self;

    /**
     * Filter transactions to those with an attachment whose filename or title contains the given text (case-insensitive).
     *
     * @param string $name Substring to search for in attachment filenames and titles.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNameContains(string $name): self;

    /**
     * Filter transactions to those with an attachment whose filename and title do not contain the given text (case-insensitive).
     *
     * @param string $name Substring that must not appear in the attachment filename or title.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNameDoesNotContain(string $name): self;

    /**
     * Filter transactions to those with an attachment whose filename and title do not end with the given text (case-insensitive).
     *
     * @param string $name Suffix that the attachment filename and title must not end with.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNameDoesNotEnd(string $name): self;

    /**
     * Filter transactions to those with an attachment whose filename and title do not start with the given text (case-insensitive).
     *
     * @param string $name Prefix that the attachment filename and title must not start with.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNameDoesNotStart(string $name): self;

    /**
     * Filter transactions to those with an attachment whose filename or title ends with the given text (case-insensitive).
     *
     * @param string $name Suffix to match against attachment filenames and titles.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNameEnds(string $name): self;

    /**
     * Filter transactions to those with an attachment whose filename or title matches the given string exactly.
     *
     * @param string $name Exact filename or title to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNameIs(string $name): self;

    /**
     * Filter transactions to those with an attachment whose filename and title do not equal the given string.
     *
     * @param string $name Exact filename or title to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNameIsNot(string $name): self;

    /**
     * Filter transactions to those with an attachment whose filename or title starts with the given text (case-insensitive).
     *
     * @param string $name Prefix to match against attachment filenames and titles.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNameStarts(string $name): self;

    /**
     * Filter transactions to those with an attachment whose non-empty notes equal the given text.
     *
     * @param string $value Exact attachment note text to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNotesAre(string $value): self;

    /**
     * Filter transactions to those with an attachment whose non-empty notes do not equal the given text.
     *
     * @param string $value Exact attachment note text to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNotesAreNot(string $value): self;

    /**
     * Filter transactions to those with an attachment whose non-empty notes contain the given text (case-insensitive).
     *
     * @param string $value Substring to search for in attachment notes.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNotesContains(string $value): self;

    /**
     * Filter transactions to those with an attachment whose non-empty notes do not contain the given text (case-insensitive).
     *
     * @param string $value Substring that must not appear in attachment notes.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNotesDoNotContain(string $value): self;

    /**
     * Filter transactions to those with an attachment whose non-empty notes do not end with the given text (case-insensitive).
     *
     * @param string $value Suffix that attachment notes must not end with.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNotesDoNotEnd(string $value): self;

    /**
     * Filter transactions to those with an attachment whose non-empty notes do not start with the given text (case-insensitive).
     *
     * @param string $value Prefix that attachment notes must not start with.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNotesDoNotStart(string $value): self;

    /**
     * Filter transactions to those with an attachment whose non-empty notes end with the given text (case-insensitive).
     *
     * @param string $value Suffix to match at the end of attachment notes.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNotesEnds(string $value): self;

    /**
     * Filter transactions to those with an attachment whose non-empty notes start with the given text (case-insensitive).
     *
     * @param string $value Prefix to match at the start of attachment notes.
     *
     * @return self This collector instance for method chaining.
     */
    public function attachmentNotesStarts(string $value): self;

    /**
     * Filter transactions whose journal date falls on or after the given day of the month.
     *
     * @param string $day Day of month ("1" to "31") lower bound (inclusive).
     *
     * @return self This collector instance for method chaining.
     */
    public function dayAfter(string $day): self;

    /**
     * Filter transactions whose journal date falls on or before the given day of the month.
     *
     * @param string $day Day of month ("1" to "31") upper bound (inclusive).
     *
     * @return self This collector instance for method chaining.
     */
    public function dayBefore(string $day): self;

    /**
     * Filter transactions whose journal date falls on the given day of the month.
     *
     * @param string $day Day of month ("1" to "31") to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function dayIs(string $day): self;

    /**
     * Filter transactions whose journal date does not fall on the given day of the month.
     *
     * @param string $day Day of month ("1" to "31") to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function dayIsNot(string $day): self;

    /**
     * End of the description must not match:
     *
     * @param array $array List of suffix strings that neither the journal description nor group title may end with.
     *
     * @return self This collector instance for method chaining.
     */
    public function descriptionDoesNotEnd(array $array): self;

    /**
     * Beginning of the description must not start with:
     *
     * @param array $array List of prefix strings that neither the journal description nor group title may start with.
     *
     * @return self This collector instance for method chaining.
     */
    public function descriptionDoesNotStart(array $array): self;

    /**
     * End of the description must match:
     *
     * @param array $array List of suffix strings to match against journal descriptions and group titles.
     *
     * @return self This collector instance for method chaining.
     */
    public function descriptionEnds(array $array): self;

    /**
     * Description must be:
     *
     * @param string $value Exact description or transaction group title to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function descriptionIs(string $value): self;

    /**
     * Description must not be:
     *
     * @param string $value Exact description or transaction group title to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function descriptionIsNot(string $value): self;

    /**
     * Beginning of the description must match:
     *
     * @param array $array List of prefix strings to match against journal descriptions and group titles.
     *
     * @return self This collector instance for method chaining.
     */
    public function descriptionStarts(array $array): self;

    /**
     * These accounts must not be accounts.
     *
     * @param Collection $accounts Accounts whose IDs are excluded from both source and destination legs.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeAccounts(Collection $accounts): self;

    /**
     * Exclude a specific set of bills
     *
     * @param Collection $bills Collection of Bill models whose IDs are excluded.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeBills(Collection $bills): self;

    /**
     * Exclude a budget
     *
     * @param Budget $budget Budget model to exclude from results (unbudgeted transactions remain included).
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeBudget(Budget $budget): self;

    /**
     * Exclude a budget.
     *
     * @param Collection $budgets Collection of Budget models whose IDs are excluded.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeBudgets(Collection $budgets): self;

    /**
     * Exclude a set of categories.
     *
     * @param Collection $categories Collection of Category models whose IDs are excluded.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeCategories(Collection $categories): self;

    /**
     * Exclude a specific category
     *
     * @param Category $category Category model to exclude from results (uncategorized transactions remain included).
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeCategory(Category $category): self;

    /**
     * Limit results to NOT a specific currency, either foreign or normal one.
     *
     * @param TransactionCurrency $currency Currency model excluded from both primary and foreign currency columns.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeCurrency(TransactionCurrency $currency): self;

    /**
     * Exclude destination accounts.
     *
     * @param Collection $accounts Accounts whose IDs are excluded from the destination leg.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeDestinationAccounts(Collection $accounts): self;

    /**
     * Look for specific external ID's.
     *
     * @param string $externalId External ID string to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeExternalId(string $externalId): self;

    /**
     * Exclude transactions whose external_url metadata equals the given URL.
     *
     * @param string $url External URL string to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeExternalUrl(string $url): self;

    /**
     * Limit results to exclude a specific foreign currency.
     *
     * @param TransactionCurrency $currency Foreign currency model to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeForeignCurrency(TransactionCurrency $currency): self;

    /**
     * Limit the result to NOT a set of specific transaction groups.
     *
     * @param array $groupIds List of transaction group IDs to exclude from results.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeIds(array $groupIds): self;

    /**
     * Look for specific external ID's.
     *
     * @param string $internalReference Internal reference substring to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeInternalReference(string $internalReference): self;

    /**
     * Limit the result to NOT a set of specific transaction journals.
     *
     * @param array $journalIds List of transaction journal IDs (cast to integers) to exclude from results.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeJournalIds(array $journalIds): self;

    /**
     * Exclude transactions whose date metadata field falls within the given inclusive date range.
     *
     * @param Carbon $start Range start date (normalized to start of day; swapped with $end if later).
     * @param Carbon $end Range end date (normalized to end of day).
     * @param string $field Journal metadata date field name (e.g., "interest_date", "book_date").
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeMetaDateRange(Carbon $start, Carbon $end, string $field): self;

    /**
     * Exclude transactions whose specified journal date column falls within the given date range.
     *
     * @param Carbon $start Range start date (00:00:00).
     * @param Carbon $end Range end date (23:59:59).
     * @param string $field Column name on transaction_journals (e.g., "created_at", "updated_at").
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeObjectRange(Carbon $start, Carbon $end, string $field): self;

    /**
     * Exclude transactions whose journal date falls within the given inclusive date range.
     *
     * @param Carbon $start Range start date (00:00:00; swapped with $end if later).
     * @param Carbon $end Range end date (23:59:59).
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeRange(Carbon $start, Carbon $end): self;

    /**
     * Exclude transactions whose recurrence_id metadata equals the given recurring transaction ID.
     *
     * @param string $recurringId Recurring transaction ID string to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeRecurrenceId(string $recurringId): self;

    /**
     * Exclude words in descriptions.
     *
     * @param array $array List of search terms that must not appear in journal descriptions or group titles.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeSearchWords(array $array): self;

    /**
     * These accounts must not be source accounts.
     *
     * @param Collection $accounts Accounts whose IDs are excluded from the source leg.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeSourceAccounts(Collection $accounts): self;

    /**
     * Limit the included transaction types.
     *
     * @param array $types List of transaction type names (TransactionTypeEnum values) to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function excludeTypes(array $types): self;

    /**
     * Limit results to non-deleted transaction groups excluding system types (opening balance, reconciliation, liability credit).
     *
     * @return self This collector instance for method chaining.
     */
    public function exists(): self;

    /**
     * Filter transactions to those whose external_id metadata contains the given substring.
     *
     * @param string $externalId Substring to match within the external_id metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function externalIdContains(string $externalId): self;

    /**
     * Filter transactions to those whose external_id metadata does not contain the given substring.
     *
     * @param string $externalId Substring that must not appear in the external_id metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function externalIdDoesNotContain(string $externalId): self;

    /**
     * Filter transactions to those whose external_id metadata does not end with the given suffix.
     *
     * @param string $externalId Suffix that the external_id metadata value must not end with.
     *
     * @return self This collector instance for method chaining.
     */
    public function externalIdDoesNotEnd(string $externalId): self;

    /**
     * Filter transactions by external_id metadata prefix match.
     *
     * @param string $externalId Prefix string matched against the external_id metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function externalIdDoesNotStart(string $externalId): self;

    /**
     * Filter transactions to those whose external_id metadata ends with the given suffix.
     *
     * @param string $externalId Suffix to match at the end of the external_id metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function externalIdEnds(string $externalId): self;

    /**
     * Filter transactions to those whose external_id metadata starts with the given prefix.
     *
     * @param string $externalId Prefix to match at the start of the external_id metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function externalIdStarts(string $externalId): self;

    /**
     * Filter transactions to those whose external_url metadata contains the given substring.
     *
     * @param string $url Substring to match within the external_url metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function externalUrlContains(string $url): self;

    /**
     * Filter transactions to those whose external_url metadata does not contain the given substring.
     *
     * @param string $url Substring that must not appear in the external_url metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function externalUrlDoesNotContain(string $url): self;

    /**
     * Filter transactions to those whose external_url metadata does not end with the given suffix.
     *
     * @param string $url Suffix that the external_url metadata value must not end with.
     *
     * @return self This collector instance for method chaining.
     */
    public function externalUrlDoesNotEnd(string $url): self;

    /**
     * Filter transactions to those whose external_url metadata does not start with the given prefix.
     *
     * @param string $url Prefix that the external_url metadata value must not start with.
     *
     * @return self This collector instance for method chaining.
     */
    public function externalUrlDoesNotStart(string $url): self;

    /**
     * Filter transactions to those whose external_url metadata ends with the given suffix.
     *
     * @param string $url Suffix to match at the end of the external_url metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function externalUrlEnds(string $url): self;

    /**
     * Filter transactions to those whose external_url metadata starts with the given prefix.
     *
     * @param string $url Prefix to match at the start of the external_url metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function externalUrlStarts(string $url): self;

    /**
     * Ensure the search will find nothing at all, zero results.
     *
     * @return self This collector instance for method chaining.
     */
    public function findNothing(): self;

    /**
     * Get transactions with a specific foreign amount.
     *
     * @param string $amount Decimal foreign amount string that transactions must match.
     *
     * @return self This collector instance for method chaining.
     */
    public function foreignAmountIs(string $amount): self;

    /**
     * Get transactions with a specific foreign amount.
     *
     * @param string $amount Decimal foreign amount string to exclude (null foreign amounts remain included).
     *
     * @return self This collector instance for method chaining.
     */
    public function foreignAmountIsNot(string $amount): self;

    /**
     * Get transactions where the amount is less than.
     *
     * @param string $amount Maximum decimal foreign amount threshold (inclusive).
     *
     * @return self This collector instance for method chaining.
     */
    public function foreignAmountLess(string $amount): self;

    /**
     * Get transactions where the foreign amount is more than.
     *
     * @param string $amount Minimum decimal foreign amount threshold (inclusive).
     *
     * @return self This collector instance for method chaining.
     */
    public function foreignAmountMore(string $amount): self;

    /**
     * Check whether matching a single split expands results to include the entire transaction group.
     *
     * @return bool True when group expansion is enabled, false otherwise.
     */
    public function getExpandGroupSearch(): bool;

    /**
     * Return the transaction journals without group information. Is useful in some instances.
     *
     * @return array Associative array of extracted transaction journal arrays keyed by journal ID, each with group_title and journals_in_group.
     */
    public function getExtractedJournals(): array;

    /**
     * Return the groups.
     *
     * @return Collection Collection of parsed transaction group arrays after post-filtering, sorting, and pagination.
     */
    public function getGroups(): Collection;

    /**
     * Same as getGroups but everything is in a paginator.
     *
     * @return LengthAwarePaginator Paginator wrapping the collected transaction group arrays with total count, page size, and current page.
     */
    public function getPaginatedGroups(): LengthAwarePaginator;

    /**
     * Restrict results to transactions that have at least one tag assigned.
     *
     * @return self This collector instance for method chaining.
     */
    public function hasAnyTag(): self;

    /**
     * Has attachments
     *
     * @return self This collector instance for method chaining.
     */
    public function hasAttachments(): self;

    /**
     * Limit results to transactions that have a foreign currency assigned.
     *
     * @return self This collector instance for method chaining.
     */
    public function hasForeignCurrencyId(): self;

    /**
     * Has no attachments
     *
     * @return self This collector instance for method chaining.
     */
    public function hasNoAttachments(): self;

    /**
     * Limit results to transactions that do not have a foreign currency assigned.
     *
     * @return self This collector instance for method chaining.
     */
    public function hasNoForeignCurrencyId(): self;

    /**
     * Filter transactions to those whose active internal_reference metadata contains the given substring.
     *
     * @param string $internalReference Substring to match within the internal_reference metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function internalReferenceContains(string $internalReference): self;

    /**
     * Filter transactions to those whose active internal_reference metadata does not contain the given substring.
     *
     * @param string $internalReference Substring that must not appear in the internal_reference metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function internalReferenceDoesNotContain(string $internalReference): self;

    /**
     * Filter transactions to those whose active internal_reference metadata does not end with the given suffix.
     *
     * @param string $internalReference Suffix that the internal_reference metadata value must not end with.
     *
     * @return self This collector instance for method chaining.
     */
    public function internalReferenceDoesNotEnd(string $internalReference): self;

    /**
     * Filter transactions by active internal_reference metadata prefix match.
     *
     * @param string $internalReference Prefix string matched against the internal_reference metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function internalReferenceDoesNotStart(string $internalReference): self;

    /**
     * Filter transactions to those whose active internal_reference metadata ends with the given suffix.
     *
     * @param string $internalReference Suffix to match at the end of the internal_reference metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function internalReferenceEnds(string $internalReference): self;

    /**
     * Filter transactions to those whose active internal_reference metadata starts with the given prefix.
     *
     * @param string $internalReference Prefix to match at the start of the internal_reference metadata value.
     *
     * @return self This collector instance for method chaining.
     */
    public function internalReferenceStarts(string $internalReference): self;

    /**
     * Only journals that are reconciled.
     *
     * @return self This collector instance for method chaining.
     */
    public function isNotReconciled(): self;

    /**
     * Only journals that are reconciled.
     *
     * @return self This collector instance for method chaining.
     */
    public function isReconciled(): self;

    /**
     * Filter transactions whose date metadata field has a day of month on or after the given day.
     *
     * @param string $day Day of month ("1" to "31") lower bound (inclusive).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function metaDayAfter(string $day, string $field): self;

    /**
     * Filter transactions whose date metadata field has a day of month on or before the given day.
     *
     * @param string $day Day of month ("1" to "31") upper bound (inclusive).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function metaDayBefore(string $day, string $field): self;

    /**
     * Filter transactions whose date metadata field matches the given day of month.
     *
     * @param string $day Day of month ("1" to "31") to match.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function metaDayIs(string $day, string $field): self;

    /**
     * Filter transactions whose date metadata field does not match the given day of month.
     *
     * @param string $day Day of month ("1" to "31") to exclude.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function metaDayIsNot(string $day, string $field): self;

    /**
     * Filter transactions whose date metadata field has a month number on or after the given month.
     *
     * @param string $month Month number ("1" to "12") lower bound (inclusive).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function metaMonthAfter(string $month, string $field): self;

    /**
     * Filter transactions whose date metadata field has a month number on or before the given month.
     *
     * @param string $month Month number ("1" to "12") upper bound (inclusive).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function metaMonthBefore(string $month, string $field): self;

    /**
     * Filter transactions whose date metadata field matches the given month number.
     *
     * @param string $month Month number ("1" to "12") to match.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function metaMonthIs(string $month, string $field): self;

    /**
     * Filter transactions whose date metadata field does not match the given month number.
     *
     * @param string $month Month number ("1" to "12") to exclude.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function metaMonthIsNot(string $month, string $field): self;

    /**
     * Filter transactions whose date metadata field has a year on or after the given year.
     *
     * @param string $year Four-digit year lower bound (inclusive).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function metaYearAfter(string $year, string $field): self;

    /**
     * Filter transactions whose date metadata field has a year on or before the given year.
     *
     * @param string $year Four-digit year upper bound (inclusive).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function metaYearBefore(string $year, string $field): self;

    /**
     * Filter transactions whose date metadata field matches the given year.
     *
     * @param string $year Four-digit year to match.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function metaYearIs(string $year, string $field): self;

    /**
     * Filter transactions whose date metadata field does not match the given year.
     *
     * @param string $year Four-digit year to exclude.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function metaYearIsNot(string $year, string $field): self;

    /**
     * Filter transactions whose journal date has a month number on or after the given month.
     *
     * @param string $month Month number ("1" to "12") lower bound (inclusive).
     *
     * @return self This collector instance for method chaining.
     */
    public function monthAfter(string $month): self;

    /**
     * Filter transactions whose journal date has a month number on or before the given month.
     *
     * @param string $month Month number ("1" to "12") upper bound (inclusive).
     *
     * @return self This collector instance for method chaining.
     */
    public function monthBefore(string $month): self;

    /**
     * Filter transactions whose journal date falls in the given month number.
     *
     * @param string $month Month number ("1" to "12") to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function monthIs(string $month): self;

    /**
     * Filter transactions whose journal date does not fall in the given month number.
     *
     * @param string $month Month number ("1" to "12") to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function monthIsNot(string $month): self;

    /**
     * Filter transactions to those whose notes contain the given substring.
     *
     * @param string $value Substring to search for in transaction notes.
     *
     * @return self This collector instance for method chaining.
     */
    public function notesContain(string $value): self;

    /**
     * Filter transactions to those without notes or whose notes do not contain the given substring.
     *
     * @param string $value Substring that must not appear in transaction notes.
     *
     * @return self This collector instance for method chaining.
     */
    public function notesDoNotContain(string $value): self;

    /**
     * Filter transactions to those without notes or whose notes do not end with the given suffix.
     *
     * @param string $value Suffix that transaction notes must not end with.
     *
     * @return self This collector instance for method chaining.
     */
    public function notesDontEndWith(string $value): self;

    /**
     * Filter transactions to those without notes or whose notes do not start with the given prefix.
     *
     * @param string $value Prefix that transaction notes must not start with.
     *
     * @return self This collector instance for method chaining.
     */
    public function notesDontStartWith(string $value): self;

    /**
     * Filter transactions to those whose notes end with the given suffix.
     *
     * @param string $value Suffix to match at the end of transaction notes.
     *
     * @return self This collector instance for method chaining.
     */
    public function notesEndWith(string $value): self;

    /**
     * Filter transactions to those whose notes match the given text exactly.
     *
     * @param string $value Exact note text to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function notesExactly(string $value): self;

    /**
     * Filter transactions to those without notes or whose notes do not equal the given text.
     *
     * @param string $value Exact note text to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function notesExactlyNot(string $value): self;

    /**
     * Filter transactions to those whose notes start with the given prefix.
     *
     * @param string $value Prefix to match at the start of transaction notes.
     *
     * @return self This collector instance for method chaining.
     */
    public function notesStartWith(string $value): self;

    /**
     * Filter transactions whose specified journal date column has a day of month on or after the given day.
     *
     * @param string $day Day of month ("1" to "31") lower bound (inclusive).
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return self This collector instance for method chaining.
     */
    public function objectDayAfter(string $day, string $field): self;

    /**
     * Filter transactions whose specified journal date column has a day of month on or before the given day.
     *
     * @param string $day Day of month ("1" to "31") upper bound (inclusive).
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return self This collector instance for method chaining.
     */
    public function objectDayBefore(string $day, string $field): self;

    /**
     * Filter transactions whose specified journal date column matches the given day of month.
     *
     * @param string $day Day of month ("1" to "31") to match.
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return self This collector instance for method chaining.
     */
    public function objectDayIs(string $day, string $field): self;

    /**
     * Filter transactions whose specified journal date column does not match the given day of month.
     *
     * @param string $day Day of month ("1" to "31") to exclude.
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return self This collector instance for method chaining.
     */
    public function objectDayIsNot(string $day, string $field): self;

    /**
     * Filter transactions whose specified journal date column has a month on or after the given month.
     *
     * @param string $month Month number ("1" to "12") lower bound (inclusive).
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return self This collector instance for method chaining.
     */
    public function objectMonthAfter(string $month, string $field): self;

    /**
     * Filter transactions whose specified journal date column has a month on or before the given month.
     *
     * @param string $month Month number ("1" to "12") upper bound (inclusive).
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return self This collector instance for method chaining.
     */
    public function objectMonthBefore(string $month, string $field): self;

    /**
     * Filter transactions whose specified journal date column matches the given month.
     *
     * @param string $month Month number ("1" to "12") to match.
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return self This collector instance for method chaining.
     */
    public function objectMonthIs(string $month, string $field): self;

    /**
     * Filter transactions whose specified journal date column does not match the given month.
     *
     * @param string $month Month number ("1" to "12") to exclude.
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return self This collector instance for method chaining.
     */
    public function objectMonthIsNot(string $month, string $field): self;

    /**
     * Filter transactions whose specified journal date column has a year on or after the given year.
     *
     * @param string $year Four-digit year lower bound (inclusive).
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return self This collector instance for method chaining.
     */
    public function objectYearAfter(string $year, string $field): self;

    /**
     * Filter transactions whose specified journal date column has a year on or before the given year.
     *
     * @param string $year Four-digit year upper bound (inclusive).
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return self This collector instance for method chaining.
     */
    public function objectYearBefore(string $year, string $field): self;

    /**
     * Filter transactions whose specified journal date column matches the given year.
     *
     * @param string $year Four-digit year to match.
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return self This collector instance for method chaining.
     */
    public function objectYearIs(string $year, string $field): self;

    /**
     * Filter transactions whose specified journal date column does not match the given year.
     *
     * @param string $year Four-digit year to exclude.
     * @param string $field Column name on transaction_journals to inspect.
     *
     * @return self This collector instance for method chaining.
     */
    public function objectYearIsNot(string $year, string $field): self;

    /**
     * Define which accounts can be part of the source and destination transactions.
     *
     * @param Collection $accounts Accounts where at least one of source or destination must match an account ID.
     *
     * @return self This collector instance for method chaining.
     */
    public function setAccounts(Collection $accounts): self;

    /**
     * Collect transactions after a specific date.
     *
     * @param Carbon $date Inclusive lower bound date (evaluated from 00:00:00).
     *
     * @return self This collector instance for method chaining.
     */
    public function setAfter(Carbon $date): self;

    /**
     * Limit results to a SPECIFIC set of tags.
     *
     * @param Collection $tags Collection of Tag models that every matched journal must possess (case-insensitive).
     *
     * @return self This collector instance for method chaining.
     */
    public function setAllTags(Collection $tags): self;

    /**
     * Collect transactions before a specific date.
     *
     * @param Carbon $date Inclusive upper bound date (evaluated through 23:59:59).
     *
     * @return self This collector instance for method chaining.
     */
    public function setBefore(Carbon $date): self;

    /**
     * Limit the search to a specific bill.
     *
     * @param Bill $bill Bill model whose ID transactions must be linked to.
     *
     * @return self This collector instance for method chaining.
     */
    public function setBill(Bill $bill): self;

    /**
     * Limit the search to a specific set of bills.
     *
     * @param Collection $bills Collection of Bill models whose IDs transactions must match.
     *
     * @return self This collector instance for method chaining.
     */
    public function setBills(Collection $bills): self;

    /**
     * Both source AND destination must be in this list of accounts.
     *
     * @param Collection $accounts Accounts whose IDs must match both source and destination legs.
     *
     * @return self This collector instance for method chaining.
     */
    public function setBothAccounts(Collection $accounts): self;

    /**
     * Limit the search to a specific budget.
     *
     * @param Budget $budget Budget model whose ID transactions must be linked to.
     *
     * @return self This collector instance for method chaining.
     */
    public function setBudget(Budget $budget): self;

    /**
     * Limit the search to a specific set of budgets.
     *
     * @param Collection $budgets Collection of Budget models whose IDs transactions must match.
     *
     * @return self This collector instance for method chaining.
     */
    public function setBudgets(Collection $budgets): self;

    /**
     * Limit the search to a specific bunch of categories.
     *
     * @param Collection $categories Collection of Category models whose IDs transactions must match.
     *
     * @return self This collector instance for method chaining.
     */
    public function setCategories(Collection $categories): self;

    /**
     * Limit the search to a specific category.
     *
     * @param Category $category Category model whose ID transactions must be linked to.
     *
     * @return self This collector instance for method chaining.
     */
    public function setCategory(Category $category): self;

    /**
     * Collect transactions created on a specific date.
     *
     * @param Carbon $date Date whose full day (00:00:00 to 23:59:59) transaction_journals.created_at must fall within.
     *
     * @return self This collector instance for method chaining.
     */
    public function setCreatedAt(Carbon $date): self;

    /**
     * Limit results to a specific currency, either foreign or normal one.
     *
     * @param TransactionCurrency $currency Currency model matched against either primary or foreign currency.
     *
     * @return self This collector instance for method chaining.
     */
    public function setCurrency(TransactionCurrency $currency): self;

    /**
     * Set destination accounts.
     *
     * @param Collection $accounts Accounts whose IDs must match the destination leg.
     *
     * @return self This collector instance for method chaining.
     */
    public function setDestinationAccounts(Collection $accounts): self;

    /**
     * Set the end time of the results to return.
     *
     * @param Carbon $end Inclusive upper bound date for transaction_journals.date (through 23:59:59).
     *
     * @return self This collector instance for method chaining.
     */
    public function setEnd(Carbon $end): self;

    /**
     * Configure whether matching a journal expands results to include all sibling journals in its transaction group.
     *
     * @param bool $expandGroupSearch True to include full transaction groups when any split matches, false for matched splits only.
     *
     * @return self This collector instance for method chaining.
     */
    public function setExpandGroupSearch(bool $expandGroupSearch): self;

    /**
     * Look for specific external ID's.
     *
     * @param string $externalId Exact external ID string to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function setExternalId(string $externalId): self;

    /**
     * Filter transactions to those with an active external_url metadata entry equal to the given URL.
     *
     * @param string $url Exact external URL string to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function setExternalUrl(string $url): self;

    /**
     * Limit results to a specific foreign currency.
     *
     * @param TransactionCurrency $currency Foreign currency model to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function setForeignCurrency(TransactionCurrency $currency): self;

    /**
     * Limit the result to a set of specific transaction groups.
     *
     * @param array $groupIds List of transaction group IDs to restrict results to.
     *
     * @return self This collector instance for method chaining.
     */
    public function setIds(array $groupIds): self;

    /**
     * Look for specific external ID's.
     *
     * @param string $internalReference Exact internal reference string to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function setInternalReference(string $internalReference): self;

    /**
     * Limit the result to a set of specific transaction journals.
     *
     * @param array $journalIds List of transaction journal IDs (cast to integers) to restrict results to.
     *
     * @return self This collector instance for method chaining.
     */
    public function setJournalIds(array $journalIds): self;

    /**
     * Limit the number of returned entries.
     *
     * @param int $limit Maximum number of transaction groups to return per page.
     *
     * @return self This collector instance for method chaining.
     */
    public function setLimit(int $limit): self;

    /**
     * Collect transactions after a specific date.
     *
     * @param Carbon $date Inclusive lower bound date (normalized to start of day).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function setMetaAfter(Carbon $date, string $field): self;

    /**
     * Collect transactions before a specific date.
     *
     * @param Carbon $date Inclusive upper bound date.
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function setMetaBefore(Carbon $date, string $field): self;

    /**
     * Set the start and end time of the results to return, based on meta data.
     *
     * @param Carbon $start Range start date (normalized to start of day; swapped with $end if later).
     * @param Carbon $end Range end date (normalized to end of day).
     * @param string $field Journal metadata date field name to evaluate.
     *
     * @return self This collector instance for method chaining.
     */
    public function setMetaDateRange(Carbon $start, Carbon $end, string $field): self;

    /**
     * Limit results to a specific currency, either foreign or normal one.
     *
     * @param TransactionCurrency $currency Primary (non-foreign) currency model to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function setNormalCurrency(TransactionCurrency $currency): self;

    /**
     * Define which accounts can NOT be part of the source and destination transactions.
     *
     * @param Collection $accounts Accounts whose IDs must not appear as either source or destination.
     *
     * @return self This collector instance for method chaining.
     */
    public function setNotAccounts(Collection $accounts): self;

    /**
     * Filter transactions whose specified journal date column is on or after the start of the given date.
     *
     * @param Carbon $date Inclusive lower bound date (00:00:00).
     * @param string $field Column name on transaction_journals to compare.
     *
     * @return self This collector instance for method chaining.
     */
    public function setObjectAfter(Carbon $date, string $field): self;

    /**
     * Filter transactions whose specified journal date column is on or before the start of the given date.
     *
     * @param Carbon $date Inclusive upper bound date (00:00:00).
     * @param string $field Column name on transaction_journals to compare.
     *
     * @return self This collector instance for method chaining.
     */
    public function setObjectBefore(Carbon $date, string $field): self;

    /**
     * Filter transactions whose specified journal date column falls within the given inclusive date range.
     *
     * @param Carbon $start Range start date (00:00:00).
     * @param Carbon $end Range end date (23:59:59).
     * @param string $field Column name on transaction_journals to compare.
     *
     * @return self This collector instance for method chaining.
     */
    public function setObjectRange(Carbon $start, Carbon $end, string $field): self;

    /**
     * Set the page to get.
     *
     * @param int $page 1-based page number to fetch (0 is normalized to 1).
     *
     * @return self This collector instance for method chaining.
     */
    public function setPage(int $page): self;

    /**
     * Set the start and end time of the results to return.
     *
     * @param Carbon $start Inclusive start date (00:00:00), or null for no lower bound.
     * @param Carbon $end Inclusive end date (23:59:59), or null for no upper bound.
     *
     * @return self This collector instance for method chaining.
     */
    public function setRange(Carbon $start, Carbon $end): self;

    /**
     * Look for specific recurring ID's.
     *
     * @param string $recurringId Recurring transaction ID string to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function setRecurrenceId(string $recurringId): self;

    /**
     * Search for words in descriptions.
     *
     * @param array $array List of substrings that must all appear in either the journal description or group title.
     *
     * @return self This collector instance for method chaining.
     */
    public function setSearchWords(array $array): self;

    /**
     * Filter transactions to those with an active sepa_ct_id metadata entry equal to the given value.
     *
     * @param string $sepaCT SEPA Credit Transfer identifier string to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function setSepaCT(string $sepaCT): self;

    /**
     * Set post-query sorting instructions applied to collected transaction groups.
     *
     * @param array $instructions Associative array mapping field name (e.g., "description") to sort direction ("ASC" or "DESC").
     *
     * @return self This collector instance for method chaining.
     */
    public function setSorting(array $instructions): self;

    /**
     * Set source accounts.
     *
     * @param Collection $accounts Accounts whose IDs must match the source leg.
     *
     * @return self This collector instance for method chaining.
     */
    public function setSourceAccounts(Collection $accounts): self;

    /**
     * Set the start time of the results to return.
     *
     * @param Carbon $start Inclusive lower bound date for transaction_journals.date (from 00:00:00).
     *
     * @return self This collector instance for method chaining.
     */
    public function setStart(Carbon $start): self;

    /**
     * Limit results to a specific tag.
     *
     * @param Tag $tag Tag model that matched transactions must carry.
     *
     * @return self This collector instance for method chaining.
     */
    public function setTag(Tag $tag): self;

    /**
     * Limit results to any of the specified tags.
     *
     * @param Collection $tags Collection of Tag models where at least one tag name must match (case-insensitive).
     *
     * @return self This collector instance for method chaining.
     */
    public function setTags(Collection $tags): self;

    /**
     * Limit the search to one specific transaction group.
     *
     * @param TransactionGroup $transactionGroup TransactionGroup model whose ID results are restricted to.
     *
     * @return self This collector instance for method chaining.
     */
    public function setTransactionGroup(TransactionGroup $transactionGroup): self;

    /**
     * Limit the included transaction types.
     *
     * @param array $types List of transaction type names (TransactionTypeEnum values) to include.
     *
     * @return self This collector instance for method chaining.
     */
    public function setTypes(array $types): self;

    /**
     * Collect transactions updated on a specific date.
     *
     * @param Carbon $date Date whose full day (00:00:00 to 23:59:59) transaction_journals.updated_at must fall within.
     *
     * @return self This collector instance for method chaining.
     */
    public function setUpdatedAt(Carbon $date): self;

    /**
     * Set the user object and start the query.
     *
     * @param User $user User whose transactions are queried; initializes the base query if not yet started.
     *
     * @return self This collector instance for method chaining.
     */
    public function setUser(User $user): self;

    /**
     * Set the user group object and start the query.
     *
     * @param UserGroup $userGroup UserGroup whose transactions are queried; initializes the base group query if not yet started.
     *
     * @return self This collector instance for method chaining.
     */
    public function setUserGroup(UserGroup $userGroup): self;

    /**
     * Only when does not have these tags
     *
     * @param Collection $tags Collection of Tag models whose tag names must not appear on matched transactions.
     *
     * @return self This collector instance for method chaining.
     */
    public function setWithoutSpecificTags(Collection $tags): self;

    /**
     * Either account can be set, but NOT both. This effectively excludes internal transfers.
     *
     * @param Collection $accounts Accounts where exactly one of source or destination must match an account ID.
     *
     * @return self This collector instance for method chaining.
     */
    public function setXorAccounts(Collection $accounts): self;

    /**
     * Sort the collection on a column.
     *
     * @param Collection $collection Collection of parsed transaction group arrays to sort.
     *
     * @return Collection Sorted collection of transaction group arrays (unchanged if no sorting instructions are set).
     */
    public function sortCollection(Collection $collection): Collection;

    /**
     * Will include the source and destination account names and types.
     *
     * @return self This collector instance for method chaining.
     */
    public function withAccountInformation(): self;

    /**
     * Any notes, no matter what.
     *
     * @return self This collector instance for method chaining.
     */
    public function withAnyNotes(): self;

    /**
     * Automatically include all stuff required to make API calls work.
     *
     * @return self This collector instance for method chaining.
     */
    public function withAPIInformation(): self;

    /**
     * Add basic info on attachments of transactions.
     *
     * @return self This collector instance for method chaining.
     */
    public function withAttachmentInformation(): self;

    /**
     * Limit results to transactions without a bill..
     *
     * @return self This collector instance for method chaining.
     */
    public function withBill(): self;

    /**
     * Include bill name + ID.
     *
     * @return self This collector instance for method chaining.
     */
    public function withBillInformation(): self;

    /**
     * Limit results to a transactions with a budget.
     *
     * @return self This collector instance for method chaining.
     */
    public function withBudget(): self;

    /**
     * Will include budget ID + name, if any.
     *
     * @return self This collector instance for method chaining.
     */
    public function withBudgetInformation(): self;

    /**
     * Limit results to a transactions with a category.
     *
     * @return self This collector instance for method chaining.
     */
    public function withCategory(): self;

    /**
     * Will include category ID + name, if any.
     *
     * @return self This collector instance for method chaining.
     */
    public function withCategoryInformation(): self;

    /**
     * Transactions with any external ID
     *
     * @return self This collector instance for method chaining.
     */
    public function withExternalId(): self;

    /**
     * Transactions with any external URL
     *
     * @return self This collector instance for method chaining.
     */
    public function withExternalUrl(): self;

    /**
     * Transaction must have meta date field X.
     *
     * @param string $field Journal metadata date field name required to exist.
     *
     * @return self This collector instance for method chaining.
     */
    public function withMetaDate(string $field): self;

    /**
     * Will include notes.
     *
     * @return self This collector instance for method chaining.
     */
    public function withNotes(): self;

    /**
     * Limit results to a transactions without a bill.
     *
     * @return self This collector instance for method chaining.
     */
    public function withoutBill(): self;

    /**
     * Limit results to a transactions without a budget.
     *
     * @return self This collector instance for method chaining.
     */
    public function withoutBudget(): self;

    /**
     * Limit results to a transactions without a category.
     *
     * @return self This collector instance for method chaining.
     */
    public function withoutCategory(): self;

    /**
     * Transactions without an external ID
     *
     * @return self This collector instance for method chaining.
     */
    public function withoutExternalId(): self;

    /**
     * Transactions without an external URL
     *
     * @return self This collector instance for method chaining.
     */
    public function withoutExternalUrl(): self;

    /**
     * Limit results to transactions that have no notes or empty notes text.
     *
     * @return self This collector instance for method chaining.
     */
    public function withoutNotes(): self;

    /**
     * Limit results to transactions that have no tags assigned.
     *
     * @return self This collector instance for method chaining.
     */
    public function withoutTags(): self;

    /**
     * Add tag info.
     *
     * @return self This collector instance for method chaining.
     */
    public function withTagInformation(): self;

    /**
     * Filter transactions whose journal date year is on or after the given year.
     *
     * @param string $year Four-digit year lower bound (inclusive).
     *
     * @return self This collector instance for method chaining.
     */
    public function yearAfter(string $year): self;

    /**
     * Filter transactions whose journal date year is on or before the given year.
     *
     * @param string $year Four-digit year upper bound (inclusive).
     *
     * @return self This collector instance for method chaining.
     */
    public function yearBefore(string $year): self;

    /**
     * Filter transactions whose journal date falls in the given year.
     *
     * @param string $year Four-digit year to match.
     *
     * @return self This collector instance for method chaining.
     */
    public function yearIs(string $year): self;

    /**
     * Filter transactions whose journal date does not fall in the given year.
     *
     * @param string $year Four-digit year to exclude.
     *
     * @return self This collector instance for method chaining.
     */
    public function yearIsNot(string $year): self;
}
