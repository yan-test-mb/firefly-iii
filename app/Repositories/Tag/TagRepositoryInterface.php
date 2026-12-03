<?php

/**
 * TagRepositoryInterface.php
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

namespace FireflyIII\Repositories\Tag;

use Carbon\Carbon;
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\Location;
use FireflyIII\Models\Tag;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface TagRepositoryInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface TagRepositoryInterface
{
    /**
     * Count.
     *
     * @return int The resulting int.
     */
    public function count(): int;

    /**
     * This method destroys a tag.
     *
     * @param Tag $tag Tag.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroy(Tag $tag): bool;

    /**
     * Destroy all tags.
     *
     * @return void Nothing is returned.
     */
    public function destroyAll(): void;

    /**
     * Expense in period.
     *
     * @param Tag $tag Tag.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The resulting array.
     */
    public function expenseInPeriod(Tag $tag, Carbon $start, Carbon $end): array;

    /**
     * Find.
     *
     * @param int $tagId Tag ID.
     *
     * @return Tag|null The resulting Tag, or null when there is none.
     */
    public function find(int $tagId): ?Tag;

    /**
     * Find by tag.
     *
     * @param string $tag Tag.
     *
     * @return Tag|null The Tag by tag, or null when there is none.
     */
    public function findByTag(string $tag): ?Tag;

    /**
     * First use date.
     *
     * @param Tag $tag Tag.
     *
     * @return Carbon|null The use date, or null when there is none.
     */
    public function firstUseDate(Tag $tag): ?Carbon;

    /**
     * This method returns all the user's tags.
     *
     * @return Collection The resulting Collection.
     */
    public function get(): Collection;

    /**
     * Get attachments.
     *
     * @param Tag $tag Tag.
     *
     * @return Collection The attachments.
     */
    public function getAttachments(Tag $tag): Collection;

    /**
     * Get journal ids.
     *
     * @param Tag $tag Tag.
     *
     * @return array The journal ids.
     */
    public function getJournalIds(Tag $tag): array;

    /**
     * Return location, or NULL.
     *
     * @param Tag $tag Tag.
     *
     * @return Location|null The location, or null when there is none.
     */
    public function getLocation(Tag $tag): ?Location;

    /**
     * Get tags in year.
     *
     * @param int|null $year Year.
     *
     * @return array The tags in year.
     */
    public function getTagsInYear(?int $year): array;

    /**
     * Income in period.
     *
     * @param Tag $tag Tag.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The resulting array.
     */
    public function incomeInPeriod(Tag $tag, Carbon $start, Carbon $end): array;

    /**
     * Last use date.
     *
     * @param Tag $tag Tag.
     *
     * @return Carbon|null The resulting Carbon, or null when there is none.
     */
    public function lastUseDate(Tag $tag): ?Carbon;

    /**
     * Will return the newest tag (if known) or NULL.
     *
     * @return Tag|null The resulting Tag, or null when there is none.
     */
    public function newestTag(): ?Tag;

    /**
     * Will return the newest tag (if known) or NULL.
     *
     * @return Tag|null The resulting Tag, or null when there is none.
     */
    public function oldestTag(): ?Tag;

    /**
     * Period collection.
     *
     * @param Tag $tag Tag.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The resulting array.
     */
    public function periodCollection(Tag $tag, Carbon $start, Carbon $end): array;

    /**
     * Find one or more tags based on the query.
     *
     * @param string $query Query.
     *
     * @return Collection The tag.
     */
    public function searchTag(string $query): Collection;

    /**
     * Search the users tags.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The tags.
     */
    public function searchTags(string $query, int $limit): Collection;

    /**
     * This method stores a tag.
     *
     * @param array $data Data.
     *
     * @return Tag The resulting Tag.
     */
    public function store(array $data): Tag;

    /**
     * Calculates various amounts in tag.
     *
     * @param Tag $tag Tag.
     * @param Carbon|null $start Start.
     * @param Carbon|null $end End.
     *
     * @return array The resulting array.
     */
    public function sumsOfTag(Tag $tag, ?Carbon $start, ?Carbon $end): array;

    /**
     * Find one or more tags that start with the string in the query
     *
     * @param string $query Query.
     *
     * @return Collection The resulting Collection.
     */
    public function tagEndsWith(string $query): Collection;

    /**
     * Find one or more tags that start with the string in the query
     *
     * @param string $query Query.
     *
     * @return Collection The resulting Collection.
     */
    public function tagStartsWith(string $query): Collection;

    /**
     * Transferred in period.
     *
     * @param Tag $tag Tag.
     * @param Carbon $start Start.
     * @param Carbon $end End.
     *
     * @return array The resulting array.
     */
    public function transferredInPeriod(Tag $tag, Carbon $start, Carbon $end): array;

    /**
     * Update a tag.
     *
     * @param Tag $tag Tag.
     * @param array $data Data.
     *
     * @return Tag The resulting Tag.
     */
    public function update(Tag $tag, array $data): Tag;
}
