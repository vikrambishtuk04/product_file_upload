<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ChunkedUploadService;
use App\Services\ImageProcessingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ImageUploadController extends Controller
{
    private $chunkedUploadService;
    private $imageProcessingService;

    public function __construct(
        ChunkedUploadService $chunkedUploadService,
        ImageProcessingService $imageProcessingService
    ) {
        $this->chunkedUploadService = $chunkedUploadService;
        $this->imageProcessingService = $imageProcessingService;
    }

    /**
     * Initialize a new chunked upload
     */
    public function initialize(Request $request): JsonResponse
    {
        try {
            $result = $this->chunkedUploadService->initializeUpload($request);
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Upload a chunk
     */
    public function uploadChunk(Request $request): JsonResponse
    {
        try {
            $result = $this->chunkedUploadService->uploadChunk($request);
            
            if (isset($result['error'])) {
                return response()->json($result, 400);
            }

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Complete the upload and process images
     */
    public function complete(Request $request): JsonResponse
    {
        $request->validate([
            'upload_id' => 'required|string'
        ]);

        try {
            // Complete the chunked upload
            $uploadResult = $this->chunkedUploadService->completeUpload($request->upload_id);
            
            if (isset($uploadResult['error'])) {
                return response()->json($uploadResult, 400);
            }

            // Get the upload record
            $upload = \App\Upload::findByUploadId($request->upload_id);
            
            if (!$upload) {
                return response()->json(['error' => 'Upload not found'], 404);
            }

            // Process the image and create variants
            $tempFilePath = storage_path('app/public/' . $upload->file_path);
            $images = $this->imageProcessingService->processImage($upload, $tempFilePath);

            return response()->json([
                'message' => 'Upload completed and images processed',
                'upload_id' => $request->upload_id,
                'images' => $images,
                'upload' => $upload
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get upload status
     */
    public function status(Request $request): JsonResponse
    {
        $request->validate([
            'upload_id' => 'required|string'
        ]);

        try {
            $result = $this->chunkedUploadService->getUploadStatus($request->upload_id);
            
            if (isset($result['error'])) {
                return response()->json($result, 404);
            }

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Resume upload (get missing chunks)
     */
    public function resume(Request $request): JsonResponse
    {
        $request->validate([
            'upload_id' => 'required|string'
        ]);

        try {
            $result = $this->chunkedUploadService->resumeUpload($request->upload_id);
            
            if (isset($result['error'])) {
                return response()->json($result, 404);
            }

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Cancel upload
     */
    public function cancel(Request $request): JsonResponse
    {
        $request->validate([
            'upload_id' => 'required|string'
        ]);

        try {
            $result = $this->chunkedUploadService->cancelUpload($request->upload_id);
            
            if (isset($result['error'])) {
                return response()->json($result, 404);
            }

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Validate image file before upload
     */
    public function validateImage(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|image|max:10240' // Max 10MB
        ]);

        try {
            $file = $request->file('file');
            $errors = $this->imageProcessingService->validateImage($file);

            if (!empty($errors)) {
                return response()->json([
                    'valid' => false,
                    'errors' => $errors
                ], 400);
            }

            return response()->json([
                'valid' => true,
                'message' => 'File is valid for upload',
                'file_info' => [
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'mime_type' => $file->getMimeType()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get upload history
     */
    public function history(Request $request): JsonResponse
    {
        $uploads = \App\Upload::with('images')
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json($uploads);
    }

    /**
     * Delete an upload and all its images
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate([
            'upload_id' => 'required|string'
        ]);

        try {
            $upload = \App\Upload::findByUploadId($request->upload_id);
            
            if (!$upload) {
                return response()->json(['error' => 'Upload not found'], 404);
            }

            // Delete all images associated with this upload
            foreach ($upload->images as $image) {
                $this->imageProcessingService->deleteImage($image);
            }

            // Delete the upload record
            $upload->delete();

            return response()->json(['message' => 'Upload deleted successfully']);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
