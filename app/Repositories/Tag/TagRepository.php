<?php

/**
 * TagRepository.php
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
use Exception;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Factory\TagFactory;
use FireflyIII\Helpers\Collector\GroupCollectorInterface;
use FireflyIII\Models\Attachment;
use FireflyIII\Models\Location;
use FireflyIII\Models\Note;
use FireflyIII\Models\Tag;
use FireflyIII\Support\Facades\Steam;
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Override;

/**
 * Class TagRepository.
 */
final class TagRepository implements TagRepositoryInterface, UserGroupInterface
{
    use UserGroupTrait;

    /**
     * Count the current user’s tags.
     *
     * @return int Number of user-owned tags.
     */
    #[Override]
    public function count(): int
    {
        return $this->user->tags()->count();
    }

    /**
     * Remove the tag and detach its transaction journals.
     *
     * @throws Exception
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     *
     * @return bool True after the tag and its journal links are deleted.
     */
    #[Override]
    public function destroy(Tag $tag): bool
    {
        DB::table('tag_transaction_journal')->where('tag_id', $tag->id)->delete();
        $tag->transactionJournals()->sync([]);
        $tag->delete();

        return true;
    }

    /**
     * Destroy all tags.
     *
     * @return void No value; tag and link records are removed.
     */
    #[Override]
    public function destroyAll(): void
    {
        Log::channel('audit')->info('Delete all tags through destroyAll');
        $tags = $this->get();

        /** @var Tag $tag */
        foreach ($tags as $tag) {
            DB::table('tag_transaction_journal')->where('tag_id', $tag->id)->delete();
            $tag->delete();
        }
    }

    /**
     * Collect tagged withdrawal journals during the specified period.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     *
     * @return array Extracted withdrawal journal rows with amounts and currencies.
     */
    #[Override]
    public function expenseInPeriod(Tag $tag, Carbon $start, Carbon $end): array
    {
        /** @var GroupCollectorInterface $collector */
        $collector = app(GroupCollectorInterface::class);

        $collector->setUser($this->user);
        $collector->setRange($start, $end)->setTypes([TransactionTypeEnum::WITHDRAWAL->value])->setTag($tag);

        return $collector->getExtractedJournals();
    }

    /**
     * Look up one of the current user’s tags by ID.
     *
     * @param int $tagId Primary key of the tag to retrieve.
     *
     * @return Tag|null Matching tag, or null if the ID is not found in the user’s tags.
     */
    #[Override]
    public function find(int $tagId): ?Tag
    {
        /** @var null|Tag */
        return $this->user->tags()->find($tagId);
    }

    /**
     * Find the current user’s tag with the given exact text.
     *
     * @param string $tag Full tag label to match.
     *
     * @return Tag|null First matching tag, or null if none exists.
     */
    #[Override]
    public function findByTag(string $tag): ?Tag
    {
        /** @var null|Tag */
        return $this->user->tags()->where('tag', $tag)->first();
    }

    /**
     * Read the date of the earliest journal with the tag.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     *
     * @return Carbon|null Earliest linked journal date, or null if the tag has not been used.
     */
    #[Override]
    public function firstUseDate(Tag $tag): ?Carbon
    {
        return $tag->transactionJournals()->orderBy('date', 'ASC')->first()?->date;
    }

    /**
     * List the current user’s tags by label.
     *
     * @return Collection<int, Tag> User-owned tags in label order.
     */
    #[Override]
    public function get(): Collection
    {
        return $this->user->tags()->orderBy('tag', 'ASC')->get(['tags.*']);
    }

    /**
     * Load tag attachments and add file status and notes.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     *
     * @return Collection<int, Attachment> Tag attachments enriched with file availability and note text.
     */
    #[Override]
    public function getAttachments(Tag $tag): Collection
    {
        $set  = $tag->attachments()->get();
        $disk = Storage::disk('upload');

        return $set->each(static function (Attachment $attachment) use ($disk): void {
            /** @var null|Note $note */
            $note                    = $attachment->notes()->first();
            // only used in v1 view of tags
            $attachment->file_exists = $disk->exists($attachment->fileName());
            $attachment->notes_text  = null === $note ? '' : $note->text;
        });
    }

    /**
     * Find journals carrying the tag.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     *
     * @return array<int> Primary keys of transaction journals assigned the tag.
     */
    #[Override]
    public function getJournalIds(Tag $tag): array
    {
        return $tag->transactionJournals->pluck('id')->toArray();
    }

    /**
     * Read the first location linked to the tag.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     *
     * @return Location|null Tag location, or null when none is stored.
     */
    #[Override]
    public function getLocation(Tag $tag): ?Location
    {
        /** @var null|Location */
        return $tag->locations()->first();
    }

    /**
     * Build tag cloud entries for a calendar year or for undated tags.
     *
     * @param int|null $year Tag date year clamped to 1970 through 2038, or null to select undated tags.
     *
     * @return array Map keyed by tag ID containing label, ID, creation timestamp, first location and attachments.
     */
    #[Override]
    public function getTagsInYear(?int $year): array
    {
        // get all tags in the year (if present):
        $tagQuery   = $this->user->tags()->with(['locations', 'attachments'])->orderBy('tags.tag');

        // add date range (or not):
        if (null === $year) {
            Log::debug('Get tags without a date.');
            $tagQuery->whereNull('tags.date');
        }

        if (null !== $year) {
            $year = min(2038, max(1970, $year));
            Log::debug(sprintf('Get tags with year %s.', $year));
            $tagQuery->where('tags.date', '>=', sprintf('%d-01-01 00:00:00', $year))->where('tags.date', '<=', sprintf('%d-12-31 23:59:59', $year));
        }
        $collection = $tagQuery->get();
        $return     = [];

        /** @var Tag $tag */
        foreach ($collection as $tag) {
            // return value for tag cloud:
            $return[$tag->id] = [
                'tag'         => $tag->tag,
                'id'          => $tag->id,
                'created_at'  => $tag->created_at,
                'location'    => $tag->locations->first(),
                'attachments' => $tag->attachments,
            ];
        }

        return $return;
    }

    /**
     * Collect tagged deposit journals during the specified period.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     *
     * @return array Extracted deposit journal rows with amounts and currencies.
     */
    #[Override]
    public function incomeInPeriod(Tag $tag, Carbon $start, Carbon $end): array
    {
        /** @var GroupCollectorInterface $collector */
        $collector = app(GroupCollectorInterface::class);

        $collector->setUser($this->user);
        $collector->setRange($start, $end)->setTypes([TransactionTypeEnum::DEPOSIT->value])->setTag($tag);

        return $collector->getExtractedJournals();
    }

    /**
     * Read the date of the latest journal with the tag.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     *
     * @return Carbon|null Latest linked journal date, or null if the tag has not been used.
     */
    #[Override]
    public function lastUseDate(Tag $tag): ?Carbon
    {
        return $tag->transactionJournals()->orderBy('date', 'DESC')->first()?->date;
    }

    /**
     * Will return the newest tag (if known) or NULL.
     *
     * @return Tag|null Tag with the latest non-null date, or null if none of the user’s tags is dated.
     */
    #[Override]
    public function newestTag(): ?Tag
    {
        /** @var null|Tag */
        return $this->user->tags()->whereNotNull('date')->orderBy('date', 'DESC')->first();
    }

    /**
     * Find the user’s earliest dated tag.
     *
     * @return Tag|null Tag with the earliest non-null date, or null if none of the user’s tags is dated.
     */
    #[Override]
    public function oldestTag(): ?Tag
    {
        /** @var null|Tag */
        return $this->user->tags()->whereNotNull('date')->orderBy('date', 'ASC')->first();
    }

    /**
     * Read positive transaction legs from tagged journals in the inclusive date range.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     *
     * @return array Rows with transaction dates, types, amounts and currency details.
     */
    #[Override]
    public function periodCollection(Tag $tag, Carbon $start, Carbon $end): array
    {
        Log::debug(sprintf('periodCollection(#%d, %s, %s)', $tag->id, $start->format('Y-m-d'), $end->format('Y-m-d')));

        return $tag
            ->transactionJournals()
            ->leftJoin('transactions', 'transactions.transaction_journal_id', '=', 'transaction_journals.id')
            ->leftJoin('transaction_types', 'transaction_types.id', '=', 'transaction_journals.transaction_type_id')
            ->leftJoin('transaction_currencies', 'transaction_currencies.id', '=', 'transactions.transaction_currency_id')
            ->leftJoin('transaction_currencies as foreign_currencies', 'foreign_currencies.id', '=', 'transactions.foreign_currency_id')
            ->where('transaction_journals.date', '>=', $start)
            ->where('transaction_journals.date', '<=', $end)
            ->where('transactions.amount', '>', 0)
            ->get([
                // currencies
                'transaction_currencies.id as currency_id',
                'transaction_currencies.code as currency_code',
                'transaction_currencies.name as currency_name',
                'transaction_currencies.symbol as currency_symbol',
                'transaction_currencies.decimal_places as currency_decimal_places',

                // foreign
                'foreign_currencies.id as foreign_currency_id',
                'foreign_currencies.code as foreign_currency_code',
                'foreign_currencies.name as foreign_currency_name',
                'foreign_currencies.symbol as foreign_currency_symbol',
                'foreign_currencies.decimal_places as foreign_currency_decimal_places',

                // fields
                'transaction_journals.date',
                'transaction_types.type',
                'transaction_journals.transaction_currency_id',
                'transactions.amount',
                'transactions.native_amount as pc_amount',
                'transactions.foreign_amount',
            ])
            ->toArray()
        ;
    }

    /**
     * Find one or more tags based on the query.
     *
     * @param string $query Substring to look for within the tag label.
     *
     * @return Collection<int, Tag> All tags matching the substring.
     */
    #[Override]
    public function searchTag(string $query): Collection
    {
        $search = sprintf('%%%s%%', $query);

        return $this->user->tags()->whereLike('tag', $search)->get(['tags.*']);
    }

    /**
     * Search the users tags.
     *
     * @param string $query Label substring to match, or an empty string to skip filtering.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, Tag> Limited set of tags that match the query.
     */
    #[Override]
    public function searchTags(string $query, int $limit): Collection
    {
        $tags = $this->user->tags()->orderBy('tag', 'ASC');
        if ('' !== $query) {
            $search = sprintf('%%%s%%', $query);
            $tags->whereLike('tag', $search);
        }

        return $tags->take($limit)->get(['tags.*']);
    }

    /**
     * Persist a tag for the current user using the tag factory.
     *
     * @param array $data Tag label and optional date, description and location fields.
     *
     * @return Tag Created tag; inability to save one causes an exception.
     */
    #[Override]
    public function store(array $data): Tag
    {
        /** @var TagFactory $factory */
        $factory = app(TagFactory::class);
        $factory->setUser($this->user);

        $res     = $factory->create($data);
        if (null === $res) {
            Log::error('Could not store tag based on this data', $data);

            throw new FireflyException('Could not store tag. See the logs');
        }

        return $res;
    }

    /**
     * Total the journal amounts on the tag by currency and transaction type.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     * @param Carbon|null $start Lower date bound; if either bound is null no date range is applied.
     * @param Carbon|null $end Upper date bound; if either bound is null no date range is applied.
     *
     * @return array Currency ID map with metadata and decimal totals for withdrawal, deposit, transfer, reconciliation and opening balance.
     */
    #[Override]
    public function sumsOfTag(Tag $tag, ?Carbon $start, ?Carbon $end): array
    {
        /** @var GroupCollectorInterface $collector */
        $collector = app(GroupCollectorInterface::class);

        if ($start instanceof Carbon && $end instanceof Carbon) {
            $collector->setRange($start, $end);
        }

        $collector->setTag($tag)->withAccountInformation();
        $journals  = $collector->getExtractedJournals();

        $sums      = [];

        /** @var array $journal */
        foreach ($journals as $journal) {
            $found                    = false;

            /** @var array $localTag */
            foreach ($journal['tags'] as $localTag) {
                if ($localTag['id'] === $tag->id) {
                    $found = true;
                }
            }
            if (false === $found) {
                continue;
            }
            $currencyId               = (int) $journal['currency_id'];
            $sums[$currencyId] ??= [
                'currency_id'                               => $currencyId,
                'currency_name'                             => $journal['currency_name'],
                'currency_symbol'                           => $journal['currency_symbol'],
                'currency_decimal_places'                   => $journal['currency_decimal_places'],
                TransactionTypeEnum::WITHDRAWAL->value      => '0',
                TransactionTypeEnum::DEPOSIT->value         => '0',
                TransactionTypeEnum::TRANSFER->value        => '0',
                TransactionTypeEnum::RECONCILIATION->value  => '0',
                TransactionTypeEnum::OPENING_BALANCE->value => '0',
            ];

            // add amount to correct type:
            $amount                   = Steam::positive((string) $journal['amount']);
            $type                     = $journal['transaction_type_type'];
            if (TransactionTypeEnum::WITHDRAWAL->value === $type) {
                $amount = bcmul($amount, '-1');
            }
            $sums[$currencyId][$type] = bcadd((string) $sums[$currencyId][$type], $amount);

            $foreignCurrencyId        = $journal['foreign_currency_id'];
            if (null !== $foreignCurrencyId && 0 !== $foreignCurrencyId) {
                $sums[$foreignCurrencyId] ??= [
                    'currency_id'                               => $foreignCurrencyId,
                    'currency_name'                             => $journal['foreign_currency_name'],
                    'currency_symbol'                           => $journal['foreign_currency_symbol'],
                    'currency_decimal_places'                   => $journal['foreign_currency_decimal_places'],
                    TransactionTypeEnum::WITHDRAWAL->value      => '0',
                    TransactionTypeEnum::DEPOSIT->value         => '0',
                    TransactionTypeEnum::TRANSFER->value        => '0',
                    TransactionTypeEnum::RECONCILIATION->value  => '0',
                    TransactionTypeEnum::OPENING_BALANCE->value => '0',
                ];
                // add foreign amount to correct type:
                $amount                          = Steam::positive((string) $journal['foreign_amount']);
                if (TransactionTypeEnum::WITHDRAWAL->value === $type) {
                    $amount = bcmul($amount, '-1');
                }
                $sums[$foreignCurrencyId][$type] = bcadd((string) $sums[$foreignCurrencyId][$type], $amount);
            }
        }

        return $sums;
    }

    /**
     * Search the user’s tag labels by suffix.
     *
     * @param string $query Suffix to match against the label.
     *
     * @return Collection<int, Tag> Tags ending with the supplied text.
     */
    #[Override]
    public function tagEndsWith(string $query): Collection
    {
        $search = sprintf('%%%s', $query);

        return $this->user->tags()->whereLike('tag', $search)->get(['tags.*']);
    }

    /**
     * Search the user’s tag labels by prefix.
     *
     * @param string $query Prefix to match against the label.
     *
     * @return Collection<int, Tag> Tags starting with the supplied text.
     */
    #[Override]
    public function tagStartsWith(string $query): Collection
    {
        $search = sprintf('%s%%', $query);

        return $this->user->tags()->whereLike('tag', $search)->get(['tags.*']);
    }

    /**
     * Collect tagged transfer journals during the specified period.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     * @param Carbon $start Start of the transaction date range.
     * @param Carbon $end End of the transaction date range.
     *
     * @return array Extracted transfer journal rows with amounts and currencies.
     */
    #[Override]
    public function transferredInPeriod(Tag $tag, Carbon $start, Carbon $end): array
    {
        /** @var GroupCollectorInterface $collector */
        $collector = app(GroupCollectorInterface::class);
        $collector->setUser($this->user);
        $collector->setRange($start, $end)->setTypes([TransactionTypeEnum::TRANSFER->value])->setTag($tag);

        return $collector->getExtractedJournals();
    }

    /**
     * Apply tag field updates and any requested location change or removal.
     *
     * @param Tag $tag Tag record whose attributes or journal associations are being accessed.
     * @param array $data Optional tag label, date or description, location update/removal flags and location coordinates.
     *
     * @return Tag Updated tag record.
     */
    #[Override]
    public function update(Tag $tag, array $data): Tag
    {
        if (array_key_exists('tag', $data)) {
            $tag->tag = $data['tag'];
        }
        if (array_key_exists('date', $data)) {
            $tag->date = $data['date'];
        }
        if (array_key_exists('description', $data)) {
            $tag->description = $data['description'];
        }

        $tag->latitude  = null;
        $tag->longitude = null;
        $tag->zoomLevel = null;
        $tag->save();

        // update, delete or create location:
        $updateLocation = $data['update_location'] ?? false;
        $deleteLocation = $data['remove_location'] ?? false;

        // location must be updated?
        if (true === $updateLocation) {
            // if all set to NULL, delete
            if (null === $data['latitude'] && null === $data['longitude'] && null === $data['zoom_level']) {
                $tag->locations()->delete();
            }

            // otherwise, update or create.
            if (!(null === $data['latitude'] && null === $data['longitude'] && null === $data['zoom_level'])) {
                $location             = $this->getLocation($tag);
                if (!$location instanceof Location) {
                    $location = new Location();
                    $location->locatable()->associate($tag);
                }

                $location->latitude   = $data['latitude'] ?? config('firefly.default_location.latitude');
                $location->longitude  = $data['longitude'] ?? config('firefly.default_location.longitude');
                $location->zoom_level = $data['zoom_level'] ?? config('firefly.default_location.zoom_level');
                $location->save();
            }
        }
        if (true === $deleteLocation) {
            $tag->locations()->delete();
        }

        return $tag;
    }
}
