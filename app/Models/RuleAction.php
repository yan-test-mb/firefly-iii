<?php

/**
 * RuleAction.php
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

use FireflyIII\Support\Facades\AppConfiguration;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use FireflyIII\TransactionRules\Expressions\ActionExpression;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Override;
use Symfony\Component\ExpressionLanguage\SyntaxError;

final class RuleAction extends Model
{
    use ReturnsIntegerIdTrait;

    #[Override]
    protected $fillable = ['rule_id', 'action_type', 'action_value', 'order', 'active', 'stop_processing'];

    /**
     * Resolve the stored action text against a transaction journal when expression evaluation is enabled.
     *
     * @param array<string, mixed> $journal Journal fields exposed to the expression evaluator, with date supplied as a Carbon object.
     *
     * @return string Evaluated action value; the configured text is used when evaluation is disabled or fails with a syntax error, and a backslash before an initial equals sign escapes a literal.
     */
    public function getValue(array $journal): string
    {
        if (false === AppConfiguration::get('enable_expression_engine', false)->data) {
            Log::debug('Expression engine is disabled, returning action value as string.');

            return (string) $this->action_value;
        }
        if (true === AppConfiguration::get('enable_expression_engine', false)->data && str_starts_with($this->action_value, '\=')) {
            // return literal string.
            return substr($this->action_value, 1);
        }
        $expr = new ActionExpression($this->action_value);

        try {
            $journal['date'] = $journal['date']->toW3cString();
            $result          = $expr->evaluate($journal);
        } catch (SyntaxError $e) {
            Log::error(sprintf('Expression engine failed to evaluate expression "%s" with error "%s".', $this->action_value, $e->getMessage()));
            $result = (string) $this->action_value;
        }
        Log::debug(sprintf('Expression engine is enabled, result of expression "%s" is "%s".', $this->action_value, $result));

        return $result;
    }

    /**
     * Normalize the rule action’s position in execution order.
     *
     * @return Attribute Eloquent attribute that yields or stores the integer execution order.
     */
    public function order(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to the rule referenced by this rule action.
     *
     * @return BelongsTo Inverse relationship for querying the rule referenced by this rule action.
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(Rule::class);
    }

    /**
     * Normalize the identifier of the rule that this component belongs to on this rule action.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the rule that this component belongs to as an integer.
     */
    public function ruleId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'created_at'      => 'datetime',
            'updated_at'      => 'datetime',
            'active'          => 'boolean',
            'order'           => 'int',
            'stop_processing' => 'boolean',
        ];
    }
}
