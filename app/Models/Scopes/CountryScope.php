<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Shows only Bangladesh properties unless code opts in.
 *
 * Opt-in options:
 *  - Property::withoutCountryScope()   → all countries
 *  - Property::inCountry('TR')          → one country
 *  - CountryScope::includeAllCountries() for a whole request (admin panel, see IncludeAllCountries middleware)
 *
 * See content/INTERNATIONAL_EXPANSION_ROADMAP.md, decision 2.
 */
class CountryScope implements Scope
{
    public const DEFAULT_COUNTRY = 'BD';

    protected static bool $includeAllCountries = false;

    public static function includeAllCountries(bool $include = true): void
    {
        static::$includeAllCountries = $include;
    }

    public static function isIncludingAllCountries(): bool
    {
        return static::$includeAllCountries;
    }

    public function apply(Builder $builder, Model $model): void
    {
        if (static::$includeAllCountries) {
            return;
        }

        $builder->where($model->qualifyColumn('country'), static::DEFAULT_COUNTRY);
    }

    public function extend(Builder $builder): void
    {
        $builder->macro('withoutCountryScope', function (Builder $builder): Builder {
            return $builder->withoutGlobalScope(CountryScope::class);
        });

        $builder->macro('inCountry', function (Builder $builder, string $countryCode): Builder {
            return $builder->withoutGlobalScope(CountryScope::class)
                ->where($builder->getModel()->qualifyColumn('country'), strtoupper($countryCode));
        });
    }
}
