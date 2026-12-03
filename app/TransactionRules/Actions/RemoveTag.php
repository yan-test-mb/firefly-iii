<?php

/**
 * RemoveTag.php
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

use FireflyIII\Events\Model\Rule\RuleActionFailedOnArray;
use FireflyIII\Events\Model\TransactionGroup\TransactionGroupRequestsAuditLogEntry;
use FireflyIII\Models\RuleAction;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Override;

/**
 * Class RemoveTag.
 */
final class RemoveTag implements ActionInterface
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
     * Removes the tag named in the action value from the journal.
     *
     * @param array $journal The transaction journal to change, as an array from the group collector (keys such as transaction_journal_id, transaction_group_id, user_id and description).
     *
     * @return bool True when the tag was unlinked; false when the tag cannot be found or is not linked to the journal.
     */
    #[Override]
    public function actOnArray(array $journal): bool
    {
        $name   = $this->action->getValue($journal);

        /** @var User $user */
        $user   = User::find($journal['user_id']);
        $tag    = $user->tags()->where('tag', $name)->first();

        // if tag does not exist, no need to continue:
        if (null === $tag) {
            Log::debug(sprintf(
                'RuleAction RemoveTag tried to remove tag "%s" from journal #%d but no such tag exists.',
                $name,
                $journal['transaction_journal_id']
            ));
            event(new RuleActionFailedOnArray($this->action, $journal, trans('rules.cannot_find_tag', ['tag' => $name])));

            return false;
        }
        $count  = DB::table('tag_transaction_journal')->where('transaction_journal_id', $journal['transaction_journal_id'])->where('tag_id', $tag->id)->count();
        if (0 === $count) {
            Log::debug(sprintf(
                'RuleAction RemoveTag tried to remove tag "%s" from journal #%d but no such tag is linked.',
                $name,
                $journal['transaction_journal_id']
            ));
            event(new RuleActionFailedOnArray($this->action, $journal, trans('rules.cannot_unlink_tag', ['tag' => $name])));

            return false;
        }

        Log::debug(sprintf('RuleAction RemoveTag removed tag #%d ("%s") from journal #%d.', $tag->id, $tag->tag, $journal['transaction_journal_id']));
        DB::table('tag_transaction_journal')->where('transaction_journal_id', $journal['transaction_journal_id'])->where('tag_id', $tag->id)->delete();

        /** @var TransactionJournal $object */
        $object = TransactionJournal::query()->where('user_id', $journal['user_id'])->find($journal['transaction_journal_id']);
        event(new TransactionGroupRequestsAuditLogEntry($this->action->rule, $object, 'clear_tag', $tag->tag, null));

        return true;
    }
}
