# Product Management System

A comprehensive Laravel application for bulk CSV import and drag-and-drop image upload with chunked/resumable uploads and automatic image variant generation.

## Features

### CSV Import
- **Bulk Import**: Import thousands of products from CSV files
- **Upsert Logic**: Create new products or update existing ones based on SKU
- **Validation**: Comprehensive validation with detailed error reporting
- **Batch Processing**: Efficient processing of large datasets
- **Result Summary**: Detailed import statistics (total, imported, updated, invalid, duplicates)

### Image Upload
- **Chunked Upload**: Upload large images in chunks for better reliability
- **Resumable**: Resume interrupted uploads
- **Checksum Validation**: MD5 checksum validation for data integrity
- **Automatic Variants**: Generate multiple image sizes (256px, 512px, 1024px)
- **Aspect Ratio Preservation**: Maintains original aspect ratios
- **Concurrency Safe**: Handles multiple simultaneous uploads

### Product Management
- **CRUD Operations**: Full product management capabilities
- **Image Linking**: Link uploaded images to products
- **Primary Image**: Set primary images for products
- **Search & Filter**: Search by name/SKU, filter by category/brand
- **Pagination**: Efficient handling of large product catalogs

## Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd product-task
   ```

2. **Install dependencies**
   ```bash
   composer install
   ```

3. **Environment setup**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Database configuration**
   - Update `.env` with your database credentials
   - Run migrations:
   ```bash
   php artisan migrate
   ```

5. **Storage setup**
   ```bash
   php artisan storage:link
   ```

6. **Start the server**
   ```bash
   php artisan serve
   ```

## API Endpoints

### Products
- `GET /api/products` - List products with pagination and filtering
- `POST /api/products` - Create a new product
- `GET /api/products/{id}` - Get a specific product
- `PUT /api/products/{id}` - Update a product
- `DELETE /api/products/{id}` - Delete a product
- `POST /api/products/{id}/set-primary-image` - Set primary image
- `GET /api/products/{id}/images` - Get product images
- `POST /api/products/{id}/link-image` - Link uploaded image to product

### CSV Import
- `POST /api/csv/import` - Import products from CSV
- `POST /api/csv/validate` - Validate CSV without importing
- `GET /api/csv/sample` - Get sample CSV format
- `GET /api/csv/download-sample` - Download sample CSV file

### Image Upload
- `POST /api/images/initialize` - Initialize chunked upload
- `POST /api/images/upload-chunk` - Upload a chunk
- `POST /api/images/complete` - Complete upload and process images
- `GET /api/images/status` - Get upload status
- `POST /api/images/resume` - Resume interrupted upload
- `DELETE /api/images/cancel` - Cancel upload
- `POST /api/images/validate` - Validate image file
- `GET /api/images/history` - Get upload history
- `DELETE /api/images/destroy` - Delete upload and images

## Usage

### Web Interface
Access the web interface at `http://localhost:8000` to:
- Upload and import CSV files
- Drag and drop images for upload
- View and manage products
- Monitor upload progress

### CSV Format
The CSV file should have the following columns:
- **Required**: `sku`, `name`, `price`
- **Optional**: `description`, `quantity`, `category`, `brand`, `attributes`

Sample CSV:
```csv
sku,name,price,quantity,description,category,brand,attributes
SKU001,Product 1,19.99,100,Description 1,Category 1,Brand 1,"{""color"":""Red"",""size"":""M""}"
SKU002,Product 2,29.99,50,Description 2,Category 2,Brand 2,"{""color"":""Blue"",""size"":""L""}"
```

### Image Upload Process
1. **Initialize**: Call `/api/images/initialize` with file metadata
2. **Upload Chunks**: Upload file in chunks using `/api/images/upload-chunk`
3. **Complete**: Call `/api/images/complete` to process and create variants
4. **Link**: Use `/api/products/{id}/link-image` to link to products

## Testing

### Generate Test Data
```bash
php generate_test_data.php
```

This will create:
- `test_products.csv` - 10,000 sample products
- `test_images/` - 100 sample images

### Test with Large Datasets
The system is designed to handle:
- CSV files with 10,000+ rows
- Image uploads up to 10MB
- Multiple concurrent uploads
- Resume functionality for interrupted uploads

## Database Schema

### Products Table
- `id` - Primary key
- `sku` - Unique product identifier
- `name` - Product name
- `price` - Product price
- `quantity` - Stock quantity
- `description` - Product description
- `category` - Product category
- `brand` - Product brand
- `attributes` - JSON attributes
- `is_active` - Active status
- `primary_image_id` - Reference to primary image

### Uploads Table
- `id` - Primary key
- `upload_id` - Unique upload session ID
- `original_filename` - Original file name
- `file_path` - Storage path
- `mime_type` - File MIME type
- `file_size` - File size in bytes
- `checksum` - MD5 checksum
- `total_chunks` - Total number of chunks
- `uploaded_chunks` - Number of uploaded chunks
- `chunk_checksums` - JSON array of chunk checksums
- `status` - Upload status (pending, uploading, completed, failed)

### Images Table
- `id` - Primary key
- `upload_id` - Reference to upload
- `product_id` - Reference to product (nullable)
- `filename` - Image filename
- `file_path` - Storage path
- `mime_type` - Image MIME type
- `file_size` - File size in bytes
- `width` - Image width
- `height` - Image height
- `variant` - Image variant (original, thumbnail, medium, large)
- `is_primary` - Primary image flag

## Requirements

- PHP 7.3+
- Laravel 7.x
- MySQL 5.7+
- GD extension for image processing
- Composer

## Dependencies

- `league/csv` - CSV processing
- `intervention/image` - Image manipulation
- Laravel Framework

## Performance Considerations

- **Batch Processing**: CSV imports are processed in batches of 100 records
- **Chunked Uploads**: Large files are uploaded in 1MB chunks
- **Database Indexing**: Proper indexes on frequently queried columns
- **Storage Optimization**: Images are stored with optimized compression
- **Memory Management**: Efficient memory usage for large file processing

## Security Features

- **File Validation**: Strict file type and size validation
- **Checksum Verification**: MD5 checksum validation for data integrity
- **SQL Injection Protection**: Laravel's built-in protection
- **XSS Protection**: Input sanitization and output escaping
- **CSRF Protection**: Laravel's CSRF middleware

## Error Handling

- **Graceful Degradation**: System continues processing even with invalid rows
- **Detailed Error Reporting**: Comprehensive error messages and logging
- **Rollback Capability**: Failed operations can be rolled back
- **Retry Mechanism**: Upload chunks can be retried on failure

## Monitoring

- **Progress Tracking**: Real-time upload progress
- **Status Monitoring**: Upload status tracking
- **Error Logging**: Comprehensive error logging
- **Performance Metrics**: Import and upload statistics

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).