<?php

namespace Modules\Product\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $guarded = [];

    protected static function booted()
    {
        static::creating(function ($product) {
            if (empty($product->slug)) {
                $product->slug = static::generateUniqueSlug($product->title);
            }
        });

        static::updating(function ($product) {
            $original_slug = $product->getOriginal('slug');

            if ($product->isDirty('title') || empty($product->slug)) {
                $new_slug = static::generateUniqueSlug($product->title, $product->id);
                $product->slug = $new_slug;

                foreach ($product->product_images as $image) {
                    $old_path = static::normalizeImagePath($image->image);
                    $old_filename = basename($old_path);

                    if (Str::startsWith($old_filename, $original_slug)) {
                        $extension = pathinfo($old_filename, PATHINFO_EXTENSION);
                        $random = Str::random(6);
                        $new_filename = $new_slug.'-'.$random.'.'.$extension;
                        $new_path = 'products/'.$new_filename;

                        if (Storage::disk('public')->exists($old_path)) {
                            Storage::disk('public')->move($old_path, $new_path);
                            $image->update([
                                'image' => Str::contains($image->image, '/') ? $new_path : $new_filename,
                            ]);
                        }
                    }
                }
            }
        });

        static::deleting(function ($product) {
            $product->priceTiers()->delete();
            $product->product_reviews()->delete();

            foreach ($product->product_images as $image) {
                $path = static::normalizeImagePath($image->image);

                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }

                $image->delete();
            }
        });
    }

    protected static function generateUniqueSlug(string $title, $ignoreId = null): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i = 1;

        while (
            static::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'featured' => 'boolean',
        ];
    }

    protected $appends = [
        'image_url',
        'effective_price',
        'average_rating',
        'category_title',
        'category_slug',
        'has_discount',
        'wholesale_price_applied',
    ];

    public function product_category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function measurement_unit()
    {
        return $this->belongsTo(ProductMeasurement::class, 'measurement_id');
    }

    public function product_reviews()
    {
        return $this->hasMany(ProductReview::class, 'product_id');
    }

    public function product_images()
    {
        return $this->hasMany(ProductImage::class, 'product_id')->orderBy('image_order', 'asc');
    }

    public function coverImage()
    {
        return $this->hasOne(ProductImage::class, 'product_id')->orderBy('image_order', 'asc')->orderBy('id', 'asc');
    }

    public function priceTiers()
    {
        return $this->hasMany(ProductPriceTier::class, 'product_id')->orderByDesc('min_quantity');
    }

    public static function normalizeImagePath(?string $image): string
    {
        $image = (string) $image;

        return Str::startsWith($image, 'products/') ? $image : 'products/'.$image;
    }

    public function getImageUrlAttribute(): string
    {
        // Use the first product image from the already-loaded collection
        if ($this->relationLoaded('product_images') && $this->product_images->isNotEmpty()) {
            $firstImage = $this->product_images->first();

            return Storage::url(static::normalizeImagePath($firstImage->image));
        }

        $firstImage = $this->product_images()->first();

        if ($firstImage) {
            return Storage::url(static::normalizeImagePath($firstImage->image));
        }

        return asset('assets/images/default_image.jpg');
    }

    public function getIsVisibleLabelAttribute(): string
    {
        return $this->is_visible ? 'Visible' : 'Invisible';
    }

    public function getIsFeaturedLabelAttribute(): string
    {
        return $this->featured ? 'Featured' : 'Unfeatured';
    }

    public function getCategoryTitleAttribute()
    {
        return $this->product_category?->title ?? 'uncategorized';
    }

    public function getCategorySlugAttribute(): ?string
    {
        return $this->product_category?->slug ?: null;
    }

    public function getEffectivePriceAttribute(): float
    {
        return $this->getEffectivePriceForQuantity(1);
    }

    public function getEffectivePriceForQuantity(int $quantity): float
    {
        $sellingPrice = (float) ($this->selling_price ?? 0);
        $discountPrice = $this->discount_price;

        $price = ($discountPrice != 0 && $discountPrice < $sellingPrice)
            ? (float) $discountPrice
            : $sellingPrice;

        $tier = $this->priceTiers()
            ->where('min_quantity', '<=', $quantity)
            ->orderByDesc('min_quantity')
            ->first();

        if ($tier && (float) $tier->price < $price) {
            $price = (float) $tier->price;
        }

        return $price;
    }

    public function average_rating()
    {
        return $this->product_reviews()->avg('rating');
    }

    public function getAverageRatingAttribute(): float
    {
        return round($this->average_rating(), 1);
    }

    public function getDiscountPercentageAttribute(): int
    {
        if ($this->discount_price != 0 && $this->discount_price < $this->selling_price) {
            return (int) round(
                (($this->selling_price - $this->discount_price) / $this->selling_price) * 100
            );
        }

        return 0;
    }

    public function getHasDiscountAttribute(): bool
    {
        return $this->discount_percentage > 0;
    }

    public function getWholesalePriceAppliedAttribute(): bool
    {
        return $this->isWholesalePriceAppliedForQuantity(1);
    }

    public function isWholesalePriceAppliedForQuantity(int $quantity): bool
    {
        $basePrice = ($this->discount_price != 0 && $this->discount_price < $this->selling_price)
            ? $this->discount_price
            : $this->selling_price;

        $tier = $this->priceTiers()
            ->where('min_quantity', '<=', $quantity)
            ->orderByDesc('min_quantity')
            ->first();

        return $tier && $tier->price < $basePrice;
    }
}
