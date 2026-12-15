<?php

namespace App\Modules\Catalog\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Creates a unique slug from a name. For example "Kapeng Barako" becomes "kapeng-barako",
 * or "kapeng-barako-2" if that slug is already taken.
 */
trait GeneratesUniqueSlug
{
    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $suffix = 2;

        while (
            static::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
