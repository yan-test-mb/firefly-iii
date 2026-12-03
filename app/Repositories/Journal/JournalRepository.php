<?php

/**
 * JournalRepository.php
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

use Carbon\Carbon;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\Account;
use FireflyIII\Models\Note;
use FireflyIII\Models\Transaction;
use FireflyIII\Models\TransactionGroup;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\TransactionJournalLink;
use FireflyIII\Models\TransactionJournalMeta;
use FireflyIII\Services\Internal\Destroy\JournalDestroyService;
use FireflyIII\Services\Internal\Destroy\TransactionGroupDestroyService;
use FireflyIII\Services\Internal\Update\JournalUpdateService;
use FireflyIII\Support\CacheProperties;
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use Illuminate\Support\Collection;
use Override;

use function Safe\json_encode;

/**
 * Class JournalRepository.
 */
final class JournalRepository implements JournalRepositoryInterface, UserGroupInterface
{
    use UserGroupTrait;

    /**
     * Count the user’s journals whose description equals the supplied text.
     *
     * @param string $value Full journal description to match.
     * @param bool $includeDeleted True to include soft-deleted records; false to consider only non-deleted records.
     *
     * @return int Number of journals with that description.
     */
    #[Override]
    public function countByDescription(string $value, bool $includeDeleted): int
    {
        $search = $this->user->transactionJournals()->where('description', $value);
        if ($includeDeleted) {
            $search->withTrashed();
        }

        return $search->count();
    }

    /**
     * Count matching metadata rows on the user’s journals.
     *
     * @param string $field Stored journal metadata key to match.
     * @param string $value Metadata string to encode and match.
     * @param bool $includeDeleted True to include soft-deleted records; false to consider only non-deleted records.
     *
     * @return int Number of journal metadata rows matching the key and JSON-encoded value.
     */
    #[Override]
    public function countByMeta(string $field, string $value, bool $includeDeleted): int
    {
        $search = TransactionJournalMeta::leftJoin('transaction_journals', 'transaction_journals.id', '=', 'journal_meta.transaction_journal_id')
            ->where('name', $field)
            ->where('data', json_encode($value))
            ->where('transaction_journals.user_id', $this->user->id)
        ;
        if ($includeDeleted) {
            $search->withTrashed();
        }

        return $search->count();
    }

    /**
     * Count notes on the user’s journals containing the supplied text.
     *
     * @param string $value Substring to match within journal notes.
     * @param bool $includeDeleted True to include soft-deleted records; false to consider only non-deleted records.
     *
     * @return int Number of matching journal notes.
     */
    #[Override]
    public function countByNotes(string $value, bool $includeDeleted): int
    {
        $search = Note::query()
            ->where('noteable_type', TransactionJournal::class)
            ->leftJoin('transaction_journals', 'transaction_journals.id', '=', 'notes.noteable_id')
            ->where('transaction_journals.user_id', $this->user->id)
            ->where('text', 'LIKE', sprintf('%%%s%%', $value))
        ;
        if ($includeDeleted) {
            $search->withTrashed();
        }

        return $search->count();
    }

    /**
     * Delete the transaction group through the group deletion service.
     *
     * @param TransactionGroup $transactionGroup Group whose journals and group record are to be removed.
     *
     * @return void No value; deletion is delegated to the group service.
     */
    #[Override]
    public function destroyGroup(TransactionGroup $transactionGroup): void
    {
        /** @var TransactionGroupDestroyService $service */
        $service = app(TransactionGroupDestroyService::class);
        $service->destroy($transactionGroup);
    }

    /**
     * Delete the journal through the journal deletion service.
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     *
     * @return void No value; deletion is delegated to the journal service.
     */
    #[Override]
    public function destroyJournal(TransactionJournal $journal): void
    {
        /** @var JournalDestroyService $service */
        $service = app(JournalDestroyService::class);
        $service->destroy($journal);
    }

    /**
     * Find a specific journal.
     *
     * @param int $journalId Primary key of the journal, not a transaction group or leg ID.
     *
     * @return TransactionJournal|null Matching journal, or null when not found.
     */
    #[Override]
    public function find(int $journalId): ?TransactionJournal
    {
        /** @var null|TransactionJournal */
        return $this->user->transactionJournals()->find($journalId);
    }

    /**
     * List the current user’s journals of the requested transaction types.
     *
     * @param array<string> $types Stored transaction type names such as Withdrawal, Deposit or Transfer.
     *
     * @return Collection<int, TransactionJournal> Journals matching the requested type names.
     */
    #[Override]
    public function findByType(array $types): Collection
    {
        return $this->user->transactionJournals()
            ->leftJoin('transaction_types', 'transaction_types.id', '=', 'transaction_journals.transaction_type_id')
            ->whereIn('transaction_types.type', $types)
            ->get(['transaction_journals.*'])
        ;
    }

    /**
     * Get users first transaction journal or NULL.
     *
     * @return TransactionJournal|null Earliest journal by date, or null when the user has no journals.
     */
    #[Override]
    public function firstNull(): ?TransactionJournal
    {
        /** @var null|TransactionJournal */
        return $this->user->transactionJournals()->orderBy('date', 'ASC')->first(['transaction_journals.*']);
    }

    /**
     * Find incomplete journals for the current administration, or across all administrations when unscoped.
     *
     * @return Collection<int, TransactionJournal> Journals whose completed flag is false.
     */
    #[Override]
    public function getAllUncompletedJournals(): Collection
    {
        if (null === $this->userGroup) {
            return TransactionJournal::query()->where('completed', false)->get(['transaction_journals.*']);
        }

        return $this->userGroup->transactionJournals()->where('completed', false)->get(['transaction_journals.*']);
    }

    /**
     * Resolve the account on the first positive transaction leg.
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     *
     * @return Account Destination account; missing legs or accounts cause an exception.
     */
    #[Override]
    public function getDestinationAccount(TransactionJournal $journal): Account
    {
        /** @var null|Transaction $transaction */
        $transaction = $journal->transactions()->with('account')->where('amount', '>', 0)->first();
        if (null === $transaction) {
            throw new FireflyException(sprintf('Your administration is broken. Transaction journal #%d has no destination transaction.', $journal->id));
        }

        /** @var null|Account $res */
        $res         = $transaction->account;
        if (null === $res) {
            throw new FireflyException('Account is unexpectedly NULL.');
        }

        return $res;
    }

    /**
     * Return total amount of journal. Is always positive.
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     *
     * @return string Total incoming amount as a decimal string.
     */
    #[Override]
    public function getJournalTotal(TransactionJournal $journal): string
    {
        $cache  = new CacheProperties();
        $cache->addProperty($journal->id);
        $cache->addProperty('amount-positive');
        if ($cache->has()) {
            return $cache->get();
        }

        // saves on queries:
        $amount = $journal->transactions()->where('amount', '>', 0)->get()->sum('amount');
        $amount = (string) $amount;
        $cache->store($amount);

        return $amount;
    }

    /**
     * Find the latest dated journal for the current user.
     *
     * @return TransactionJournal|null Latest journal by date, or null when the user has no journals.
     */
    #[Override]
    public function getLast(): ?TransactionJournal
    {
        /** @var null|TransactionJournal */
        return $this->user->transactionJournals()->orderBy('date', 'DESC')->first(['transaction_journals.*']);
    }

    /**
     * Read the note attached to a journal link.
     *
     * @param TransactionJournalLink $link Journal-to-journal link whose note is being read.
     *
     * @return string Stored note text or an empty string when the link has no note.
     */
    #[Override]
    public function getLinkNoteText(TransactionJournalLink $link): string
    {
        /** @var null|Note $note */
        $note = $link->notes()->first();

        return (string) $note?->text;
    }

    /**
     * Return Carbon value of a meta field (or NULL).
     *
     * @param int $journalId Primary key of the journal, not a transaction group or leg ID.
     * @param string $field Stored journal metadata key to match.
     *
     * @return Carbon|null Metadata date, or null when no matching journal metadata row exists.
     */
    #[Override]
    public function getMetaDateById(int $journalId, string $field): ?Carbon
    {
        $cache = new CacheProperties();
        $cache->addProperty('journal-meta-updated');
        $cache->addProperty($journalId);
        $cache->addProperty($field);

        if ($cache->has()) {
            return new Carbon($cache->get());
        }
        $entry = TransactionJournalMeta::query()->where('transaction_journal_id', $journalId)->where('name', $field)->first();
        if (null === $entry) {
            return null;
        }
        $value = new Carbon($entry->data);
        $cache->store($entry->data);

        return $value;
    }

    /**
     * Resolve the account on the first negative transaction leg.
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     *
     * @return Account Source account; missing legs or accounts cause an exception.
     */
    #[Override]
    public function getSourceAccount(TransactionJournal $journal): Account
    {
        /** @var null|Transaction $transaction */
        $transaction = $journal->transactions()->with('account')->where('amount', '<', 0)->first();
        if (null === $transaction) {
            throw new FireflyException(sprintf('Your administration is broken. Transaction journal #%d has no source transaction.', $journal->id));
        }

        /** @var null|Account $res */
        $res         = $transaction->account;
        if (null === $res) {
            throw new FireflyException('Account is unexpectedly NULL.');
        }

        return $res;
    }

    /**
     * Find journals still marked incomplete in the current administration.
     *
     * @return Collection<int, TransactionJournal> Administration’s journals whose completed flag is false.
     */
    #[Override]
    public function getUncompletedJournals(): Collection
    {
        return $this->userGroup->transactionJournals()->where('completed', false)->get(['transaction_journals.*']);
    }

    /**
     * Set the completed flag in bulk for the supplied journals.
     *
     * @param Collection $set Collection of journal records with the IDs to mark complete.
     *
     * @return void No value; selected journal records are updated.
     */
    #[Override]
    public function markAsCompleted(Collection $set): void
    {
        TransactionJournal::query()->whereIn('id', $set->pluck('id')->toArray())->update(['completed' => true]);
    }

    /**
     * Mark each transaction leg in a user-owned journal as reconciled.
     *
     * @param int $journalId Primary key of the journal, not a transaction group or leg ID.
     *
     * @return void No value; missing or inaccessible journals are left unchanged.
     */
    #[Override]
    public function reconcileById(int $journalId): void
    {
        /** @var null|TransactionJournal $journal */
        $journal = $this->user->transactionJournals()->find($journalId);
        $journal?->transactions()->update(['reconciled' => true]);
    }

    /**
     * Search in journal descriptions.
     *
     * @param string $search Description substring, or an empty string to leave descriptions unfiltered.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, TransactionJournal> Up to the requested number of matching journals, ordered by descending date and ID.
     */
    #[Override]
    public function searchJournalDescriptions(string $search, int $limit): Collection
    {
        $query = $this->user->transactionJournals()->orderBy('date', 'DESC')->orderBy('id', 'DESC')->orderBy('description', 'ASC');
        if ('' !== $search) {
            $query->whereLike('description', sprintf('%%%s%%', $search));
        }

        return $query->take($limit)->get();
    }

    /**
     * Clear the reconciliation flag on each transaction leg in a user-owned journal.
     *
     * @param int $journalId Primary key of the journal, not a transaction group or leg ID.
     *
     * @return void No value; missing or inaccessible journals are left unchanged.
     */
    #[Override]
    public function unreconcileById(int $journalId): void
    {
        /** @var null|TransactionJournal $journal */
        $journal = $this->user->transactionJournals()->find($journalId);
        $journal?->transactions()->update(['reconciled' => false]);
    }

    /**
     * Update budget for a journal.
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     * @param int $budgetId ID of the budget to assign.
     *
     * @return TransactionJournal Refreshed journal after the budget update.
     */
    #[Override]
    public function updateBudget(TransactionJournal $journal, int $budgetId): TransactionJournal
    {
        /** @var JournalUpdateService $service */
        $service = app(JournalUpdateService::class);

        $service->setTransactionJournal($journal);
        $service->setData(['budget_id' => $budgetId]);
        $service->update();
        $journal->refresh();

        return $journal;
    }

    /**
     * Update category for a journal.
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     * @param string $category Name of the category to assign.
     *
     * @return TransactionJournal Refreshed journal after the category update.
     */
    #[Override]
    public function updateCategory(TransactionJournal $journal, string $category): TransactionJournal
    {
        /** @var JournalUpdateService $service */
        $service = app(JournalUpdateService::class);
        $service->setTransactionJournal($journal);
        $service->setData(['category_name' => $category]);
        $service->update();
        $journal->refresh();

        return $journal;
    }

    /**
     * Update tag(s) for a journal.
     *
     * @param TransactionJournal $journal Transaction journal to inspect or modify.
     * @param array<string> $tags Names of the tags to assign.
     *
     * @return TransactionJournal Refreshed journal after the tag update.
     */
    #[Override]
    public function updateTags(TransactionJournal $journal, array $tags): TransactionJournal
    {
        /** @var JournalUpdateService $service */
        $service = app(JournalUpdateService::class);
        $service->setTransactionJournal($journal);
        $service->setData(['tags' => $tags]);
        $service->update();
        $journal->refresh();

        return $journal;
    }
}
