<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Upload extends Model
{
    protected $fillable = [
        'upload_id',
        'original_filename',
        'file_path',
        'mime_type',
        'file_size',
        'checksum',
        'total_chunks',
        'uploaded_chunks',
        'chunk_checksums',
        'status',
        'error_message',
        'completed_at'
    ];

    protected $casts = [
        'chunk_checksums' => 'array',
        'completed_at' => 'datetime'
    ];

    /**
     * Get the images for the upload.
     */
    public function images(): HasMany
    {
        return $this->hasMany(Image::class);
    }

    /**
     * Check if upload is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if upload is in progress.
     */
    public function isInProgress(): bool
    {
        return $this->status === 'uploading';
    }

    /**
     * Check if upload has failed.
     */
    public function hasFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Mark upload as completed.
     */
    public function markAsCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now()
        ]);
    }

    /**
     * Mark upload as failed.
     */
    public function markAsFailed(string $errorMessage): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage
        ]);
    }

    /**
     * Find upload by upload_id.
     */
    public static function findByUploadId($uploadId)
    {
        return static::where('upload_id', $uploadId)->first();
    }
}
