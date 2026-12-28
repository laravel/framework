<?php

namespace Illuminate\Types\RelationsWithDefault;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

use function PHPStan\Testing\assertType;

/**
 * @param  BelongsTo<Related, Owner>  $belongsTo
 * @param  HasOne<Related, Owner>  $hasOne
 * @param  MorphOne<Related, Owner>  $morphOne
 * @param  MorphTo<Related, Owner>  $morphTo
 * @param  HasOneThrough<Related, Intermediate, Owner>  $through
 */
function defaults(BelongsTo $belongsTo, HasOne $hasOne, MorphOne $morphOne, MorphTo $morphTo, HasOneThrough $through, Owner $owner): void
{
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $belongsTo->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $hasOne->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $morphOne->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $morphTo->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $through->getResults());

    assertType('Illuminate\Types\RelationsWithDefault\Related', $belongsTo->withDefault()->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $hasOne->withDefault()->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $morphOne->withDefault()->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $morphTo->withDefault()->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $through->withDefault()->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $through->withDefault(callback: true)->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Intermediate', $through->getParent());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $through->getRelated());
    assertType('Illuminate\Database\Eloquent\Relations\HasOneThrough<Illuminate\Types\RelationsWithDefault\Related, Illuminate\Types\RelationsWithDefault\Intermediate, Illuminate\Types\RelationsWithDefault\Owner, Illuminate\Types\RelationsWithDefault\Related>', $through);

    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $belongsTo->withDefault(false)->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $hasOne->withDefault(false)->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $morphOne->withDefault([])->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $morphTo->withDefault(false)->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $through->withDefault([])->getResults());

    assertType('Illuminate\Types\RelationsWithDefault\Related', $belongsTo->withDefault(['name' => 'Guest'])->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $hasOne->withDefault(fn () => null)->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $through->withDefault(fn () => null)->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $through->withDefault(['name' => 'Guest'])->getResults());
    $belongsTo->withDefault()->where('id', 1);
    assertType('Illuminate\Types\RelationsWithDefault\Related', $belongsTo->getResults());
    assertType('Illuminate\Database\Eloquent\Collection<int, Illuminate\Types\RelationsWithDefault\Related>', $hasOne->withDefault()->get());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $hasOne->withDefault()->first());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $through->withDefault()->first());

    assertType('Illuminate\Types\RelationsWithDefault\Related', $owner->related()->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $owner->one()->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $owner->image()->getResults());
    assertType('Illuminate\Database\Eloquent\Model', $owner->target()->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $owner->throughRelated()->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $owner->compatible()->getResults());
}

/**
 * @param  BelongsTo<Related, Owner>  $relation
 * @param  HasOneThrough<Related, Intermediate, Owner>  $through
 * @param  array<string, mixed>  $attributes
 * @param  non-empty-array<string, mixed>  $nonEmpty
 */
function dynamicDefaults(BelongsTo $relation, HasOneThrough $through, bool $enabled, array $attributes, array $nonEmpty): void
{
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $relation->withDefault($enabled)->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $relation->withDefault($attributes)->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $relation->withDefault($nonEmpty)->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $through->withDefault($enabled)->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $through->withDefault($attributes)->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Related', $through->withDefault($nonEmpty)->getResults());

    $relation->withDefault();
    assertType('Illuminate\Types\RelationsWithDefault\Related', $relation->getResults());
    $relation->withDefault(false);
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $relation->getResults());
    $through->withDefault();
    assertType('Illuminate\Types\RelationsWithDefault\Related', $through->getResults());
    $through->withDefault(false);
    assertType('Illuminate\Types\RelationsWithDefault\Related|null', $through->getResults());
}

/**
 * @template TRelated of Model
 *
 * @param  BelongsTo<TRelated, Owner>  $relation
 * @return TRelated
 */
function genericDefault(BelongsTo $relation): Model
{
    return $relation->withDefault()->getResults();
}

/**
 * @template TRelated of Model
 * @template TIntermediate of Model
 * @template TDeclaring of Model
 *
 * @param  HasOneThrough<TRelated, TIntermediate, TDeclaring>  $relation
 * @return TRelated
 */
function genericThroughDefault(HasOneThrough $relation): Model
{
    return $relation->withDefault()->getResults();
}

/**
 * @param  BelongsTo<Related|Owner, Owner>  $relation
 * @param  BelongsTo<Related, Owner>|HasOne<Owner, Related>  $alternatives
 */
function unionDefaults(BelongsTo $relation, BelongsTo|HasOne $alternatives): void
{
    assertType('Illuminate\Types\RelationsWithDefault\Owner|Illuminate\Types\RelationsWithDefault\Related', $relation->withDefault()->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Owner|Illuminate\Types\RelationsWithDefault\Related', $alternatives->withDefault()->getResults());
    assertType('Illuminate\Types\RelationsWithDefault\Owner|Illuminate\Types\RelationsWithDefault\Related', genericDefault($relation));
}

class Related extends Model
{
}

class Intermediate extends Model
{
}

class Owner extends Model
{
    /** @return HasOne<Related, $this> */
    public function compatible(): HasOne
    {
        return $this->hasOne(Related::class)->withDefault();
    }

    /** @return BelongsTo<Related, $this, Related> */
    public function related(): BelongsTo
    {
        return $this->belongsTo(Related::class)->withDefault();
    }

    /** @return HasOne<Related, $this, Related> */
    public function one(): HasOne
    {
        return $this->hasOne(Related::class)->withDefault();
    }

    /** @return MorphOne<Related, $this, Related> */
    public function image(): MorphOne
    {
        return $this->morphOne(Related::class, 'imageable')->withDefault();
    }

    /** @return MorphTo<Model, $this, Model> */
    public function target(): MorphTo
    {
        return $this->morphTo()->withDefault();
    }

    /** @return HasOneThrough<Related, Intermediate, $this, Related> */
    public function throughRelated(): HasOneThrough
    {
        return $this->hasOneThrough(Related::class, Intermediate::class)->withDefault();
    }
}
