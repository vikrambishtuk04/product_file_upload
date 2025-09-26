<?php

namespace App\Services;

use App\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChunkedUploadService
{
    private $chunkSize = 1024 * 1024; // 1MB chunks

    /**
     * Initialize a new upload session
     */
    public function initializeUpload(Request $request): array
    {
        $request->validate([
            'filename' => 'required|string|max:255',
            'file_size' => 'required|integer|min:1',
            'mime_type' => 'required|string|max:100',
            'checksum' => 'required|string|max:64'
        ]);

        $uploadId = Str::uuid()->toString();
        $totalChunks = (int) ceil($request->file_size / $this->chunkSize);

        // Create upload record
        $upload = Upload::create([
            'upload_id' => $uploadId,
            'original_filename' => $request->filename,
            'mime_type' => $request->mime_type,
            'file_size' => $request->file_size,
            'checksum' => $request->checksum,
            'total_chunks' => $totalChunks,
            'uploaded_chunks' => 0,
            'chunk_checksums' => [],
            'status' => 'pending'
        ]);

        return [
            'upload_id' => $uploadId,
            'total_chunks' => $totalChunks,
            'chunk_size' => $this->chunkSize
        ];
    }

    /**
     * Upload a chunk
     */
    public function uploadChunk(Request $request): array
    {
        $request->validate([
            'upload_id' => 'required|string',
            'chunk_number' => 'required|integer|min:0',
            'chunk_data' => 'required|file',
            'chunk_checksum' => 'required|string|max:64'
        ]);

        $upload = Upload::findByUploadId($request->upload_id);
        
        if (!$upload) {
            return ['error' => 'Upload session not found'];
        }

        if ($upload->isCompleted()) {
            return ['error' => 'Upload already completed'];
        }

        if ($upload->hasFailed()) {
            return ['error' => 'Upload has failed'];
        }

        $chunkNumber = $request->chunk_number;
        $chunkFile = $request->file('chunk_data');
        $chunkChecksum = $request->chunk_checksum;

        // Validate chunk number
        if ($chunkNumber >= $upload->total_chunks) {
            return ['error' => 'Invalid chunk number'];
        }

        // Verify chunk checksum
        $actualChecksum = hash_file('sha256', $chunkFile->getPathname());
        if ($actualChecksum !== $chunkChecksum) {
            return ['error' => 'Chunk checksum mismatch'];
        }

        // Store chunk
        $chunkPath = $this->getChunkPath($upload->upload_id, $chunkNumber);
        Storage::disk('local')->put($chunkPath, file_get_contents($chunkFile->getPathname()));

        // Update upload record
        $chunkChecksums = $upload->chunk_checksums ?? [];
        $chunkChecksums[$chunkNumber] = $chunkChecksum;
        
        $uploadedChunks = $upload->uploaded_chunks + 1;
        $status = $uploadedChunks >= $upload->total_chunks ? 'uploading' : 'uploading';

        $upload->update([
            'uploaded_chunks' => $uploadedChunks,
            'chunk_checksums' => $chunkChecksums,
            'status' => $status
        ]);

        return [
            'chunk_number' => $chunkNumber,
            'uploaded_chunks' => $uploadedChunks,
            'total_chunks' => $upload->total_chunks,
            'progress' => round(($uploadedChunks / $upload->total_chunks) * 100, 2)
        ];
    }

    /**
     * Complete the upload by assembling chunks
     */
    public function completeUpload(string $uploadId): array
    {
        $upload = Upload::findByUploadId($uploadId);
        
        if (!$upload) {
            return ['error' => 'Upload session not found'];
        }

        if ($upload->isCompleted()) {
            return ['error' => 'Upload already completed'];
        }

        if ($upload->hasFailed()) {
            return ['error' => 'Upload has failed'];
        }

        if ($upload->uploaded_chunks < $upload->total_chunks) {
            return ['error' => 'Not all chunks uploaded'];
        }

        try {
            // Assemble chunks
            $tempFilePath = $this->assembleChunks($upload);
            
            // Verify final file checksum
            $finalChecksum = hash_file('sha256', $tempFilePath);
            if ($finalChecksum !== $upload->checksum) {
                unlink($tempFilePath);
                $upload->markAsFailed('Final file checksum mismatch');
                return ['error' => 'Final file checksum mismatch'];
            }

            // Move to final location
            $finalPath = 'uploads/' . $upload->upload_id . '/' . $upload->original_filename;
            Storage::disk('public')->put($finalPath, file_get_contents($tempFilePath));
            
            // Clean up temp file
            unlink($tempFilePath);
            
            // Clean up chunks
            $this->cleanupChunks($upload->upload_id);

            // Update upload record
            $upload->update([
                'file_path' => $finalPath,
                'status' => 'completed',
                'completed_at' => now()
            ]);

            return [
                'upload_id' => $uploadId,
                'file_path' => $finalPath,
                'status' => 'completed'
            ];

        } catch (\Exception $e) {
            $upload->markAsFailed($e->getMessage());
            return ['error' => 'Upload completion failed: ' . $e->getMessage()];
        }
    }

    /**
     * Get upload status
     */
    public function getUploadStatus(string $uploadId): array
    {
        $upload = Upload::findByUploadId($uploadId);
        
        if (!$upload) {
            return ['error' => 'Upload session not found'];
        }

        return [
            'upload_id' => $uploadId,
            'status' => $upload->status,
            'uploaded_chunks' => $upload->uploaded_chunks,
            'total_chunks' => $upload->total_chunks,
            'progress' => round(($upload->uploaded_chunks / $upload->total_chunks) * 100, 2),
            'error_message' => $upload->error_message
        ];
    }

    /**
     * Resume upload (get missing chunks)
     */
    public function resumeUpload(string $uploadId): array
    {
        $upload = Upload::findByUploadId($uploadId);
        
        if (!$upload) {
            return ['error' => 'Upload session not found'];
        }

        if ($upload->isCompleted()) {
            return ['error' => 'Upload already completed'];
        }

        $missingChunks = [];
        $chunkChecksums = $upload->chunk_checksums ?? [];

        for ($i = 0; $i < $upload->total_chunks; $i++) {
            $chunkPath = $this->getChunkPath($upload->upload_id, $i);
            if (!Storage::disk('local')->exists($chunkPath)) {
                $missingChunks[] = $i;
            }
        }

        return [
            'upload_id' => $uploadId,
            'missing_chunks' => $missingChunks,
            'total_chunks' => $upload->total_chunks,
            'chunk_size' => $this->chunkSize
        ];
    }

    /**
     * Assemble chunks into final file
     */
    private function assembleChunks(Upload $upload): string
    {
        $tempFilePath = tempnam(sys_get_temp_dir(), 'upload_');
        $tempFile = fopen($tempFilePath, 'wb');

        for ($i = 0; $i < $upload->total_chunks; $i++) {
            $chunkPath = $this->getChunkPath($upload->upload_id, $i);
            $chunkData = Storage::disk('local')->get($chunkPath);
            fwrite($tempFile, $chunkData);
        }

        fclose($tempFile);
        return $tempFilePath;
    }

    /**
     * Get chunk file path
     */
    private function getChunkPath(string $uploadId, int $chunkNumber): string
    {
        return "chunks/{$uploadId}/chunk_{$chunkNumber}";
    }

    /**
     * Clean up chunk files
     */
    private function cleanupChunks(string $uploadId): void
    {
        $chunkDir = "chunks/{$uploadId}";
        Storage::disk('local')->deleteDirectory($chunkDir);
    }

    /**
     * Cancel upload
     */
    public function cancelUpload(string $uploadId): array
    {
        $upload = Upload::findByUploadId($uploadId);
        
        if (!$upload) {
            return ['error' => 'Upload session not found'];
        }

        if ($upload->isCompleted()) {
            return ['error' => 'Cannot cancel completed upload'];
        }

        // Clean up chunks
        $this->cleanupChunks($upload->upload_id);

        // Delete upload record
        $upload->delete();

        return ['message' => 'Upload cancelled successfully'];
    }
}
