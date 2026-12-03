<?php

/**
 * AddTag.php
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

namespace FireflyIII\TransactionRules\Actions;

use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Events\Model\Rule\RuleActionFailedOnArray;
use FireflyIII\Events\Model\TransactionGroup\TransactionGroupRequestsAuditLogEntry;
use FireflyIII\Factory\TagFactory;
use FireflyIII\Models\RuleAction;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Override;

/**
 * Class AddTag.
 */
final class AddTag implements ActionInterface
{
    /**
     * TriggerInterface constructor.
     *
     * @param RuleAction $action The rule action being executed; its value (for example a tag, budget or account name) is what gets applied to the journal.
     */
    public function __construct(
        private readonly RuleAction $action
    ) {}

    /**
     * Adds the tag named in the action value to the journal, creating the tag when it does not exist yet.
     *
     * @param array $journal The transaction journal to change, as an array from the group collector (keys such as transaction_journal_id, transaction_group_id, user_id and description).
     *
     * @return bool True when the tag was linked to the journal; false for opening balances, liability credits and invalid types, when the tag cannot be found or created, or when the journal already has the tag.
     */
    #[Override]
    public function actOnArray(array $journal): bool
    {
        // journal has this tag maybe?
        /** @var TagFactory $factory */
        $factory = app(TagFactory::class);

        /** @var User $user */
        $user    = User::find($journal['user_id']);
        $factory->setUser($user);
        $tagName = $this->action->getValue($journal);
        $tag     = $factory->findOrCreate($tagName);

        $type    = $journal['transaction_type_type'];
        if (
            TransactionTypeEnum::OPENING_BALANCE->value === $type
            || TransactionTypeEnum::LIABILITY_CREDIT->value === $type
            || TransactionTypeEnum::INVALID->value === $type
        ) {
            // fail silently on invalid transaction types.

            return false;
        }

        if (null === $tag) {
            // could not find, could not create tag.
            event(new RuleActionFailedOnArray($this->action, $journal, trans('rules.find_or_create_tag_failed', ['tag' => $tagName])));

            return false;
        }

        $count   = DB::table('tag_transaction_journal')->where('tag_id', $tag->id)->where('transaction_journal_id', $journal['transaction_journal_id'])->count();
        if (0 === $count) {
            // add to journal:
            DB::table('tag_transaction_journal')->insert([
                'tag_id'                 => $tag->id,
                'transaction_journal_id' => $journal['transaction_journal_id'],
            ]);
            Log::debug(sprintf('RuleAction AddTag. Added tag #%d ("%s") to journal %d.', $tag->id, $tag->tag, $journal['transaction_journal_id']));

            /** @var TransactionJournal $object */
            $object = TransactionJournal::find($journal['transaction_journal_id']);

            // event for audit log entry
            event(new TransactionGroupRequestsAuditLogEntry($this->action->rule, $object, 'add_tag', null, $tag->tag));

            return true;
        }
        Log::debug(sprintf(
            'RuleAction AddTag fired but tag %d ("%s") was already added to journal %d.',
            $tag->id,
            $tag->tag,
            $journal['transaction_journal_id']
        ));
        event(new RuleActionFailedOnArray($this->action, $journal, trans('rules.tag_already_added', ['tag' => $tagName])));

        return false;
    }
}
