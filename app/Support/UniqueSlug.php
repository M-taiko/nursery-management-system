<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A slug built from a name. The column is unique across every nursery, while two
 * nurseries may well both have a "KG1": the second one gets a suffix, not an error
 * about a field its form never showed.
 */
class UniqueSlug
{
    /** @param  class-string<Model>  $model */
    public static function for(string $model, string $name, ?Model $current = null): string
    {
        $slug = Str::slug($name) ?: Str::lower(class_basename($model)).'-'.Str::lower(Str::random(8));

        $taken = $model::query()->withoutGlobalScopes()->where('slug', $slug)
            ->when($current, fn ($query) => $query->whereKeyNot($current->getKey()))
            ->exists();

        return $taken ? $slug.'-'.Str::lower(Str::random(6)) : $slug;
    }
}
