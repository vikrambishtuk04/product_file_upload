<?php

namespace App\Services;

use App\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use League\Csv\Reader;
use League\Csv\Statement;

class CsvImportService
{
    private $requiredColumns = ['sku', 'name', 'price'];
    private $optionalColumns = ['description', 'quantity', 'category', 'brand', 'attributes'];
    private $allColumns;

    public function __construct()
    {
        $this->allColumns = array_merge($this->requiredColumns, $this->optionalColumns);
    }

    /**
     * Process CSV file and return import results
     */
    public function processCsv(UploadedFile $file): array
    {
        $results = [
            'total' => 0,
            'imported' => 0,
            'updated' => 0,
            'invalid' => 0,
            'duplicates' => 0,
            'errors' => []
        ];

        try {
            $csv = Reader::createFromPath($file->getPathname(), 'r');
            $csv->setHeaderOffset(0);
            
            $records = Statement::create()->process($csv);
            $results['total'] = count($records);

            $processedSkus = [];
            $batchData = [];
            $batchSize = 100;

            foreach ($records as $index => $record) {
                $rowNumber = $index + 2; // +2 because header is row 1 and array is 0-indexed
                
                // Validate required columns
                $validation = $this->validateRow($record, $rowNumber);
                
                if (!$validation['valid']) {
                    $results['invalid']++;
                    $results['errors'][] = "Row {$rowNumber}: " . implode(', ', $validation['errors']);
                    continue;
                }

                // Check for duplicates within the CSV
                $sku = strtolower(trim($record['sku']));
                if (in_array($sku, $processedSkus)) {
                    $results['duplicates']++;
                    $results['errors'][] = "Row {$rowNumber}: Duplicate SKU '{$sku}' found in CSV";
                    continue;
                }
                $processedSkus[] = $sku;

                // Prepare data for batch processing
                $batchData[] = $this->prepareRowData($record);
                
                // Process batch when it reaches the batch size
                if (count($batchData) >= $batchSize) {
                    $batchResults = $this->processBatch($batchData);
                    $this->mergeResults($results, $batchResults);
                    $batchData = [];
                }
            }

            // Process remaining data
            if (!empty($batchData)) {
                $batchResults = $this->processBatch($batchData);
                $this->mergeResults($results, $batchResults);
            }

        } catch (\Exception $e) {
            $results['errors'][] = "CSV processing error: " . $e->getMessage();
        }

        return $results;
    }

    /**
     * Validate a single row
     */
    private function validateRow(array $record, int $rowNumber): array
    {
        $errors = [];

        // Check for missing required columns
        foreach ($this->requiredColumns as $column) {
            if (!isset($record[$column]) || trim($record[$column]) === '') {
                $errors[] = "Missing required column: {$column}";
            }
        }

        // Validate data types and formats
        if (empty($errors)) {
            $validator = Validator::make($record, [
                'sku' => 'required|string|max:255',
                'name' => 'required|string|max:255',
                'price' => 'required|numeric|min:0',
                'quantity' => 'nullable|integer|min:0',
                'description' => 'nullable|string',
                'category' => 'nullable|string|max:255',
                'brand' => 'nullable|string|max:255',
            ]);

            if ($validator->fails()) {
                $errors = array_merge($errors, $validator->errors()->all());
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Prepare row data for database insertion
     */
    private function prepareRowData(array $record): array
    {
        $data = [
            'sku' => trim($record['sku']),
            'name' => trim($record['name']),
            'price' => (float) $record['price'],
            'quantity' => isset($record['quantity']) && $record['quantity'] !== '' ? (int) $record['quantity'] : 0,
            'description' => isset($record['description']) ? trim($record['description']) : null,
            'category' => isset($record['category']) ? trim($record['category']) : null,
            'brand' => isset($record['brand']) ? trim($record['brand']) : null,
            'attributes' => $this->parseAttributes($record),
            'is_active' => true,
        ];

        return $data;
    }

    /**
     * Parse additional attributes from CSV
     */
    private function parseAttributes(array $record): ?array
    {
        $attributes = [];
        
        // Look for columns that are not in the standard set
        foreach ($record as $key => $value) {
            $key = strtolower(trim($key));
            if (!in_array($key, $this->allColumns) && !empty(trim($value))) {
                $attributes[$key] = trim($value);
            }
        }

        return !empty($attributes) ? $attributes : null;
    }

    /**
     * Process a batch of records
     */
    private function processBatch(array $batchData): array
    {
        $results = [
            'imported' => 0,
            'updated' => 0,
            'invalid' => 0,
            'errors' => []
        ];

        try {
            DB::transaction(function () use ($batchData, &$results) {
                foreach ($batchData as $data) {
                    $existingProduct = Product::findBySku($data['sku']);
                    
                    if ($existingProduct) {
                        // Update existing product
                        $existingProduct->update($data);
                        $results['updated']++;
                    } else {
                        // Create new product
                        Product::create($data);
                        $results['imported']++;
                    }
                }
            });
        } catch (\Exception $e) {
            $results['invalid'] += count($batchData);
            $results['errors'][] = "Batch processing error: " . $e->getMessage();
        }

        return $results;
    }

    /**
     * Merge batch results into main results
     */
    private function mergeResults(array &$mainResults, array $batchResults): void
    {
        $mainResults['imported'] += $batchResults['imported'];
        $mainResults['updated'] += $batchResults['updated'];
        $mainResults['invalid'] += $batchResults['invalid'];
        $mainResults['errors'] = array_merge($mainResults['errors'], $batchResults['errors']);
    }

    /**
     * Get sample CSV format
     */
    public function getSampleCsv(): string
    {
        $headers = implode(',', $this->allColumns);
        $sample = [
            'SKU001,Product 1,19.99,Description 1,100,Category 1,Brand 1',
            'SKU002,Product 2,29.99,Description 2,50,Category 2,Brand 2',
            'SKU003,Product 3,39.99,Description 3,25,Category 1,Brand 1'
        ];
        
        return $headers . "\n" . implode("\n", $sample);
    }
}
