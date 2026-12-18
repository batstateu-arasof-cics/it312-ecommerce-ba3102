<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Models\Concerns\GeneratesUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Core model. Owner: Catalog team.
 * Only Inventory team changes `stock`, through InventoryServiceInterface.
 */
class Product extends Model
{
    use GeneratesUniqueSlug;

    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'price', 'stock', 'image', 'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** True when the image is a full URL instead of an uploaded file. */
    public function hasExternalImage(): bool
    {
        return $this->image !== null && preg_match('#^https?://#i', $this->image) === 1;
    }

    public function imageUrl(): string
    {
        if ($this->image) {
            // Uploaded files are stored in storage/app/public/products (run php artisan storage:link).
            return $this->hasExternalImage() ? $this->image : asset('storage/'.$this->image);
        }

        return 'https://placehold.co/400x300?text='.urlencode($this->name);
    }
}
