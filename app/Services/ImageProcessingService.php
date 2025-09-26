<?php

namespace App\Services;

use App\Image;
use App\Upload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManagerStatic as InterventionImage;

class ImageProcessingService
{
    private $imageManager;
    private $variants = [
        'thumbnail' => 256,
        'medium' => 512,
        'large' => 1024
    ];

    public function __construct()
    {
        // ImageManagerStatic is used directly
    }

    /**
     * Process uploaded image and create variants
     */
    public function processImage(Upload $upload, string $tempFilePath): array
    {
        $images = [];
        
        try {
            // Create storage directory
            $uploadDir = 'uploads/' . $upload->upload_id;
            Storage::disk('public')->makeDirectory($uploadDir);

            // Process original image
            $originalImage = $this->createImageVariant(
                $upload,
                $tempFilePath,
                'original',
                null,
                $uploadDir
            );
            $images[] = $originalImage;

            // Create variants
            foreach ($this->variants as $variant => $maxSize) {
                $variantImage = $this->createImageVariant(
                    $upload,
                    $tempFilePath,
                    $variant,
                    $maxSize,
                    $uploadDir
                );
                $images[] = $variantImage;
            }

            // Set primary image (original)
            $originalImage->update(['is_primary' => true]);

            return $images;

        } catch (\Exception $e) {
            throw new \Exception("Image processing failed: " . $e->getMessage());
        }
    }

    /**
     * Create a specific image variant
     */
    private function createImageVariant(
        Upload $upload,
        string $tempFilePath,
        string $variant,
        ?int $maxSize,
        string $uploadDir
    ): Image {
        $image = InterventionImage::make($tempFilePath);
        
        // Get original dimensions
        $originalWidth = $image->width();
        $originalHeight = $image->height();
        
        // Calculate new dimensions if resizing is needed
        if ($maxSize && ($originalWidth > $maxSize || $originalHeight > $maxSize)) {
            $image = $this->resizeImage($image, $maxSize);
        }

        // Generate filename
        $filename = $this->generateFilename($upload->original_filename, $variant);
        $filePath = $uploadDir . '/' . $filename;

        // Save the image
        $image->save(Storage::disk('public')->path($filePath), 90);

        // Get file info
        $fullPath = Storage::disk('public')->path($filePath);
        $fileSize = filesize($fullPath);
        $mimeType = mime_content_type($fullPath);

        // Create database record
        return Image::create([
            'upload_id' => $upload->id,
            'filename' => $filename,
            'file_path' => $filePath,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'width' => $image->width(),
            'height' => $image->height(),
            'variant' => $variant,
            'is_primary' => false
        ]);
    }

    /**
     * Resize image while maintaining aspect ratio
     */
    private function resizeImage($image, int $maxSize)
    {
        $width = $image->width();
        $height = $image->height();

        // Calculate new dimensions
        if ($width > $height) {
            $newWidth = $maxSize;
            $newHeight = (int) (($height * $maxSize) / $width);
        } else {
            $newHeight = $maxSize;
            $newWidth = (int) (($width * $maxSize) / $height);
        }

        return $image->resize($newWidth, $newHeight);
    }

    /**
     * Generate filename for variant
     */
    private function generateFilename(string $originalFilename, string $variant): string
    {
        $pathInfo = pathinfo($originalFilename);
        $name = $pathInfo['filename'];
        $extension = $pathInfo['extension'] ?? 'jpg';

        if ($variant === 'original') {
            return $originalFilename;
        }

        return $name . '_' . $variant . '.' . $extension;
    }

    /**
     * Link image to product
     */
    public function linkImageToProduct(Image $image, int $productId, bool $setAsPrimary = false): void
    {
        $image->update(['product_id' => $productId]);

        if ($setAsPrimary) {
            // Remove primary status from other images of this product
            Image::where('product_id', $productId)
                ->where('id', '!=', $image->id)
                ->update(['is_primary' => false]);

            // Set this image as primary
            $image->update(['is_primary' => true]);

            // Update product's primary_image_id
            \App\Product::where('id', $productId)
                ->update(['primary_image_id' => $image->id]);
        }
    }

    /**
     * Delete image and all its variants
     */
    public function deleteImage(Image $image): void
    {
        // Delete all variants of this image
        $upload = $image->upload;
        $images = Image::where('upload_id', $upload->id)->get();

        foreach ($images as $img) {
            if (Storage::disk('public')->exists($img->file_path)) {
                Storage::disk('public')->delete($img->file_path);
            }
            $img->delete();
        }

        // Delete upload directory if empty
        $uploadDir = dirname($image->file_path);
        $files = Storage::disk('public')->files($uploadDir);
        if (empty($files)) {
            Storage::disk('public')->deleteDirectory($uploadDir);
        }
    }

    /**
     * Get image URL
     */
    public function getImageUrl(Image $image): string
    {
        return Storage::disk('public')->url($image->file_path);
    }

    /**
     * Validate image file
     */
    public function validateImage(UploadedFile $file): array
    {
        $errors = [];

        // Check file type
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowedMimes)) {
            $errors[] = 'Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed.';
        }

        // Check file size (max 10MB)
        if ($file->getSize() > 10 * 1024 * 1024) {
            $errors[] = 'File size too large. Maximum size is 10MB.';
        }

        // Check image dimensions
        try {
            $image = InterventionImage::make($file->getPathname());
            if ($image->width() < 100 || $image->height() < 100) {
                $errors[] = 'Image too small. Minimum dimensions are 100x100 pixels.';
            }
        } catch (\Exception $e) {
            $errors[] = 'Invalid image file.';
        }

        return $errors;
    }
}
