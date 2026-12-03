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
     * Account balance is.
     *
     * @param string $direction Direction.
     * @param string $operator Operator.
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function accountBalanceIs(string $direction, string $operator, string $value): self;

    /**
     * Get transactions with a specific amount.
     *
     * @param string $amount Amount.
     *
     * @return self This instance, for method chaining.
     */
    public function amountIs(string $amount): self;

    /**
     * Amount is not.
     *
     * @param string $amount Amount.
     *
     * @return self This instance, for method chaining.
     */
    public function amountIsNot(string $amount): self;

    /**
     * Get transactions where the amount is less than.
     *
     * @param string $amount Amount.
     *
     * @return self This instance, for method chaining.
     */
    public function amountLess(string $amount): self;

    /**
     * Get transactions where the foreign amount is more than.
     *
     * @param string $amount Amount.
     *
     * @return self This instance, for method chaining.
     */
    public function amountMore(string $amount): self;

    /**
     * Attachment name contains.
     *
     * @param string $name Name.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNameContains(string $name): self;

    /**
     * Attachment name does not contain.
     *
     * @param string $name Name.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNameDoesNotContain(string $name): self;

    /**
     * Attachment name does not end.
     *
     * @param string $name Name.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNameDoesNotEnd(string $name): self;

    /**
     * Attachment name does not start.
     *
     * @param string $name Name.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNameDoesNotStart(string $name): self;

    /**
     * Attachment name ends.
     *
     * @param string $name Name.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNameEnds(string $name): self;

    /**
     * Attachment name is.
     *
     * @param string $name Name.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNameIs(string $name): self;

    /**
     * Attachment name is not.
     *
     * @param string $name Name.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNameIsNot(string $name): self;

    /**
     * Attachment name starts.
     *
     * @param string $name Name.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNameStarts(string $name): self;

    /**
     * Attachment notes are.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNotesAre(string $value): self;

    /**
     * Attachment notes are not.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNotesAreNot(string $value): self;

    /**
     * Attachment notes contains.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNotesContains(string $value): self;

    /**
     * Attachment notes do not contain.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNotesDoNotContain(string $value): self;

    /**
     * Attachment notes do not end.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNotesDoNotEnd(string $value): self;

    /**
     * Attachment notes do not start.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNotesDoNotStart(string $value): self;

    /**
     * Attachment notes ends.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNotesEnds(string $value): self;

    /**
     * Attachment notes starts.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function attachmentNotesStarts(string $value): self;

    /**
     * Day after.
     *
     * @param string $day Day.
     *
     * @return self This instance, for method chaining.
     */
    public function dayAfter(string $day): self;

    /**
     * Day before.
     *
     * @param string $day Day.
     *
     * @return self This instance, for method chaining.
     */
    public function dayBefore(string $day): self;

    /**
     * Day is.
     *
     * @param string $day Day.
     *
     * @return self This instance, for method chaining.
     */
    public function dayIs(string $day): self;

    /**
     * Day is not.
     *
     * @param string $day Day.
     *
     * @return self This instance, for method chaining.
     */
    public function dayIsNot(string $day): self;

    /**
     * End of the description must not match:
     *
     * @param array $array Array.
     *
     * @return self This instance, for method chaining.
     */
    public function descriptionDoesNotEnd(array $array): self;

    /**
     * Beginning of the description must not start with:
     *
     * @param array $array Array.
     *
     * @return self This instance, for method chaining.
     */
    public function descriptionDoesNotStart(array $array): self;

    /**
     * End of the description must match:
     *
     * @param array $array Array.
     *
     * @return self This instance, for method chaining.
     */
    public function descriptionEnds(array $array): self;

    /**
     * Description must be:
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function descriptionIs(string $value): self;

    /**
     * Description must not be:
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function descriptionIsNot(string $value): self;

    /**
     * Beginning of the description must match:
     *
     * @param array $array Array.
     *
     * @return self This instance, for method chaining.
     */
    public function descriptionStarts(array $array): self;

    /**
     * These accounts must not be accounts.
     *
     * @param Collection $accounts Accounts.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeAccounts(Collection $accounts): self;

    /**
     * Exclude a specific set of bills
     *
     * @param Collection $bills Bills.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeBills(Collection $bills): self;

    /**
     * Exclude a budget
     *
     * @param Budget $budget Budget.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeBudget(Budget $budget): self;

    /**
     * Exclude a budget.
     *
     * @param Collection $budgets Budgets.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeBudgets(Collection $budgets): self;

    /**
     * Exclude a set of categories.
     *
     * @param Collection $categories Categories.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeCategories(Collection $categories): self;

    /**
     * Exclude a specific category
     *
     * @param Category $category Category.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeCategory(Category $category): self;

    /**
     * Limit results to NOT a specific currency, either foreign or normal one.
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeCurrency(TransactionCurrency $currency): self;

    /**
     * Exclude destination accounts.
     *
     * @param Collection $accounts Accounts.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeDestinationAccounts(Collection $accounts): self;

    /**
     * Look for specific external ID's.
     *
     * @param string $externalId External ID.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeExternalId(string $externalId): self;

    /**
     * Exclude external url.
     *
     * @param string $url Url.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeExternalUrl(string $url): self;

    /**
     * Limit results to exclude a specific foreign currency.
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeForeignCurrency(TransactionCurrency $currency): self;

    /**
     * Limit the result to NOT a set of specific transaction groups.
     *
     * @param array $groupIds Group ids.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeIds(array $groupIds): self;

    /**
     * Look for specific external ID's.
     *
     * @param string $internalReference Internal reference.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeInternalReference(string $internalReference): self;

    /**
     * Limit the result to NOT a set of specific transaction journals.
     *
     * @param array $journalIds Journal ids.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeJournalIds(array $journalIds): self;

    /**
     * Exclude meta date range.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeMetaDateRange(Carbon $start, Carbon $end, string $field): self;

    /**
     * Exclude object range.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeObjectRange(Carbon $start, Carbon $end, string $field): self;

    /**
     * Exclude range.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeRange(Carbon $start, Carbon $end): self;

    /**
     * Exclude recurrence ID.
     *
     * @param string $recurringId Recurring ID.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeRecurrenceId(string $recurringId): self;

    /**
     * Exclude words in descriptions.
     *
     * @param array $array Array.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeSearchWords(array $array): self;

    /**
     * These accounts must not be source accounts.
     *
     * @param Collection $accounts Accounts.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeSourceAccounts(Collection $accounts): self;

    /**
     * Limit the included transaction types.
     *
     * @param array $types Types.
     *
     * @return self This instance, for method chaining.
     */
    public function excludeTypes(array $types): self;

    /**
     * Exists.
     *
     * @return self This instance, for method chaining.
     */
    public function exists(): self;

    /**
     * External ID contains.
     *
     * @param string $externalId External ID.
     *
     * @return self This instance, for method chaining.
     */
    public function externalIdContains(string $externalId): self;

    /**
     * External ID does not contain.
     *
     * @param string $externalId External ID.
     *
     * @return self This instance, for method chaining.
     */
    public function externalIdDoesNotContain(string $externalId): self;

    /**
     * External ID does not end.
     *
     * @param string $externalId External ID.
     *
     * @return self This instance, for method chaining.
     */
    public function externalIdDoesNotEnd(string $externalId): self;

    /**
     * External ID does not start.
     *
     * @param string $externalId External ID.
     *
     * @return self This instance, for method chaining.
     */
    public function externalIdDoesNotStart(string $externalId): self;

    /**
     * External ID ends.
     *
     * @param string $externalId External ID.
     *
     * @return self This instance, for method chaining.
     */
    public function externalIdEnds(string $externalId): self;

    /**
     * External ID starts.
     *
     * @param string $externalId External ID.
     *
     * @return self This instance, for method chaining.
     */
    public function externalIdStarts(string $externalId): self;

    /**
     * External url contains.
     *
     * @param string $url Url.
     *
     * @return self This instance, for method chaining.
     */
    public function externalUrlContains(string $url): self;

    /**
     * External url does not contain.
     *
     * @param string $url Url.
     *
     * @return self This instance, for method chaining.
     */
    public function externalUrlDoesNotContain(string $url): self;

    /**
     * External url does not end.
     *
     * @param string $url Url.
     *
     * @return self This instance, for method chaining.
     */
    public function externalUrlDoesNotEnd(string $url): self;

    /**
     * External url does not start.
     *
     * @param string $url Url.
     *
     * @return self This instance, for method chaining.
     */
    public function externalUrlDoesNotStart(string $url): self;

    /**
     * External url ends.
     *
     * @param string $url Url.
     *
     * @return self This instance, for method chaining.
     */
    public function externalUrlEnds(string $url): self;

    /**
     * External url starts.
     *
     * @param string $url Url.
     *
     * @return self This instance, for method chaining.
     */
    public function externalUrlStarts(string $url): self;

    /**
     * Ensure the search will find nothing at all, zero results.
     *
     * @return self This instance, for method chaining.
     */
    public function findNothing(): self;

    /**
     * Get transactions with a specific foreign amount.
     *
     * @param string $amount Amount.
     *
     * @return self This instance, for method chaining.
     */
    public function foreignAmountIs(string $amount): self;

    /**
     * Get transactions with a specific foreign amount.
     *
     * @param string $amount Amount.
     *
     * @return self This instance, for method chaining.
     */
    public function foreignAmountIsNot(string $amount): self;

    /**
     * Get transactions where the amount is less than.
     *
     * @param string $amount Amount.
     *
     * @return self This instance, for method chaining.
     */
    public function foreignAmountLess(string $amount): self;

    /**
     * Get transactions where the foreign amount is more than.
     *
     * @param string $amount Amount.
     *
     * @return self This instance, for method chaining.
     */
    public function foreignAmountMore(string $amount): self;

    /**
     * Get expand group search.
     *
     * @return bool True on success, false otherwise.
     */
    public function getExpandGroupSearch(): bool;

    /**
     * Return the transaction journals without group information. Is useful in some instances.
     *
     * @return array The extracted journals.
     */
    public function getExtractedJournals(): array;

    /**
     * Return the groups.
     *
     * @return Collection The groups.
     */
    public function getGroups(): Collection;

    /**
     * Same as getGroups but everything is in a paginator.
     *
     * @return LengthAwarePaginator The paginated groups.
     */
    public function getPaginatedGroups(): LengthAwarePaginator;

    /**
     * Has any tag.
     *
     * @return self This instance, for method chaining.
     */
    public function hasAnyTag(): self;

    /**
     * Has attachments
     *
     * @return self This instance, for method chaining.
     */
    public function hasAttachments(): self;

    /**
     * Has foreign currency ID.
     *
     * @return self This instance, for method chaining.
     */
    public function hasForeignCurrencyId(): self;

    /**
     * Has no attachments
     *
     * @return self This instance, for method chaining.
     */
    public function hasNoAttachments(): self;

    /**
     * Has no foreign currency ID.
     *
     * @return self This instance, for method chaining.
     */
    public function hasNoForeignCurrencyId(): self;

    /**
     * Internal reference contains.
     *
     * @param string $internalReference Internal reference.
     *
     * @return self This instance, for method chaining.
     */
    public function internalReferenceContains(string $internalReference): self;

    /**
     * Internal reference does not contain.
     *
     * @param string $internalReference Internal reference.
     *
     * @return self This instance, for method chaining.
     */
    public function internalReferenceDoesNotContain(string $internalReference): self;

    /**
     * Internal reference does not end.
     *
     * @param string $internalReference Internal reference.
     *
     * @return self This instance, for method chaining.
     */
    public function internalReferenceDoesNotEnd(string $internalReference): self;

    /**
     * Internal reference does not start.
     *
     * @param string $internalReference Internal reference.
     *
     * @return self This instance, for method chaining.
     */
    public function internalReferenceDoesNotStart(string $internalReference): self;

    /**
     * Internal reference ends.
     *
     * @param string $internalReference Internal reference.
     *
     * @return self This instance, for method chaining.
     */
    public function internalReferenceEnds(string $internalReference): self;

    /**
     * Internal reference starts.
     *
     * @param string $internalReference Internal reference.
     *
     * @return self This instance, for method chaining.
     */
    public function internalReferenceStarts(string $internalReference): self;

    /**
     * Only journals that are reconciled.
     *
     * @return self This instance, for method chaining.
     */
    public function isNotReconciled(): self;

    /**
     * Only journals that are reconciled.
     *
     * @return self This instance, for method chaining.
     */
    public function isReconciled(): self;

    /**
     * Meta day after.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function metaDayAfter(string $day, string $field): self;

    /**
     * Meta day before.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function metaDayBefore(string $day, string $field): self;

    /**
     * Meta day is.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function metaDayIs(string $day, string $field): self;

    /**
     * Meta day is not.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function metaDayIsNot(string $day, string $field): self;

    /**
     * Meta month after.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function metaMonthAfter(string $month, string $field): self;

    /**
     * Meta month before.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function metaMonthBefore(string $month, string $field): self;

    /**
     * Meta month is.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function metaMonthIs(string $month, string $field): self;

    /**
     * Meta month is not.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function metaMonthIsNot(string $month, string $field): self;

    /**
     * Meta year after.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function metaYearAfter(string $year, string $field): self;

    /**
     * Meta year before.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function metaYearBefore(string $year, string $field): self;

    /**
     * Meta year is.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function metaYearIs(string $year, string $field): self;

    /**
     * Meta year is not.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function metaYearIsNot(string $year, string $field): self;

    /**
     * Month after.
     *
     * @param string $month Month.
     *
     * @return self This instance, for method chaining.
     */
    public function monthAfter(string $month): self;

    /**
     * Month before.
     *
     * @param string $month Month.
     *
     * @return self This instance, for method chaining.
     */
    public function monthBefore(string $month): self;

    /**
     * Month is.
     *
     * @param string $month Month.
     *
     * @return self This instance, for method chaining.
     */
    public function monthIs(string $month): self;

    /**
     * Month is not.
     *
     * @param string $month Month.
     *
     * @return self This instance, for method chaining.
     */
    public function monthIsNot(string $month): self;

    /**
     * Notes contain.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function notesContain(string $value): self;

    /**
     * Notes do not contain.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function notesDoNotContain(string $value): self;

    /**
     * Notes dont end with.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function notesDontEndWith(string $value): self;

    /**
     * Notes dont start with.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function notesDontStartWith(string $value): self;

    /**
     * Notes end with.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function notesEndWith(string $value): self;

    /**
     * Notes exactly.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function notesExactly(string $value): self;

    /**
     * Notes exactly not.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function notesExactlyNot(string $value): self;

    /**
     * Notes start with.
     *
     * @param string $value Value.
     *
     * @return self This instance, for method chaining.
     */
    public function notesStartWith(string $value): self;

    /**
     * Object day after.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function objectDayAfter(string $day, string $field): self;

    /**
     * Object day before.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function objectDayBefore(string $day, string $field): self;

    /**
     * Object day is.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function objectDayIs(string $day, string $field): self;

    /**
     * Object day is not.
     *
     * @param string $day Day.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function objectDayIsNot(string $day, string $field): self;

    /**
     * Object month after.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function objectMonthAfter(string $month, string $field): self;

    /**
     * Object month before.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function objectMonthBefore(string $month, string $field): self;

    /**
     * Object month is.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function objectMonthIs(string $month, string $field): self;

    /**
     * Object month is not.
     *
     * @param string $month Month.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function objectMonthIsNot(string $month, string $field): self;

    /**
     * Object year after.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function objectYearAfter(string $year, string $field): self;

    /**
     * Object year before.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function objectYearBefore(string $year, string $field): self;

    /**
     * Object year is.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function objectYearIs(string $year, string $field): self;

    /**
     * Object year is not.
     *
     * @param string $year Year.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function objectYearIsNot(string $year, string $field): self;

    /**
     * Define which accounts can be part of the source and destination transactions.
     *
     * @param Collection $accounts Accounts.
     *
     * @return self This instance, for method chaining.
     */
    public function setAccounts(Collection $accounts): self;

    /**
     * Collect transactions after a specific date.
     *
     * @param Carbon $date Date.
     *
     * @return self This instance, for method chaining.
     */
    public function setAfter(Carbon $date): self;

    /**
     * Limit results to a SPECIFIC set of tags.
     *
     * @param Collection $tags Tags.
     *
     * @return self This instance, for method chaining.
     */
    public function setAllTags(Collection $tags): self;

    /**
     * Collect transactions before a specific date.
     *
     * @param Carbon $date Date.
     *
     * @return self This instance, for method chaining.
     */
    public function setBefore(Carbon $date): self;

    /**
     * Limit the search to a specific bill.
     *
     * @param Bill $bill Bill.
     *
     * @return self This instance, for method chaining.
     */
    public function setBill(Bill $bill): self;

    /**
     * Limit the search to a specific set of bills.
     *
     * @param Collection $bills Bills.
     *
     * @return self This instance, for method chaining.
     */
    public function setBills(Collection $bills): self;

    /**
     * Both source AND destination must be in this list of accounts.
     *
     * @param Collection $accounts Accounts.
     *
     * @return self This instance, for method chaining.
     */
    public function setBothAccounts(Collection $accounts): self;

    /**
     * Limit the search to a specific budget.
     *
     * @param Budget $budget Budget.
     *
     * @return self This instance, for method chaining.
     */
    public function setBudget(Budget $budget): self;

    /**
     * Limit the search to a specific set of budgets.
     *
     * @param Collection $budgets Budgets.
     *
     * @return self This instance, for method chaining.
     */
    public function setBudgets(Collection $budgets): self;

    /**
     * Limit the search to a specific bunch of categories.
     *
     * @param Collection $categories Categories.
     *
     * @return self This instance, for method chaining.
     */
    public function setCategories(Collection $categories): self;

    /**
     * Limit the search to a specific category.
     *
     * @param Category $category Category.
     *
     * @return self This instance, for method chaining.
     */
    public function setCategory(Category $category): self;

    /**
     * Collect transactions created on a specific date.
     *
     * @param Carbon $date Date.
     *
     * @return self This instance, for method chaining.
     */
    public function setCreatedAt(Carbon $date): self;

    /**
     * Limit results to a specific currency, either foreign or normal one.
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return self This instance, for method chaining.
     */
    public function setCurrency(TransactionCurrency $currency): self;

    /**
     * Set destination accounts.
     *
     * @param Collection $accounts Accounts.
     *
     * @return self This instance, for method chaining.
     */
    public function setDestinationAccounts(Collection $accounts): self;

    /**
     * Set the end time of the results to return.
     *
     * @param Carbon $end End.
     *
     * @return self This instance, for method chaining.
     */
    public function setEnd(Carbon $end): self;

    /**
     * Set expand group search.
     *
     * @param bool $expandGroupSearch Expand group search.
     *
     * @return self This instance, for method chaining.
     */
    public function setExpandGroupSearch(bool $expandGroupSearch): self;

    /**
     * Look for specific external ID's.
     *
     * @param string $externalId External ID.
     *
     * @return self This instance, for method chaining.
     */
    public function setExternalId(string $externalId): self;

    /**
     * Set external url.
     *
     * @param string $url Url.
     *
     * @return self This instance, for method chaining.
     */
    public function setExternalUrl(string $url): self;

    /**
     * Limit results to a specific foreign currency.
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return self This instance, for method chaining.
     */
    public function setForeignCurrency(TransactionCurrency $currency): self;

    /**
     * Limit the result to a set of specific transaction groups.
     *
     * @param array $groupIds Group ids.
     *
     * @return self This instance, for method chaining.
     */
    public function setIds(array $groupIds): self;

    /**
     * Look for specific external ID's.
     *
     * @param string $internalReference Internal reference.
     *
     * @return self This instance, for method chaining.
     */
    public function setInternalReference(string $internalReference): self;

    /**
     * Limit the result to a set of specific transaction journals.
     *
     * @param array $journalIds Journal ids.
     *
     * @return self This instance, for method chaining.
     */
    public function setJournalIds(array $journalIds): self;

    /**
     * Limit the number of returned entries.
     *
     * @param int $limit Limit.
     *
     * @return self This instance, for method chaining.
     */
    public function setLimit(int $limit): self;

    /**
     * Collect transactions after a specific date.
     *
     * @param Carbon $date Date.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function setMetaAfter(Carbon $date, string $field): self;

    /**
     * Collect transactions before a specific date.
     *
     * @param Carbon $date Date.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function setMetaBefore(Carbon $date, string $field): self;

    /**
     * Set the start and end time of the results to return, based on meta data.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function setMetaDateRange(Carbon $start, Carbon $end, string $field): self;

    /**
     * Limit results to a specific currency, either foreign or normal one.
     *
     * @param TransactionCurrency $currency Currency.
     *
     * @return self This instance, for method chaining.
     */
    public function setNormalCurrency(TransactionCurrency $currency): self;

    /**
     * Define which accounts can NOT be part of the source and destination transactions.
     *
     * @param Collection $accounts Accounts.
     *
     * @return self This instance, for method chaining.
     */
    public function setNotAccounts(Collection $accounts): self;

    /**
     * Set object after.
     *
     * @param Carbon $date Date.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function setObjectAfter(Carbon $date, string $field): self;

    /**
     * Set object before.
     *
     * @param Carbon $date Date.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function setObjectBefore(Carbon $date, string $field): self;

    /**
     * Set object range.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function setObjectRange(Carbon $start, Carbon $end, string $field): self;

    /**
     * Set the page to get.
     *
     * @param int $page Page.
     *
     * @return self This instance, for method chaining.
     */
    public function setPage(int $page): self;

    /**
     * Set the start and end time of the results to return.
     *
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return self This instance, for method chaining.
     */
    public function setRange(Carbon $start, Carbon $end): self;

    /**
     * Look for specific recurring ID's.
     *
     * @param string $recurringId Recurring ID.
     *
     * @return self This instance, for method chaining.
     */
    public function setRecurrenceId(string $recurringId): self;

    /**
     * Search for words in descriptions.
     *
     * @param array $array Array.
     *
     * @return self This instance, for method chaining.
     */
    public function setSearchWords(array $array): self;

    /**
     * Set sepa ct.
     *
     * @param string $sepaCT Sepa ct.
     *
     * @return self This instance, for method chaining.
     */
    public function setSepaCT(string $sepaCT): self;

    /**
     * Set sorting.
     *
     * @param array $instructions Instructions.
     *
     * @return self This instance, for method chaining.
     */
    public function setSorting(array $instructions): self;

    /**
     * Set source accounts.
     *
     * @param Collection $accounts Accounts.
     *
     * @return self This instance, for method chaining.
     */
    public function setSourceAccounts(Collection $accounts): self;

    /**
     * Set the start time of the results to return.
     *
     * @param Carbon $start Start.
     *
     * @return self This instance, for method chaining.
     */
    public function setStart(Carbon $start): self;

    /**
     * Limit results to a specific tag.
     *
     * @param Tag $tag Tag.
     *
     * @return self This instance, for method chaining.
     */
    public function setTag(Tag $tag): self;

    /**
     * Limit results to any of the specified tags.
     *
     * @param Collection $tags Tags.
     *
     * @return self This instance, for method chaining.
     */
    public function setTags(Collection $tags): self;

    /**
     * Limit the search to one specific transaction group.
     *
     * @param TransactionGroup $transactionGroup Transaction group.
     *
     * @return self This instance, for method chaining.
     */
    public function setTransactionGroup(TransactionGroup $transactionGroup): self;

    /**
     * Limit the included transaction types.
     *
     * @param array $types Types.
     *
     * @return self This instance, for method chaining.
     */
    public function setTypes(array $types): self;

    /**
     * Collect transactions updated on a specific date.
     *
     * @param Carbon $date Date.
     *
     * @return self This instance, for method chaining.
     */
    public function setUpdatedAt(Carbon $date): self;

    /**
     * Set the user object and start the query.
     *
     * @param User $user User.
     *
     * @return self This instance, for method chaining.
     */
    public function setUser(User $user): self;

    /**
     * Set the user group object and start the query.
     *
     * @param UserGroup $userGroup User group.
     *
     * @return self This instance, for method chaining.
     */
    public function setUserGroup(UserGroup $userGroup): self;

    /**
     * Only when does not have these tags
     *
     * @param Collection $tags Tags.
     *
     * @return self This instance, for method chaining.
     */
    public function setWithoutSpecificTags(Collection $tags): self;

    /**
     * Either account can be set, but NOT both. This effectively excludes internal transfers.
     *
     * @param Collection $accounts Accounts.
     *
     * @return self This instance, for method chaining.
     */
    public function setXorAccounts(Collection $accounts): self;

    /**
     * Sort the collection on a column.
     *
     * @param Collection $collection Collection.
     *
     * @return Collection The resulting Collection.
     */
    public function sortCollection(Collection $collection): Collection;

    /**
     * Will include the source and destination account names and types.
     *
     * @return self This instance, for method chaining.
     */
    public function withAccountInformation(): self;

    /**
     * Any notes, no matter what.
     *
     * @return self This instance, for method chaining.
     */
    public function withAnyNotes(): self;

    /**
     * Automatically include all stuff required to make API calls work.
     *
     * @return self This instance, for method chaining.
     */
    public function withAPIInformation(): self;

    /**
     * Add basic info on attachments of transactions.
     *
     * @return self This instance, for method chaining.
     */
    public function withAttachmentInformation(): self;

    /**
     * Limit results to transactions without a bill..
     *
     * @return self This instance, for method chaining.
     */
    public function withBill(): self;

    /**
     * Include bill name + ID.
     *
     * @return self This instance, for method chaining.
     */
    public function withBillInformation(): self;

    /**
     * Limit results to a transactions with a budget.
     *
     * @return self This instance, for method chaining.
     */
    public function withBudget(): self;

    /**
     * Will include budget ID + name, if any.
     *
     * @return self This instance, for method chaining.
     */
    public function withBudgetInformation(): self;

    /**
     * Limit results to a transactions with a category.
     *
     * @return self This instance, for method chaining.
     */
    public function withCategory(): self;

    /**
     * Will include category ID + name, if any.
     *
     * @return self This instance, for method chaining.
     */
    public function withCategoryInformation(): self;

    /**
     * Transactions with any external ID
     *
     * @return self This instance, for method chaining.
     */
    public function withExternalId(): self;

    /**
     * Transactions with any external URL
     *
     * @return self This instance, for method chaining.
     */
    public function withExternalUrl(): self;

    /**
     * Transaction must have meta date field X.
     *
     * @param string $field Field.
     *
     * @return self This instance, for method chaining.
     */
    public function withMetaDate(string $field): self;

    /**
     * Will include notes.
     *
     * @return self This instance, for method chaining.
     */
    public function withNotes(): self;

    /**
     * Limit results to a transactions without a bill.
     *
     * @return self This instance, for method chaining.
     */
    public function withoutBill(): self;

    /**
     * Limit results to a transactions without a budget.
     *
     * @return self This instance, for method chaining.
     */
    public function withoutBudget(): self;

    /**
     * Limit results to a transactions without a category.
     *
     * @return self This instance, for method chaining.
     */
    public function withoutCategory(): self;

    /**
     * Transactions without an external ID
     *
     * @return self This instance, for method chaining.
     */
    public function withoutExternalId(): self;

    /**
     * Transactions without an external URL
     *
     * @return self This instance, for method chaining.
     */
    public function withoutExternalUrl(): self;

    /**
     * Without notes.
     *
     * @return self This instance, for method chaining.
     */
    public function withoutNotes(): self;

    /**
     * Without tags.
     *
     * @return self This instance, for method chaining.
     */
    public function withoutTags(): self;

    /**
     * Add tag info.
     *
     * @return self This instance, for method chaining.
     */
    public function withTagInformation(): self;

    /**
     * Year after.
     *
     * @param string $year Year.
     *
     * @return self This instance, for method chaining.
     */
    public function yearAfter(string $year): self;

    /**
     * Year before.
     *
     * @param string $year Year.
     *
     * @return self This instance, for method chaining.
     */
    public function yearBefore(string $year): self;

    /**
     * Year is.
     *
     * @param string $year Year.
     *
     * @return self This instance, for method chaining.
     */
    public function yearIs(string $year): self;

    /**
     * Year is not.
     *
     * @param string $year Year.
     *
     * @return self This instance, for method chaining.
     */
    public function yearIsNot(string $year): self;
}
