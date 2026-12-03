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
     * Category ends with.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The resulting Collection.
     */
    public function categoryEndsWith(string $query, int $limit): Collection;

    /**
     * Category starts with.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The resulting Collection.
     */
    public function categoryStartsWith(string $query, int $limit): Collection;

    /**
     * Destroy.
     *
     * @param Category $category Category.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroy(Category $category): bool;

    /**
     * Delete all categories.
     *
     * @return void Nothing is returned.
     */
    public function destroyAll(): void;

    /**
     * Find a category or return NULL
     *
     * @param int $categoryId Category ID.
     *
     * @return Category|null The resulting Category, or null when there is none.
     */
    public function find(int $categoryId): ?Category;

    /**
     * Find a category.
     *
     * @param string $name Name.
     *
     * @return Category|null The Category by name, or null when there is none.
     */
    public function findByName(string $name): ?Category;

    /**
     * Find category.
     *
     * @param int|null $categoryId Category ID.
     * @param string|null $categoryName Category name.
     *
     * @return Category|null The category, or null when there is none.
     */
    public function findCategory(?int $categoryId, ?string $categoryName): ?Category;

    /**
     * First use date.
     *
     * @param Category $category Category.
     *
     * @return Carbon|null The use date, or null when there is none.
     */
    public function firstUseDate(Category $category): ?Carbon;

    /**
     * Get attachments.
     *
     * @param Category $category Category.
     *
     * @return Collection The attachments.
     */
    public function getAttachments(Category $category): Collection;

    /**
     * Get all categories with ID's.
     *
     * @param array $categoryIds Category ids.
     *
     * @return Collection The Collection by ids.
     */
    public function getByIds(array $categoryIds): Collection;

    /**
     * Returns a list of all the categories belonging to a user.
     *
     * @param array $sort Sort.
     * @param array $filter Filter.
     *
     * @return Collection The categories.
     */
    public function getCategories(array $sort = [], array $filter = []): Collection;

    /**
     * Get note text.
     *
     * @param Category $category Category.
     *
     * @return string|null The note text, or null when there is none.
     */
    public function getNoteText(Category $category): ?string;

    /**
     * Return most recent transaction(journal) date or null when never used before.
     *
     * @param Category $category Category.
     * @param Collection $accounts Accounts.
     *
     * @return Carbon|null The resulting Carbon, or null when there is none.
     */
    public function lastUseDate(Category $category, Collection $accounts): ?Carbon;

    /**
     * Period collection.
     *
     * @param Category $category Category.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The resulting array.
     */
    public function periodCollection(Category $category, Carbon $start, Carbon $end): array;

    /**
     * Remove notes.
     *
     * @param Category $category Category.
     *
     * @return void Nothing is returned.
     */
    public function removeNotes(Category $category): void;

    /**
     * Search category.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The category.
     */
    public function searchCategory(string $query, int $limit): Collection;

    /**
     * @throws FireflyException
     *
     * @param array $data Data.
     *
     * @return Category The resulting Category.
     */
    public function store(array $data): Category;

    /**
     * Update.
     *
     * @param Category $category Category.
     * @param array $data Data.
     *
     * @return Category The resulting Category.
     */
    public function update(Category $category, array $data): Category;

    /**
     * Update notes.
     *
     * @param Category $category Category.
     * @param string $notes Notes.
     *
     * @return void Nothing is returned.
     */
    public function updateNotes(Category $category, string $notes): void;
}
