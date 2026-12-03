<?php

/**
 * TransactionJournal.php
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

namespace FireflyIII\Models;

use Carbon\Carbon;
use FireflyIII\Casts\SeparateTimezoneCaster;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Handlers\Observer\DeletedTransactionJournalObserver;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use FireflyIII\Support\Models\ReturnsIntegerUserIdTrait;
use FireflyIII\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @method        EloquentBuilder|static before()
 * @method        EloquentBuilder|static after()
 * @method static EloquentBuilder|static query()
 *
 * @property null|TransactionGroup $transactionGroup
 * @property Carbon                $date
 */
#[ObservedBy([DeletedTransactionJournalObserver::class])]
final class TransactionJournal extends Model
{
    use ReturnsIntegerIdTrait;
    use ReturnsIntegerUserIdTrait;
    use SoftDeletes;

    #[Override]
    protected $fillable = [
        'user_id',
        'user_group_id',
        'transaction_type_id',
        'bill_id',
        'tag_count',
        'transaction_currency_id',
        'description',
        'completed',
        'order',
        'date',
        'date_tz',
    ];

    #[Override]
    protected $hidden   = ['encrypted'];

    /**
     * Checks if tables are joined.
     *
     * @param EloquentBuilder $query Existing transaction journal builder whose underlying joins are inspected.
     * @param string $table Exact table or table-and-alias expression to match in a join clause.
     *
     * @return bool True if a join’s table expression equals the argument; false if no clause matches.
     */
    public static function isJoined(EloquentBuilder $query, string $table): bool
    {
        $joins = $query->getQuery()->joins;
        foreach ($joins as $join) {
            if ($join->table === $table) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve the transaction journal from the current user’s journals.
     *
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws NotFoundHttpException
     *
     * @param self|string $value Route parameter containing a transaction journal ID as a string, or an already-bound transaction journal model.
     *
     * @return self Resolved transaction journal; no model is returned when lookup or authentication raises an exception.
     */
    public static function routeBinder(self|string $value): self
    {
        if ($value instanceof self) {
            $value = (int) $value->id;
        }
        if (auth()->check()) {
            $journalId = clamp((int) $value, 0, 2_147_483_646);

            /** @var User $user */
            $user      = auth()->user();

            /** @var null|TransactionJournal $journal */
            $journal   = $user->transactionJournals()->where('transaction_journals.id', $journalId)->first(['transaction_journals.*']);
            if (null !== $journal) {
                return $journal;
            }

            throw new NotFoundHttpException();
        }

        throw new AuthenticationException();
    }

    /**
     * Define the link to attachments associated with this transaction journal.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying attachments associated with this transaction journal.
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Define the link to audit entries associated with this transaction journal.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying audit entries associated with this transaction journal.
     */
    public function auditLogEntries(): MorphMany
    {
        return $this->morphMany(AuditLogEntry::class, 'auditable');
    }

    /**
     * Define the link to the bill matched to this journal, if any.
     *
     * @return BelongsTo Inverse relationship for querying the bill matched to this journal, if any.
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    /**
     * Define the link to budgets associated with this transaction journal.
     *
     * @return BelongsToMany Many-to-many relationship for querying budgets associated with this transaction journal.
     */
    public function budgets(): BelongsToMany
    {
        return $this->belongsToMany(Budget::class);
    }

    /**
     * Define the link to categories associated with this transaction journal.
     *
     * @return BelongsToMany Many-to-many relationship for querying categories associated with this transaction journal.
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * Define the link to links whose destination is this journal.
     *
     * @return HasMany One-to-many relationship for querying links whose destination is this journal.
     */
    public function destJournalLinks(): HasMany
    {
        return $this->hasMany(TransactionJournalLink::class, 'destination_id');
    }

    /**
     * Identify whether the transaction journal represents a transfer.
     *
     * @return bool True for a transfer; false for any other transaction type. Uses an already-selected type name when present, otherwise the journal’s type relation.
     */
    public function isTransfer(): bool
    {
        if (null !== $this->transaction_type_type) {
            return TransactionTypeEnum::TRANSFER->value === $this->transaction_type_type;
        }

        return $this->transactionType->isTransfer();
    }

    /**
     * Define the link to locations associated with this transaction journal.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying locations associated with this transaction journal.
     */
    public function locations(): MorphMany
    {
        return $this->morphMany(Location::class, 'locatable');
    }

    /**
     * Get all the notes.
     *
     * @return MorphMany Polymorphic one-to-many relationship for querying notes associated with this transaction journal.
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable');
    }

    /**
     * Normalize the transaction journal’s position in display order.
     *
     * @return Attribute Eloquent attribute that yields or stores the integer display order.
     */
    public function order(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to recorded piggy-bank balance changes associated with this transaction journal.
     *
     * @return HasMany One-to-many relationship for querying recorded piggy-bank balance changes associated with this transaction journal.
     */
    public function piggyBankEvents(): HasMany
    {
        return $this->hasMany(PiggyBankEvent::class);
    }

    /**
     * Keep journals whose timestamp is at or after the supplied timestamp.
     *
     * @param EloquentBuilder $query Journal builder to restrict.
     * @param Carbon $date Inclusive date and time cutoff, formatted to seconds.
     *
     * @return EloquentBuilder Builder with the journal timestamp constraint applied.
     */
    public function scopeAfter(EloquentBuilder $query, Carbon $date): EloquentBuilder
    {
        return $query->where('transaction_journals.date', '>=', $date->format('Y-m-d H:i:s'));
    }

    /**
     * Keep journals whose timestamp is at or before the supplied timestamp.
     *
     * @param EloquentBuilder $query Journal builder to restrict.
     * @param Carbon $date Inclusive date and time cutoff, formatted to seconds.
     *
     * @return EloquentBuilder Builder with the journal timestamp constraint applied.
     */
    public function scopeBefore(EloquentBuilder $query, Carbon $date): EloquentBuilder
    {
        return $query->where('transaction_journals.date', '<=', $date->format('Y-m-d H:i:s'));
    }

    /**
     * Define the link to links whose source is this journal.
     *
     * @return HasMany One-to-many relationship for querying links whose source is this journal.
     */
    public function sourceJournalLinks(): HasMany
    {
        return $this->hasMany(TransactionJournalLink::class, 'source_id');
    }

    /**
     * Define the link to tags associated with this transaction journal.
     *
     * @return BelongsToMany Many-to-many relationship for querying tags associated with this transaction journal.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Define the link to the currency in which this transaction journal records amounts.
     *
     * @return BelongsTo Inverse relationship for querying the currency in which this transaction journal records amounts.
     */
    public function transactionCurrency(): BelongsTo
    {
        return $this->belongsTo(TransactionCurrency::class);
    }

    /**
     * Define the link to the transaction group referenced by this transaction journal.
     *
     * @return BelongsTo Inverse relationship for querying the transaction group referenced by this transaction journal.
     */
    public function transactionGroup(): BelongsTo
    {
        return $this->belongsTo(TransactionGroup::class);
    }

    /**
     * Define the link to key/value journal metadata records associated with this transaction journal.
     *
     * @return HasMany One-to-many relationship for querying key/value journal metadata records associated with this transaction journal.
     */
    public function transactionJournalMeta(): HasMany
    {
        return $this->hasMany(TransactionJournalMeta::class);
    }

    /**
     * Define the link to individual transaction postings associated with this transaction journal.
     *
     * @return HasMany One-to-many relationship for querying individual transaction postings associated with this transaction journal.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Define the link to the transaction type referenced by this transaction journal.
     *
     * @return BelongsTo Inverse relationship for querying the transaction type referenced by this transaction journal.
     */
    public function transactionType(): BelongsTo
    {
        return $this->belongsTo(TransactionType::class);
    }

    /**
     * Normalize the identifier of the transaction type on this transaction journal.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the transaction type as an integer.
     */
    public function transactionTypeId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Filter the query by the stored type names of the matching journals.
     *
     * @param EloquentBuilder $query Transaction journal query to join to transaction types if necessary and constrain.
     * @param list<string> $types Stored transaction type names, such as Withdrawal, Deposit or Transfer.
     *
     * @return void No value; adds the transaction type filter to the supplied builder.
     */
    #[Scope]
    public function transactionTypes(EloquentBuilder $query, array $types): void
    {
        if (!self::isJoined($query, 'transaction_types')) {
            $query->leftJoin('transaction_types', 'transaction_types.id', '=', 'transaction_journals.transaction_type_id');
        }
        if (0 !== count($types)) {
            $query->whereIn('transaction_types.type', $types);
        }
    }

    /**
     * Define the link to the user who owns this transaction journal.
     *
     * @return BelongsTo Inverse relationship for querying the user who owns this transaction journal.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Define the link to the financial administration to which this transaction journal belongs.
     *
     * @return BelongsTo Inverse relationship for querying the financial administration to which this transaction journal belongs.
     */
    public function userGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'created_at'    => 'datetime',
            'updated_at'    => 'datetime',
            'deleted_at'    => 'datetime',
            'date'          => SeparateTimezoneCaster::class,
            'interest_date' => 'date',
            'book_date'     => 'date',
            'process_date'  => 'date',
            'order'         => 'int',
            'tag_count'     => 'int',
            'encrypted'     => 'boolean',
            'completed'     => 'boolean',
            'user_id'       => 'integer',
            'user_group_id' => 'integer',
        ];
    }
}
