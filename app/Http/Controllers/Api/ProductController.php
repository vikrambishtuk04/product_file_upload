<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Product;
use App\Image;
use App\Services\ImageProcessingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    private $imageProcessingService;

    public function __construct(ImageProcessingService $imageProcessingService)
    {
        $this->imageProcessingService = $imageProcessingService;
    }

    /**
     * Get all products with pagination
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['primaryImage', 'images']);

        // Filter by category
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        // Filter by brand
        if ($request->has('brand')) {
            $query->where('brand', $request->brand);
        }

        // Filter by active status
        if ($request->has('active')) {
            $query->where('is_active', $request->boolean('active'));
        }

        // Search by name or SKU
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        $products = $query->paginate($request->get('per_page', 15));

        return response()->json($products);
    }

    /**
     * Get a specific product
     */
    public function show(Product $product): JsonResponse
    {
        $product->load(['images', 'primaryImage']);
        return response()->json($product);
    }

    /**
     * Create a new product
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'sku' => 'required|string|max:255|unique:products,sku',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'quantity' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:255',
            'attributes' => 'nullable|array',
            'is_active' => 'nullable|boolean'
        ]);

        $product = Product::create($request->all());

        return response()->json($product, 201);
    }

    /**
     * Update a product
     */
    public function update(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'sku' => 'sometimes|string|max:255|unique:products,sku,' . $product->id,
            'name' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric|min:0',
            'quantity' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:255',
            'attributes' => 'nullable|array',
            'is_active' => 'nullable|boolean'
        ]);

        $product->update($request->all());

        return response()->json($product);
    }

    /**
     * Delete a product
     */
    public function destroy(Product $product): JsonResponse
    {
        // Delete associated images
        foreach ($product->images as $image) {
            $this->imageProcessingService->deleteImage($image);
        }

        $product->delete();

        return response()->json(['message' => 'Product deleted successfully']);
    }

    /**
     * Set primary image for a product
     */
    public function setPrimaryImage(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'image_id' => 'required|exists:images,id'
        ]);

        $image = Image::findOrFail($request->image_id);

        // Ensure the image belongs to this product
        if ($image->product_id !== $product->id) {
            return response()->json(['error' => 'Image does not belong to this product'], 400);
        }

        // Set as primary image
        $this->imageProcessingService->linkImageToProduct($image, $product->id, true);

        return response()->json(['message' => 'Primary image updated successfully']);
    }

    /**
     * Get product images
     */
    public function images(Product $product): JsonResponse
    {
        $images = $product->images()->orderBy('is_primary', 'desc')->get();
        return response()->json($images);
    }

    /**
     * Link uploaded image to product
     */
    public function linkImage(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'upload_id' => 'required|exists:uploads,upload_id',
            'set_as_primary' => 'nullable|boolean'
        ]);

        $upload = \App\Upload::findByUploadId($request->upload_id);

        if (!$upload->isCompleted()) {
            return response()->json(['error' => 'Upload not completed'], 400);
        }

        // Get the original image from the upload
        $image = $upload->images()->where('variant', 'original')->first();

        if (!$image) {
            return response()->json(['error' => 'No image found for this upload'], 400);
        }

        // Check if this image is already linked to this product
        if ($image->product_id === $product->id) {
            return response()->json(['message' => 'Image already linked to this product']);
        }

        // Link the image to the product
        $this->imageProcessingService->linkImageToProduct(
            $image, 
            $product->id, 
            $request->boolean('set_as_primary', false)
        );

        return response()->json(['message' => 'Image linked successfully']);
    }
}
