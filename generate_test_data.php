<?php

/**
 * Test Data Generator
 * Generates large CSV files and sample images for testing
 */

require_once 'vendor/autoload.php';

// Generate CSV data
function generateCsvData($count = 10000) {
    $categories = ['Electronics', 'Clothing', 'Books', 'Home & Garden', 'Sports', 'Toys', 'Automotive', 'Health & Beauty'];
    $brands = ['Apple', 'Samsung', 'Nike', 'Adidas', 'Sony', 'Microsoft', 'Google', 'Amazon', 'Tesla', 'Toyota'];
    
    $csv = "sku,name,price,description,quantity,category,brand,attributes\n";
    
    for ($i = 1; $i <= $count; $i++) {
        $sku = 'SKU' . str_pad($i, 6, '0', STR_PAD_LEFT);
        $name = 'Product ' . $i . ' - ' . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 5);
        $price = number_format(rand(100, 9999) / 100, 2);
        $quantity = rand(0, 1000);
        $description = 'This is a detailed description for product ' . $i . ' with various features and specifications.';
        $category = $categories[array_rand($categories)];
        $brand = $brands[array_rand($brands)];
        $attributes = json_encode([
            'color' => ['Red', 'Blue', 'Green', 'Black', 'White'][array_rand(['Red', 'Blue', 'Green', 'Black', 'White'])],
            'size' => ['S', 'M', 'L', 'XL', 'XXL'][array_rand(['S', 'M', 'L', 'XL', 'XXL'])],
            'weight' => rand(100, 5000) . 'g'
        ]);
        
        $csv .= "$sku,\"$name\",$price,\"$description\",$quantity,$category,$brand,\"$attributes\"\n";
    }
    
    return $csv;
}

// Generate sample images using GD
function generateSampleImages($count = 100) {
    $colors = [
        [255, 0, 0],    // Red
        [0, 255, 0],    // Green
        [0, 0, 255],    // Blue
        [255, 255, 0],  // Yellow
        [255, 0, 255],  // Magenta
        [0, 255, 255],  // Cyan
        [255, 128, 0],  // Orange
        [128, 0, 255],  // Purple
    ];
    
    $imagesDir = 'test_images';
    if (!is_dir($imagesDir)) {
        mkdir($imagesDir, 0755, true);
    }
    
    for ($i = 1; $i <= $count; $i++) {
        $width = rand(400, 1200);
        $height = rand(400, 1200);
        
        $image = imagecreatetruecolor($width, $height);
        $bgColor = $colors[array_rand($colors)];
        $background = imagecolorallocate($image, $bgColor[0], $bgColor[1], $bgColor[2]);
        imagefill($image, 0, 0, $background);
        
        // Add some random shapes
        $shapeColor = imagecolorallocate($image, 255, 255, 255);
        for ($j = 0; $j < 5; $j++) {
            $x = rand(0, $width);
            $y = rand(0, $height);
            $size = rand(20, 100);
            
            if (rand(0, 1)) {
                imagefilledellipse($image, $x, $y, $size, $size, $shapeColor);
            } else {
                imagefilledrectangle($image, $x, $y, $x + $size, $y + $size, $shapeColor);
            }
        }
        
        // Add text
        $text = "Sample Image $i";
        $textColor = imagecolorallocate($image, 0, 0, 0);
        imagestring($image, 5, 50, 50, $text, $textColor);
        
        $filename = "sample_image_$i.jpg";
        imagejpeg($image, "$imagesDir/$filename", 90);
        imagedestroy($image);
        
        echo "Generated: $filename\n";
    }
}

// Main execution
echo "Generating test data...\n";

// Generate CSV file
echo "Generating CSV data (10,000 products)...\n";
$csvData = generateCsvData(10000);
file_put_contents('test_products.csv', $csvData);
echo "CSV file generated: test_products.csv\n";

// Generate sample images
echo "Generating sample images (100 images)...\n";
generateSampleImages(100);
echo "Sample images generated in test_images/ directory\n";

echo "\nTest data generation completed!\n";
echo "Files created:\n";
echo "- test_products.csv (10,000 products)\n";
echo "- test_images/ (100 sample images)\n";
echo "\nYou can now test the system with these files.\n";
