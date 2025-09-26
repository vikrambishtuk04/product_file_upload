<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CsvImportService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class CsvImportController extends Controller
{
    private $csvImportService;

    public function __construct(CsvImportService $csvImportService)
    {
        $this->csvImportService = $csvImportService;
    }

    /**
     * Upload and process CSV file
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240' // Max 10MB
        ]);

        try {
            $file = $request->file('csv_file');
            
            // Store the file temporarily
            $tempPath = $file->store('temp', 'local');
            $fullPath = Storage::disk('local')->path($tempPath);
            
            // Create a new UploadedFile instance for the service
            $uploadedFile = new \Illuminate\Http\UploadedFile(
                $fullPath,
                $file->getClientOriginalName(),
                $file->getMimeType(),
                $file->getError(),
                true
            );

            // Process the CSV
            $results = $this->csvImportService->processCsv($uploadedFile);

            // Clean up temp file
            Storage::disk('local')->delete($tempPath);

            return response()->json([
                'message' => 'CSV import completed',
                'results' => $results
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'CSV import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get sample CSV format
     */
    public function sample(): JsonResponse
    {
        $sampleCsv = $this->csvImportService->getSampleCsv();
        
        return response()->json([
            'sample_csv' => $sampleCsv,
            'required_columns' => ['sku', 'name', 'price'],
            'optional_columns' => ['description', 'quantity', 'category', 'brand', 'attributes']
        ]);
    }

    /**
     * Download sample CSV file
     */
    public function downloadSample(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $sampleCsv = $this->csvImportService->getSampleCsv();
        
        return response()->streamDownload(function () use ($sampleCsv) {
            echo $sampleCsv;
        }, 'sample_products.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Validate CSV file without importing
     */
    public function validateCsv(Request $request): JsonResponse
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240'
        ]);

        try {
            $file = $request->file('csv_file');
            
            // Store the file temporarily
            $tempPath = $file->store('temp', 'local');
            $fullPath = Storage::disk('local')->path($tempPath);
            
            // Create a new UploadedFile instance for the service
            $uploadedFile = new \Illuminate\Http\UploadedFile(
                $fullPath,
                $file->getClientOriginalName(),
                $file->getMimeType(),
                $file->getError(),
                true
            );

            // Process the CSV (validation only)
            $results = $this->csvImportService->processCsv($uploadedFile);

            // Clean up temp file
            Storage::disk('local')->delete($tempPath);

            return response()->json([
                'message' => 'CSV validation completed',
                'validation_results' => [
                    'total_rows' => $results['total'],
                    'valid_rows' => $results['total'] - $results['invalid'] - $results['duplicates'],
                    'invalid_rows' => $results['invalid'],
                    'duplicate_rows' => $results['duplicates'],
                    'errors' => $results['errors']
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'CSV validation failed: ' . $e->getMessage()
            ], 500);
        }
    }
}
