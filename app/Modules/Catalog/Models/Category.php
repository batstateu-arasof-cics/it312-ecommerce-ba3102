<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Models\Concerns\GeneratesUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use GeneratesUniqueSlug;

    protected $fillable = ['name', 'slug', 'parent_id'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** The ids of this category and all of its sub-categories (any depth). */
    public function selfAndChildIds(): array
    {
        return array_merge([$this->id], $this->descendantIds());
    }

    /** The ids of every sub-category below this one: children, grandchildren and so on. */
    public function descendantIds(): array
    {
        $ids = [];
        $parents = [$this->id];

        while ($parents) {
            $children = static::whereIn('parent_id', $parents)->pluck('id')->all();
            // Skip ids already seen, so bad data (a loop) can never make this run forever.
            $children = array_values(array_diff($children, $ids, [$this->id]));
            $ids = array_merge($ids, $children);
            $parents = $children;
        }

        return $ids;
    }
}
