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
     * Count journals.
     *
     * @param LinkType $linkType Link type.
     *
     * @return int The resulting int.
     */
    public function countJournals(LinkType $linkType): int;

    /**
     * Destroy.
     *
     * @param LinkType $linkType Link type.
     * @param LinkType|null $moveTo Move to.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroy(LinkType $linkType, ?LinkType $moveTo = null): bool;

    /**
     * Destroy link.
     *
     * @param TransactionJournalLink $link Link.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroyLink(TransactionJournalLink $link): bool;

    /**
     * Find.
     *
     * @param int $linkTypeId Link type ID.
     *
     * @return LinkType|null The resulting LinkType, or null when there is none.
     */
    public function find(int $linkTypeId): ?LinkType;

    /**
     * Find link type by name.
     *
     * @param string|null $name Name.
     *
     * @return LinkType|null The LinkType by name, or null when there is none.
     */
    public function findByName(?string $name = null): ?LinkType;

    /**
     * Check if link exists between journals.
     *
     * @param TransactionJournal $one One.
     * @param TransactionJournal $two Two.
     *
     * @return bool True on success, false otherwise.
     */
    public function findLink(TransactionJournal $one, TransactionJournal $two): bool;

    /**
     * See if such a link already exists (and get it).
     *
     * @param LinkType $linkType Link type.
     * @param TransactionJournal $inward Inward.
     * @param TransactionJournal $outward Outward.
     *
     * @return TransactionJournalLink|null The specific link, or null when there is none.
     */
    public function findSpecificLink(LinkType $linkType, TransactionJournal $inward, TransactionJournal $outward): ?TransactionJournalLink;

    /**
     * Get.
     *
     * @return Collection The resulting Collection.
     */
    public function get(): Collection;

    /**
     * Return array of all journal ID's for this type of link.
     *
     * @param LinkType $linkType Link type.
     *
     * @return array The journal ids.
     */
    public function getJournalIds(LinkType $linkType): array;

    /**
     * Get journal links.
     *
     * @param LinkType|null $linkType Link type.
     *
     * @return Collection The journal links.
     */
    public function getJournalLinks(?LinkType $linkType = null): Collection;

    /**
     * Return list of existing connections.
     *
     * @param TransactionJournal $journal Journal.
     *
     * @return Collection The links.
     */
    public function getLinks(TransactionJournal $journal): Collection;

    /**
     * Store.
     *
     * @param array $data Data.
     *
     * @return LinkType The resulting LinkType.
     */
    public function store(array $data): LinkType;

    /**
     * Store link between two journals.
     *
     * @param array $information Information.
     * @param TransactionJournal $inward Inward.
     * @param TransactionJournal $outward Outward.
     *
     * @return TransactionJournalLink|null The resulting TransactionJournalLink, or null when there is none.
     */
    public function storeLink(array $information, TransactionJournal $inward, TransactionJournal $outward): ?TransactionJournalLink;

    /**
     * Switch link.
     *
     * @param TransactionJournalLink $link Link.
     *
     * @return bool True on success, false otherwise.
     */
    public function switchLink(TransactionJournalLink $link): bool;

    /**
     * Switch link by ID.
     *
     * @param int $linkId Link ID.
     *
     * @return bool True on success, false otherwise.
     */
    public function switchLinkById(int $linkId): bool;

    /**
     * Update.
     *
     * @param LinkType $linkType Link type.
     * @param array $data Data.
     *
     * @return LinkType The resulting LinkType.
     */
    public function update(LinkType $linkType, array $data): LinkType;

    /**
     * Update an existing transaction journal link.
     *
     * @param TransactionJournalLink $journalLink Journal link.
     * @param array $data Data.
     *
     * @return TransactionJournalLink The resulting TransactionJournalLink.
     */
    public function updateLink(TransactionJournalLink $journalLink, array $data): TransactionJournalLink;
}
