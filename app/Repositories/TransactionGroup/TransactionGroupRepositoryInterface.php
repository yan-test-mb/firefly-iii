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
     * Count attachments on the specified user-owned journal.
     *
     * @param int $journalId Primary key of an individual transaction journal.
     *
     * @return int Number of attachment records on the journal.
     */
    public function countAttachments(int $journalId): int;

    /**
     * Delete a transaction group through the transaction group deletion service.
     *
     * @param TransactionGroup $group Transaction group whose journals or related records are being accessed.
     *
     * @return void No value; the group and its transactions are removed.
     */
    public function destroy(TransactionGroup $group): void;

    /**
     * Return a group and expand all meta data etc.
     *
     * @param TransactionGroup $group Transaction group whose journals or related records are being accessed.
     *
     * @return array Group fields with a transaction_journals array of expanded journal data.
     */
    public function expandGroup(TransactionGroup $group): array;

    /**
     * Find a transaction group by its ID.
     *
     * @param int $groupId Primary key of the group, not a journal or transaction leg ID.
     *
     * @return TransactionGroup|null Matching transaction group, or null if the ID is not found.
     */
    public function find(int $groupId): ?TransactionGroup;

    /**
     * Return all attachments for all journals in the group.
     *
     * @param TransactionGroup $group Transaction group whose journals or related records are being accessed.
     *
     * @return array Map from journal ID to attachment rows containing file status, notes and journal title.
     */
    public function getAttachments(TransactionGroup $group): array;

    /**
     * Small method that returns a hash that can be used to compare two transaction groups.
     *
     * @param TransactionGroup $group Transaction group whose journals or related records are being accessed.
     *
     * @return string Hexadecimal SHA-256 digest of the assembled comparison data.
     */
    public function getCompareHash(TransactionGroup $group): string;

    /**
     * Return all journal links for all journals in the group.
     *
     * @param TransactionGroup $group Transaction group whose journals or related records are being accessed.
     *
     * @return array Map from journal ID to link rows with counterpart group, description, formatted amounts and notes.
     */
    public function getLinks(TransactionGroup $group): array;

    /**
     * Get the location of a journal or NULL.
     *
     * @param int $journalId Primary key of an individual transaction journal.
     *
     * @return Location|null Journal location, or null when the journal has no location.
     */
    public function getLocation(int $journalId): ?Location;

    /**
     * Return object with all found meta field things as Carbon objects.
     *
     * @param int $journalId Primary key of an individual transaction journal.
     * @param array<string> $fields Metadata keys whose stored values should be parsed as dates.
     *
     * @return NullArrayObject Map from metadata field name to Carbon date; missing keys read as null.
     */
    public function getMetaDateFields(int $journalId, array $fields): NullArrayObject;

    /**
     * Return object with all found meta field things.
     *
     * @param int $journalId Primary key of an individual transaction journal.
     * @param array<string> $fields Metadata keys to look up.
     *
     * @return NullArrayObject Map from metadata keys to decoded values; missing keys read as null.
     */
    public function getMetaFields(int $journalId, array $fields): NullArrayObject;

    /**
     * Get the note text for a journal (by ID).
     *
     * @param int $journalId Primary key of an individual transaction journal.
     *
     * @return string|null Note text, or null when no journal note was found.
     */
    public function getNoteText(int $journalId): ?string;

    /**
     * Return all piggy bank events for all journals in the group.
     *
     * @param TransactionGroup $group Transaction group whose journals or related records are being accessed.
     *
     * @return array Map from journal ID to entries with piggy bank name, ID and formatted amount; missing piggy banks are skipped.
     */
    public function getPiggyEvents(TransactionGroup $group): array;

    /**
     * Get the tags for a journal (by ID) as Tag objects.
     *
     * @param int $journalId Primary key of an individual transaction journal.
     *
     * @return Collection<int, \FireflyIII\Models\Tag> Journal tags, or an empty collection if the journal is not found.
     */
    public function getTagObjects(int $journalId): Collection;

    /**
     * Get the tags for a journal (by ID).
     *
     * @param int $journalId Primary key of an individual transaction journal.
     *
     * @return array<string> Names assigned to the journal through the tag pivot table.
     */
    public function getTags(int $journalId): array;

    /**
     * Create a new transaction group.
     *
     * @throws DuplicateTransactionException
     * @throws FireflyException
     *
     * @param array $data Owning user and administration, transaction group and journal fields, and optional apply_rules, fire_webhooks and batch_submission flags.
     *
     * @return TransactionGroup New persisted group with its transaction journals.
     */
    public function store(array $data): TransactionGroup;

    /**
     * Update an existing transaction group.
     *
     * @param TransactionGroup $transactionGroup Existing group to modify.
     * @param array $data Group and transaction journal fields to update.
     *
     * @return TransactionGroup Updated transaction group.
     */
    public function update(TransactionGroup $transactionGroup, array $data): TransactionGroup;
}
