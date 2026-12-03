<?php

/**
 * TransactionGroupRepositoryInterface.php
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

namespace FireflyIII\Repositories\TransactionGroup;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Exceptions\DuplicateTransactionException;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\Location;
use FireflyIII\Models\TransactionGroup;
use FireflyIII\Models\UserGroup;
use FireflyIII\Support\NullArrayObject;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface TransactionGroupRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface TransactionGroupRepositoryInterface
{
    /**
     * Count attachments.
     *
     * @param int $journalId Journal ID.
     *
     * @return int The resulting int.
     */
    public function countAttachments(int $journalId): int;

    /**
     * Destroy.
     *
     * @param TransactionGroup $group Group.
     *
     * @return void Nothing is returned.
     */
    public function destroy(TransactionGroup $group): void;

    /**
     * Return a group and expand all meta data etc.
     *
     * @param TransactionGroup $group Group.
     *
     * @return array The resulting array.
     */
    public function expandGroup(TransactionGroup $group): array;

    /**
     * Find a transaction group by its ID.
     *
     * @param int $groupId Group ID.
     *
     * @return TransactionGroup|null The resulting TransactionGroup, or null when there is none.
     */
    public function find(int $groupId): ?TransactionGroup;

    /**
     * Return all attachments for all journals in the group.
     *
     * @param TransactionGroup $group Group.
     *
     * @return array The attachments.
     */
    public function getAttachments(TransactionGroup $group): array;

    /**
     * Small method that returns a hash that can be used to compare two transaction groups.
     *
     * @param TransactionGroup $group Group.
     *
     * @return string The compare hash.
     */
    public function getCompareHash(TransactionGroup $group): string;

    /**
     * Return all journal links for all journals in the group.
     *
     * @param TransactionGroup $group Group.
     *
     * @return array The links.
     */
    public function getLinks(TransactionGroup $group): array;

    /**
     * Get the location of a journal or NULL.
     *
     * @param int $journalId Journal ID.
     *
     * @return Location|null The location, or null when there is none.
     */
    public function getLocation(int $journalId): ?Location;

    /**
     * Return object with all found meta field things as Carbon objects.
     *
     * @param int $journalId Journal ID.
     * @param array $fields Fields.
     *
     * @return NullArrayObject The meta date fields.
     */
    public function getMetaDateFields(int $journalId, array $fields): NullArrayObject;

    /**
     * Return object with all found meta field things.
     *
     * @param int $journalId Journal ID.
     * @param array $fields Fields.
     *
     * @return NullArrayObject The meta fields.
     */
    public function getMetaFields(int $journalId, array $fields): NullArrayObject;

    /**
     * Get the note text for a journal (by ID).
     *
     * @param int $journalId Journal ID.
     *
     * @return string|null The note text, or null when there is none.
     */
    public function getNoteText(int $journalId): ?string;

    /**
     * Return all piggy bank events for all journals in the group.
     *
     * @param TransactionGroup $group Group.
     *
     * @return array The piggy events.
     */
    public function getPiggyEvents(TransactionGroup $group): array;

    /**
     * Get the tags for a journal (by ID) as Tag objects.
     *
     * @param int $journalId Journal ID.
     *
     * @return Collection The tag objects.
     */
    public function getTagObjects(int $journalId): Collection;

    /**
     * Get the tags for a journal (by ID).
     *
     * @param int $journalId Journal ID.
     *
     * @return array The tags.
     */
    public function getTags(int $journalId): array;

    /**
     * Create a new transaction group.
     *
     * @throws DuplicateTransactionException
     * @throws FireflyException
     *
     * @param array $data Data.
     *
     * @return TransactionGroup The resulting TransactionGroup.
     */
    public function store(array $data): TransactionGroup;

    /**
     * Update an existing transaction group.
     *
     * @param TransactionGroup $transactionGroup Transaction group.
     * @param array $data Data.
     *
     * @return TransactionGroup The resulting TransactionGroup.
     */
    public function update(TransactionGroup $transactionGroup, array $data): TransactionGroup;
}
