<?php

/**
 * LinkTypeRepository.php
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

use Exception;
use FireflyIII\Exceptions\ValidationException;
use FireflyIII\Models\LinkType;
use FireflyIII\Models\Note;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\TransactionJournalLink;
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Override;

/**
 * Class LinkTypeRepository.
 */
final class LinkTypeRepository implements LinkTypeRepositoryInterface, UserGroupInterface
{
    use UserGroupTrait;

    /**
     * Count links that use the given link type.
     *
     * @param LinkType $linkType Link type to inspect or modify.
     *
     * @return int Number of link records, not the number of distinct journals.
     */
    #[Override]
    public function countJournals(LinkType $linkType): int
    {
        return $linkType->transactionJournalLinks()->count();
    }

    /**
     * Delete the link type after optionally reassigning its existing links.
     *
     * @param LinkType $linkType Link type to inspect or modify.
     * @param LinkType|null $moveTo Replacement link type for existing links, or null to skip reassignment.
     *
     * @return bool True once deletion finishes; no false result is produced.
     */
    #[Override]
    public function destroy(LinkType $linkType, ?LinkType $moveTo = null): bool
    {
        if ($moveTo instanceof LinkType) {
            TransactionJournalLink::query()->where('link_type_id', $linkType->id)->update(['link_type_id' => $moveTo->id]);
        }
        $linkType->delete();

        return true;
    }

    /**
     * Delete one link between two transaction journals.
     *
     * @throws Exception
     *
     * @param TransactionJournalLink $link Journal link record to remove.
     *
     * @return bool True after the link’s delete call returns.
     */
    #[Override]
    public function destroyLink(TransactionJournalLink $link): bool
    {
        $link->delete();

        return true;
    }

    /**
     * Look up a journal link type by its ID.
     *
     * @param int $linkTypeId Primary key of the link type to retrieve.
     *
     * @return LinkType|null Matching link type, or null if the ID does not exist.
     */
    #[Override]
    public function find(int $linkTypeId): ?LinkType
    {
        return LinkType::find($linkTypeId);
    }

    /**
     * Look up a journal link type by its exact name.
     *
     * @param string|null $name Full link type name, or null to skip lookup.
     *
     * @return LinkType|null Matching link type, or null for an omitted or unrecognized name.
     */
    #[Override]
    public function findByName(?string $name = null): ?LinkType
    {
        if (null === $name) {
            return null;
        }

        return LinkType::query()->where('name', $name)->first();
    }

    /**
     * Check if link exists between journals.
     *
     * @param TransactionJournal $one First transaction journal endpoint.
     * @param TransactionJournal $two Second transaction journal endpoint.
     *
     * @return bool True if a link exists in either direction; false if neither exists.
     */
    #[Override]
    public function findLink(TransactionJournal $one, TransactionJournal $two): bool
    {
        Log::debug(sprintf('Now in findLink(%d, %d)', $one->id, $two->id));
        $count         = TransactionJournalLink::whereDestinationId($one->id)->whereSourceId($two->id)->count();
        $opposingCount = TransactionJournalLink::whereDestinationId($two->id)->whereSourceId($one->id)->count();

        return ($count + $opposingCount) > 0;
    }

    /**
     * See if such a link already exists (and get it).
     *
     * @param LinkType $linkType Link type to inspect or modify.
     * @param TransactionJournal $inward Journal considered the inward endpoint.
     * @param TransactionJournal $outward Journal considered the outward endpoint.
     *
     * @return TransactionJournalLink|null The first link matching both endpoints and the type, or null if none matches.
     */
    #[Override]
    public function findSpecificLink(LinkType $linkType, TransactionJournal $inward, TransactionJournal $outward): ?TransactionJournalLink
    {
        return TransactionJournalLink::query()
            ->where('link_type_id', $linkType->id)
            ->where('source_id', $inward->id)
            ->where('destination_id', $outward->id)
            ->first()
        ;
    }

    /**
     * List all defined journal link types in name order.
     *
     * @return Collection<int, LinkType> Defined link types sorted by name.
     */
    #[Override]
    public function get(): Collection
    {
        return LinkType::query()->orderBy('name', 'ASC')->get();
    }

    /**
     * Return array of all journal ID's for this type of link.
     *
     * @param LinkType $linkType Link type to inspect or modify.
     *
     * @return array<int> Distinct journal IDs, whether on the source or destination side.
     */
    #[Override]
    public function getJournalIds(LinkType $linkType): array
    {
        $links        = $linkType->transactionJournalLinks()->get(['source_id', 'destination_id']);
        $sources      = $links->pluck('source_id')->toArray();
        $destinations = $links->pluck('destination_id')->toArray();
        $joined       = array_unique(array_merge($sources, $destinations));

        return $this->user->transactionJournals()
            ->whereIn('id', $joined)
            ->get(['transaction_journals.id'])
            ->pluck('id')
            ->toArray()
        ;
    }

    /**
     * Returns all the journal links (of a specific type).
     *
     * @param LinkType|null $linkType Optional link type filter; null includes all types.
     *
     * @return Collection<int, TransactionJournalLink> Visible links, limited to the requested type when supplied.
     */
    #[Override]
    public function getJournalLinks(?LinkType $linkType = null): Collection
    {
        $query = TransactionJournalLink::query()
            ->with(['source', 'destination'])
            ->leftJoin('transaction_journals as source_journals', 'journal_links.source_id', '=', 'source_journals.id')
            ->leftJoin('transaction_journals as dest_journals', 'journal_links.destination_id', '=', 'dest_journals.id')
            ->where('source_journals.user_id', $this->user->id)
            ->where('dest_journals.user_id', $this->user->id)
            ->whereNull('source_journals.deleted_at')
            ->whereNull('dest_journals.deleted_at')
        ;

        if ($linkType instanceof LinkType) {
            $query->where('journal_links.link_type_id', $linkType->id);
        }

        return $query->get(['journal_links.*']);
    }

    /**
     * Find the first link between two journals, trying the second-to-first direction first.
     *
     * @param TransactionJournal $one First transaction journal endpoint.
     * @param TransactionJournal $two Second transaction journal endpoint.
     *
     * @return TransactionJournalLink|null Matching journal link, or null if the journals are not linked.
     */
    public function getLink(TransactionJournal $one, TransactionJournal $two): ?TransactionJournalLink
    {
        $left = TransactionJournalLink::whereDestinationId($one->id)->whereSourceId($two->id)->first();
        if (null !== $left) {
            return $left;
        }

        return TransactionJournalLink::whereDestinationId($two->id)->whereSourceId($one->id)->first();
    }

    /**
     * Return list of existing connections.
     *
     * @param TransactionJournal $journal Journal that must be one endpoint of every result.
     *
     * @return Collection<int, TransactionJournalLink> Journal links with both source and destination present.
     */
    #[Override]
    public function getLinks(TransactionJournal $journal): Collection
    {
        $outward = TransactionJournalLink::whereSourceId($journal->id)->get();
        $inward  = TransactionJournalLink::whereDestinationId($journal->id)->get();
        $merged  = $outward->merge($inward);

        return $merged->filter(static fn (TransactionJournalLink $link): bool => null !== $link->source && null !== $link->destination);
    }

    /**
     * Create a link type with a name and labels for each direction.
     *
     * @param array $data Name plus inward and outward labels.
     *
     * @return LinkType Newly persisted link type.
     */
    #[Override]
    public function store(array $data): LinkType
    {
        $linkType           = new LinkType();
        $linkType->name     = $data['name'];
        $linkType->inward   = $data['inward'];
        $linkType->outward  = $data['outward'];
        $linkType->editable = true;
        $linkType->save();

        return $linkType;
    }

    /**
     * Store link between two journals.
     *
     * @throws Exception
     *
     * @param array $information Link type ID or name, direction and note text for the link.
     * @param TransactionJournal $inward Journal considered the inward endpoint.
     * @param TransactionJournal $outward Journal considered the outward endpoint.
     *
     * @return TransactionJournalLink|null Existing or newly saved journal link, or null if its type cannot be resolved.
     */
    #[Override]
    public function storeLink(array $information, TransactionJournal $inward, TransactionJournal $outward): ?TransactionJournalLink
    {
        $linkType = $this->find((int) ($information['link_type_id'] ?? 0));

        if (!$linkType instanceof LinkType) {
            $linkType = $this->findByName($information['link_type_name']);
        }

        if (!$linkType instanceof LinkType) {
            return null;
        }

        // might exist already:
        $existing = $this->findSpecificLink($linkType, $inward, $outward);
        if ($existing instanceof TransactionJournalLink) {
            return $existing;
        }

        $link     = new TransactionJournalLink();
        $link->linkType()->associate($linkType);
        if ('inward' === $information['direction']) {
            Log::debug(sprintf('Link type is inwards ("%s"), so %d is source and %d is destination.', $linkType->inward, $inward->id, $outward->id));
            $link->source()->associate($inward);
            $link->destination()->associate($outward);
        }

        if ('outward' === $information['direction']) {
            Log::debug(sprintf('Link type is inwards ("%s"), so %d is source and %d is destination.', $linkType->outward, $outward->id, $inward->id));
            $link->source()->associate($outward);
            $link->destination()->associate($inward);
        }
        $link->save();

        // make note in noteable:
        $this->setNoteText($link, (string) $information['notes']);

        return $link;
    }

    /**
     * Swap the source and destination journal on the link.
     *
     * @param TransactionJournalLink $link Persisted journal link to reverse.
     *
     * @return bool True after saving the reversed endpoints.
     */
    #[Override]
    public function switchLink(TransactionJournalLink $link): bool
    {
        $source               = $link->source_id;
        $link->source_id      = $link->destination_id;
        $link->destination_id = $source;
        $link->save();

        return true;
    }

    /**
     * Reverse a journal link only if its source journal belongs to the current user.
     *
     * @param int $linkId Primary key of the journal link to reverse.
     *
     * @return bool True after the check, including when the link was missing or not owned by the user.
     */
    #[Override]
    public function switchLinkById(int $linkId): bool
    {
        /** @var null|TransactionJournalLink $link */
        $link = TransactionJournalLink::find($linkId);
        if (null !== $link && $link->source->user->id === $this->user->id) {
            $this->switchLink($link);
        }

        return true;
    }

    /**
     * Replace any supplied nonempty link type name or directional labels.
     *
     * @param LinkType $linkType Link type to inspect or modify.
     * @param array $data Optional name, inward and outward labels; empty values do not overwrite existing fields.
     *
     * @return LinkType Saved link type with the supplied fields applied.
     */
    #[Override]
    public function update(LinkType $linkType, array $data): LinkType
    {
        if (array_key_exists('name', $data) && '' !== (string) $data['name']) {
            $linkType->name = $data['name'];
        }
        if (array_key_exists('inward', $data) && '' !== (string) $data['inward']) {
            $linkType->inward = $data['inward'];
        }
        if (array_key_exists('outward', $data) && '' !== (string) $data['outward']) {
            $linkType->outward = $data['outward'];
        }
        $linkType->save();

        return $linkType;
    }

    /**
     * Update an existing transaction journal link.
     *
     * @throws Exception
     *
     * @param TransactionJournalLink $journalLink Existing journal link to modify.
     * @param array $data Optional inward_id, outward_id, link_type_id or link_type_name and notes.
     *
     * @return TransactionJournalLink Saved journal link; invalid endpoints cause a validation exception.
     */
    #[Override]
    public function updateLink(TransactionJournalLink $journalLink, array $data): TransactionJournalLink
    {
        $journalLink->source_id      = $data['inward_id'] ?? $journalLink->source_id;
        $journalLink->destination_id = $data['outward_id'] ?? $journalLink->destination_id;

        try {
            $journalLink->save();
        } catch (QueryException $e) {
            Log::error($e->getMessage());

            throw new ValidationException('Invalid link.');
        }
        if (array_key_exists('link_type_name', $data)) {
            $linkType = LinkType::whereName($data['link_type_name'])->first();
            if (null !== $linkType) {
                $journalLink->link_type_id = $linkType->id;
                $journalLink->save();
            }
            $journalLink->refresh();
        }

        $journalLink->link_type_id   = $data['link_type_id'] ?? $journalLink->link_type_id;
        $journalLink->save();
        if (array_key_exists('notes', $data) && null !== $data['notes']) {
            $this->setNoteText($journalLink, $data['notes']);
        }

        return $journalLink;
    }

    /**
     * @throws Exception
     */
    private function setNoteText(TransactionJournalLink $link, string $text): void
    {
        $dbNote = $link->notes()->first();
        if ('' !== $text) {
            if (null === $dbNote) {
                $dbNote = new Note();
                $dbNote->noteable()->associate($link);
            }
            $dbNote->text = trim($text);
            $dbNote->save();

            return;
        }
        $dbNote?->delete();
    }
}
