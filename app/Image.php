<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Image extends Model
{
    protected $fillable = [
        'upload_id',
        'product_id',
        'filename',
        'file_path',
        'mime_type',
        'file_size',
        'width',
        'height',
        'variant',
        'is_primary'
    ];

    protected $casts = [
        'is_primary' => 'boolean'
    ];

    /**
     * Get the upload that owns the image.
     */
    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class);
    }

    /**
     * Get the product that owns the image.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Scope a query to only include primary images.
     */
    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }

    /**
     * Scope a query to only include images of a specific variant.
     */
    public function scopeVariant($query, $variant)
    {
        return $query->where('variant', $variant);
    }

    /**
     * Get the full URL for the image.
     */
    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->file_path);
    }

    /**
     * Get image dimensions as a string.
     */
    public function getDimensionsAttribute(): string
    {
        return $this->width . 'x' . $this->height;
    }
}
