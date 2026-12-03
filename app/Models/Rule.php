<?php

/**
 * Rule.php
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

use FireflyIII\Handlers\Observer\DeletedRuleObserver;
use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use FireflyIII\Support\Models\ReturnsIntegerUserIdTrait;
use FireflyIII\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @property User                    $user
 * @property Collection<RuleTrigger> $ruleTriggers
 */
#[ObservedBy([DeletedRuleObserver::class])]
final class Rule extends Model
{
    use ReturnsIntegerIdTrait;
    use ReturnsIntegerUserIdTrait;
    use SoftDeletes;

    #[Override]
    protected $fillable = ['rule_group_id', 'order', 'active', 'title', 'description', 'user_id', 'user_group_id', 'strict'];

    /**
     * Resolve the rule from the current user’s rules.
     *
     * Route binder. Converts the key in the URL to the specified object (or throw 404).
     *
     * @throws NotFoundHttpException
     *
     * @param self|string $value Route parameter containing a rule ID as a string, or an already-bound rule model.
     *
     * @return self Resolved rule; no model is returned when lookup or authentication raises an exception.
     */
    public static function routeBinder(self|string $value): self
    {
        if ($value instanceof self) {
            $value = (int) $value->id;
        }
        if (auth()->check()) {
            $ruleId = clamp((int) $value, 0, 2_147_483_646);

            /** @var User $user */
            $user   = auth()->user();

            /** @var null|Rule $rule */
            $rule   = $user->rules()->find($ruleId);
            if (null !== $rule) {
                return $rule;
            }

            throw new NotFoundHttpException();
        }

        throw new AuthenticationException();
    }

    /**
     * Escape the rule description before persisting it.
     *
     * @return Attribute Eloquent attribute that yields or stores an HTML-escaped description when the attribute is written.
     */
    public function description(): Attribute
    {
        return Attribute::make(set: static fn ($value): array => ['description' => e($value)]);
    }

    /**
     * Normalize the rule’s position in execution order.
     *
     * @return Attribute Eloquent attribute that yields or stores the integer execution order.
     */
    public function order(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to rule actions associated with this rule.
     *
     * @return HasMany One-to-many relationship for querying rule actions associated with this rule.
     */
    public function ruleActions(): HasMany
    {
        return $this->hasMany(RuleAction::class);
    }

    /**
     * Define the link to the rule group referenced by this rule.
     *
     * @return BelongsTo Inverse relationship for querying the rule group referenced by this rule.
     */
    public function ruleGroup(): BelongsTo
    {
        return $this->belongsTo(RuleGroup::class);
    }

    /**
     * Normalize the identifier of the containing rule group on this rule.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the containing rule group as an integer.
     */
    public function ruleGroupId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to rule triggers associated with this rule.
     *
     * @return HasMany One-to-many relationship for querying rule triggers associated with this rule.
     */
    public function ruleTriggers(): HasMany
    {
        return $this->hasMany(RuleTrigger::class);
    }

    /**
     * Define the link to the user who owns this rule.
     *
     * @return BelongsTo Inverse relationship for querying the user who owns this rule.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Define the link to the financial administration to which this rule belongs.
     *
     * @return BelongsTo Inverse relationship for querying the financial administration to which this rule belongs.
     */
    public function userGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'created_at'      => 'datetime',
            'updated_at'      => 'datetime',
            'deleted_at'      => 'datetime',
            'active'          => 'boolean',
            'order'           => 'int',
            'stop_processing' => 'boolean',
            'id'              => 'int',
            'strict'          => 'boolean',
            'user_id'         => 'integer',
            'user_group_id'   => 'integer',
        ];
    }
}
