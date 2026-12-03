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
     * Count the current user’s tags.
     *
     * @return int Number of user-owned tags.
     */
    public function count(): int;

    /**
     * This method destroys a tag.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     *
     * @return bool True after the tag and its journal links are deleted.
     */
    public function destroy(Tag $tag): bool;

    /**
     * Destroy all tags.
     *
     * @return void No value; tag and link records are removed.
     */
    public function destroyAll(): void;

    /**
     * Collect tagged withdrawal journals during the specified period.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     *
     * @return array Extracted withdrawal journal rows with amounts and currencies.
     */
    public function expenseInPeriod(Tag $tag, Carbon $start, Carbon $end): array;

    /**
     * Look up one of the current user’s tags by ID.
     *
     * @param int $tagId Primary key of the tag to retrieve.
     *
     * @return Tag|null Matching tag, or null if the ID is not found in the user’s tags.
     */
    public function find(int $tagId): ?Tag;

    /**
     * Find the current user’s tag with the given exact text.
     *
     * @param string $tag Full tag label to match.
     *
     * @return Tag|null First matching tag, or null if none exists.
     */
    public function findByTag(string $tag): ?Tag;

    /**
     * Read the date of the earliest journal with the tag.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     *
     * @return Carbon|null Earliest linked journal date, or null if the tag has not been used.
     */
    public function firstUseDate(Tag $tag): ?Carbon;

    /**
     * This method returns all the user's tags.
     *
     * @return Collection<int, Tag> User-owned tags in label order.
     */
    public function get(): Collection;

    /**
     * Load tag attachments and add file status and notes.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     *
     * @return Collection<int, \FireflyIII\Models\Attachment> Tag attachments enriched with file availability and note text.
     */
    public function getAttachments(Tag $tag): Collection;

    /**
     * Find journals carrying the tag.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     *
     * @return array<int> Primary keys of transaction journals assigned the tag.
     */
    public function getJournalIds(Tag $tag): array;

    /**
     * Return location, or NULL.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     *
     * @return Location|null Tag location, or null when none is stored.
     */
    public function getLocation(Tag $tag): ?Location;

    /**
     * Build tag cloud entries for a calendar year or for undated tags.
     *
     * @param int|null $year Tag date year clamped to 1970 through 2038, or null to select undated tags.
     *
     * @return array Map keyed by tag ID containing label, ID, creation timestamp, first location and attachments.
     */
    public function getTagsInYear(?int $year): array;

    /**
     * Collect tagged deposit journals during the specified period.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     *
     * @return array Extracted deposit journal rows with amounts and currencies.
     */
    public function incomeInPeriod(Tag $tag, Carbon $start, Carbon $end): array;

    /**
     * Read the date of the latest journal with the tag.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     *
     * @return Carbon|null Latest linked journal date, or null if the tag has not been used.
     */
    public function lastUseDate(Tag $tag): ?Carbon;

    /**
     * Will return the newest tag (if known) or NULL.
     *
     * @return Tag|null Tag with the latest non-null date, or null if none of the user’s tags is dated.
     */
    public function newestTag(): ?Tag;

    /**
     * Will return the newest tag (if known) or NULL.
     *
     * @return Tag|null Tag with the earliest non-null date, or null if none of the user’s tags is dated.
     */
    public function oldestTag(): ?Tag;

    /**
     * Read positive transaction legs from tagged journals in the inclusive date range.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     *
     * @return array Rows with transaction dates, types, amounts and currency details.
     */
    public function periodCollection(Tag $tag, Carbon $start, Carbon $end): array;

    /**
     * Find one or more tags based on the query.
     *
     * @param string $query Substring to look for within the tag label.
     *
     * @return Collection<int, Tag> All tags matching the substring.
     */
    public function searchTag(string $query): Collection;

    /**
     * Search the users tags.
     *
     * @param string $query Label substring to match, or an empty string to skip filtering.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, Tag> Limited set of tags that match the query.
     */
    public function searchTags(string $query, int $limit): Collection;

    /**
     * This method stores a tag.
     *
     * @param array $data Tag label and optional date, description and location fields.
     *
     * @return Tag Created tag; inability to save one causes an exception.
     */
    public function store(array $data): Tag;

    /**
     * Calculates various amounts in tag.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     * @param Carbon|null $start Lower date bound; if either bound is null no date range is applied.
     * @param Carbon|null $end Upper date bound; if either bound is null no date range is applied.
     *
     * @return array Currency ID map with metadata and decimal totals for withdrawal, deposit, transfer, reconciliation and opening balance.
     */
    public function sumsOfTag(Tag $tag, ?Carbon $start, ?Carbon $end): array;

    /**
     * Find one or more tags that start with the string in the query
     *
     * @param string $query Suffix to match against the label.
     *
     * @return Collection<int, Tag> Tags ending with the supplied text.
     */
    public function tagEndsWith(string $query): Collection;

    /**
     * Find one or more tags that start with the string in the query
     *
     * @param string $query Prefix to match against the label.
     *
     * @return Collection<int, Tag> Tags starting with the supplied text.
     */
    public function tagStartsWith(string $query): Collection;

    /**
     * Collect tagged transfer journals during the specified period.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     *
     * @return array Extracted transfer journal rows with amounts and currencies.
     */
    public function transferredInPeriod(Tag $tag, Carbon $start, Carbon $end): array;

    /**
     * Update a tag.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     * @param array $data Optional tag label, date or description, location update/removal flags and location coordinates.
     *
     * @return Tag Updated tag record.
     */
    public function update(Tag $tag, array $data): Tag;
}
