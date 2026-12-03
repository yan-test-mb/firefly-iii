<?php

/**
 * JournalAPIRepositoryInterface.php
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

namespace FireflyIII\Repositories\Journal;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\Transaction;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface JournalAPIRepositoryInterface
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface JournalAPIRepositoryInterface
{
    /**
     * Returns transaction by ID. Used to validate attachments.
     *
     * @param int $transactionId Primary key of the individual transaction leg, not the journal or group ID.
     *
     * @return Transaction|null Matching transaction leg, or null if absent or owned by another user.
     */
    public function findTransaction(int $transactionId): ?Transaction;

    /**
     * Return all attachments for journal.
     *
     * @param TransactionJournal $journal Transaction journal whose related records to retrieve.
     *
     * @return Collection<int, \FireflyIII\Models\Attachment> Journal attachments with file_exists and notes_text populated.
     */
    public function getAttachments(TransactionJournal $journal): Collection;

    /**
     * Return all journal links for journal.
     *
     * @param TransactionJournal $journal Transaction journal whose related records to retrieve.
     *
     * @return Collection<int, \FireflyIII\Models\TransactionJournalLink> Incoming and outgoing links for the journal.
     */
    public function getJournalLinks(TransactionJournal $journal): Collection;

    /**
     * Get all piggy bank events for a journal.
     *
     * @param TransactionJournal $journal Transaction journal whose related records to retrieve.
     *
     * @return Collection<int, \FireflyIII\Models\PiggyBankEvent> Journal events enriched with their piggy bank when it exists.
     */
    public function getPiggyBankEvents(TransactionJournal $journal): Collection;
}
