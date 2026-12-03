<?php

/**
 * CategoryRepositoryInterface.php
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

namespace FireflyIII\Repositories\Category;

use Carbon\Carbon;
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\Category;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface CategoryRepositoryInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface CategoryRepositoryInterface
{
    /**
     * Search the user’s categories by name suffix.
     *
     * @param string $query Suffix to match; an empty string leaves names unfiltered.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, Category> Up to the requested number of matching categories.
     */
    public function categoryEndsWith(string $query, int $limit): Collection;

    /**
     * Search the user’s categories by name prefix.
     *
     * @param string $query Prefix to match; an empty string leaves names unfiltered.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, Category> Up to the requested number of matching categories.
     */
    public function categoryStartsWith(string $query, int $limit): Collection;

    /**
     * Remove the category and clear its associations through the deletion service.
     *
     * @param Category $category Category whose associations or fields are being accessed.
     *
     * @return bool True once the deletion service returns; failures are not reported as false.
     */
    public function destroy(Category $category): bool;

    /**
     * Delete all categories.
     *
     * @return void No value; matching records and links are removed.
     */
    public function destroyAll(): void;

    /**
     * Find a category or return NULL
     *
     * @param int $categoryId Primary key of the category to retrieve.
     *
     * @return Category|null The user’s category, or null if the ID is not found.
     */
    public function find(int $categoryId): ?Category;

    /**
     * Find a category.
     *
     * @param string $name Full category name to match.
     *
     * @return Category|null The first matching category, or null if none matches.
     */
    public function findByName(string $name): ?Category;

    /**
     * Resolve a category by ID or name, creating it if a nonempty name is supplied and neither lookup matches.
     *
     * @param int|null $categoryId Category ID to try first, or null to use the name.
     * @param string|null $categoryName Fallback category name to look up or create, or null if absent.
     *
     * @return Category|null Existing or newly created category, or null if no ID matched and no name was provided.
     */
    public function findCategory(?int $categoryId, ?string $categoryName): ?Category;

    /**
     * Find the earliest dated journal or transaction associated with the category.
     *
     * @param Category $category Category whose associations or fields are being accessed.
     *
     * @return Carbon|null Date of first use, or null if no dated entry is linked.
     */
    public function firstUseDate(Category $category): ?Carbon;

    /**
     * Load category attachments and populate file availability and note text.
     *
     * @param Category $category Category whose associations or fields are being accessed.
     *
     * @return Collection<int, \FireflyIII\Models\Attachment> Attachments for this category, each with file_exists and notes_text set.
     */
    public function getAttachments(Category $category): Collection;

    /**
     * Get all categories with ID's.
     *
     * @param array<int> $categoryIds Primary keys of categories to fetch.
     *
     * @return Collection<int, Category> Matching categories; unknown IDs and other users’ categories are omitted.
     */
    public function getByIds(array $categoryIds): Collection;

    /**
     * Returns a list of all the categories belonging to a user.
     *
     * @param array $sort List of column and direction pairs for sorting.
     * @param array $filter Map of field names to search terms, with object_group_id handled as a group membership filter.
     *
     * @return Collection<int, Category> Matching categories with attachments loaded, ordered by name when no sort is supplied.
     */
    public function getCategories(array $sort = [], array $filter = []): Collection;

    /**
     * Read the first note attached to the category.
     *
     * @param Category $category Category whose associations or fields are being accessed.
     *
     * @return string|null Saved note text, or null if there is no note.
     */
    public function getNoteText(Category $category): ?string;

    /**
     * Return most recent transaction(journal) date or null when never used before.
     *
     * @param Category $category Category whose associations or fields are being accessed.
     * @param Collection $accounts Collection of accounts to restrict the lookup to.
     *
     * @return Carbon|null Date of the latest matching journal or transaction, or null when neither is found.
     */
    public function lastUseDate(Category $category, Collection $accounts): ?Carbon;

    /**
     * Read positive transaction legs linked to the category in the inclusive date range.
     *
     * @param Category $category Category whose associations or fields are being accessed.
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     *
     * @return array Rows containing transaction dates, types, amounts and original, foreign and primary currency information.
     */
    public function periodCollection(Category $category, Carbon $start, Carbon $end): array;

    /**
     * Remove notes.
     *
     * @param Category $category Category whose associations or fields are being accessed.
     *
     * @return void No value; the notes are deleted.
     */
    public function removeNotes(Category $category): void;

    /**
     * Search the user’s categories by a substring of the name.
     *
     * @param string $query Substring to match, or an empty string to leave names unfiltered.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, Category> Up to the requested number of categories, sorted by name.
     */
    public function searchCategory(string $query, int $limit): Collection;

    /**
     * Find or create the named category and apply any supplied notes and object grouping.
     *
     * @throws FireflyException
     *
     * @param array $data Category name with optional color, notes, object_group_title and object_group_id.
     *
     * @return Category Saved category, whether newly created or reused.
     */
    public function store(array $data): Category;

    /**
     * Apply changes to the category using the category update service.
     *
     * @param Category $category Category whose associations or fields are being accessed.
     * @param array $data Fields to change, such as name, color, notes or object group.
     *
     * @return Category Updated category record.
     */
    public function update(Category $category, array $data): Category;

    /**
     * Replace the first category note, creating one if necessary.
     *
     * @param Category $category Category whose associations or fields are being accessed.
     * @param string $notes Note text to trim and save.
     *
     * @return void No value; the note is saved.
     */
    public function updateNotes(Category $category, string $notes): void;
}
