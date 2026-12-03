<?php

/**
 * LinkTypeRepositoryInterface.php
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

namespace FireflyIII\Repositories\LinkType;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\LinkType;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\TransactionJournalLink;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface LinkTypeRepositoryInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface LinkTypeRepositoryInterface
{
    /**
     * Count links that use the given link type.
     *
     * @param LinkType $linkType Link type to inspect or modify.
     *
     * @return int Number of link records, not the number of distinct journals.
     */
    public function countJournals(LinkType $linkType): int;

    /**
     * Delete the link type after optionally reassigning its existing links.
     *
     * @param LinkType $linkType Link type to inspect or modify.
     * @param LinkType|null $moveTo Replacement link type for existing links, or null to skip reassignment.
     *
     * @return bool True once deletion finishes; no false result is produced.
     */
    public function destroy(LinkType $linkType, ?LinkType $moveTo = null): bool;

    /**
     * Delete one link between two transaction journals.
     *
     * @param TransactionJournalLink $link Journal link record to remove.
     *
     * @return bool True after the link’s delete call returns.
     */
    public function destroyLink(TransactionJournalLink $link): bool;

    /**
     * Look up a journal link type by its ID.
     *
     * @param int $linkTypeId Primary key of the link type to retrieve.
     *
     * @return LinkType|null Matching link type, or null if the ID does not exist.
     */
    public function find(int $linkTypeId): ?LinkType;

    /**
     * Find link type by name.
     *
     * @param string|null $name Full link type name, or null to skip lookup.
     *
     * @return LinkType|null Matching link type, or null for an omitted or unrecognized name.
     */
    public function findByName(?string $name = null): ?LinkType;

    /**
     * Check if link exists between journals.
     *
     * @param TransactionJournal $one First transaction journal endpoint.
     * @param TransactionJournal $two Second transaction journal endpoint.
     *
     * @return bool True if a link exists in either direction; false if neither exists.
     */
    public function findLink(TransactionJournal $one, TransactionJournal $two): bool;

    /**
     * See if such a link already exists (and get it).
     *
     * @param LinkType $linkType Link type to inspect or modify.
     * @param TransactionJournal $inward Journal considered the inward endpoint.
     * @param TransactionJournal $outward Journal considered the outward endpoint.
     *
     * @return TransactionJournalLink|null The first link matching both endpoints and the type, or null if none matches.
     */
    public function findSpecificLink(LinkType $linkType, TransactionJournal $inward, TransactionJournal $outward): ?TransactionJournalLink;

    /**
     * List all defined journal link types in name order.
     *
     * @return Collection<int, LinkType> Defined link types sorted by name.
     */
    public function get(): Collection;

    /**
     * Return array of all journal ID's for this type of link.
     *
     * @param LinkType $linkType Link type to inspect or modify.
     *
     * @return array<int> Distinct journal IDs, whether on the source or destination side.
     */
    public function getJournalIds(LinkType $linkType): array;

    /**
     * List links whose two endpoints are non-deleted journals owned by the current user.
     *
     * @param LinkType|null $linkType Optional link type filter; null includes all types.
     *
     * @return Collection<int, TransactionJournalLink> Visible links, limited to the requested type when supplied.
     */
    public function getJournalLinks(?LinkType $linkType = null): Collection;

    /**
     * Return list of existing connections.
     *
     * @param TransactionJournal $journal Journal that must be one endpoint of every result.
     *
     * @return Collection<int, TransactionJournalLink> Journal links with both source and destination present.
     */
    public function getLinks(TransactionJournal $journal): Collection;

    /**
     * Create a link type with a name and labels for each direction.
     *
     * @param array $data Name plus inward and outward labels.
     *
     * @return LinkType Newly persisted link type.
     */
    public function store(array $data): LinkType;

    /**
     * Store link between two journals.
     *
     * @param array $information Link type ID or name, direction and note text for the link.
     * @param TransactionJournal $inward Journal considered the inward endpoint.
     * @param TransactionJournal $outward Journal considered the outward endpoint.
     *
     * @return TransactionJournalLink|null Existing or newly saved journal link, or null if its type cannot be resolved.
     */
    public function storeLink(array $information, TransactionJournal $inward, TransactionJournal $outward): ?TransactionJournalLink;

    /**
     * Swap the source and destination journal on the link.
     *
     * @param TransactionJournalLink $link Persisted journal link to reverse.
     *
     * @return bool True after saving the reversed endpoints.
     */
    public function switchLink(TransactionJournalLink $link): bool;

    /**
     * Reverse a journal link only if its source journal belongs to the current user.
     *
     * @param int $linkId Primary key of the journal link to reverse.
     *
     * @return bool True after the check, including when the link was missing or not owned by the user.
     */
    public function switchLinkById(int $linkId): bool;

    /**
     * Replace any supplied nonempty link type name or directional labels.
     *
     * @param LinkType $linkType Link type to inspect or modify.
     * @param array $data Optional name, inward and outward labels; empty values do not overwrite existing fields.
     *
     * @return LinkType Saved link type with the supplied fields applied.
     */
    public function update(LinkType $linkType, array $data): LinkType;

    /**
     * Update an existing transaction journal link.
     *
     * @param TransactionJournalLink $journalLink Existing journal link to modify.
     * @param array $data Optional inward_id, outward_id, link_type_id or link_type_name and notes.
     *
     * @return TransactionJournalLink Saved journal link; invalid endpoints cause a validation exception.
     */
    public function updateLink(TransactionJournalLink $journalLink, array $data): TransactionJournalLink;
}
