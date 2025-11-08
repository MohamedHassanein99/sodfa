<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\admin\ProductResource;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Requests\UpdateProductRequest;
use Illuminate\Http\Request;
use App\Models\products\Product;
use App\Models\products\OrderItem;
use App\Models\products\Color;
use App\Models\products\ProductColorImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;



class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query();

        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->has('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->has('sort_by')) {
            switch ($request->sort_by) {
                case 'name':
                    $query->orderBy('name', 'asc');
                    break;
                case 'price':
                    $query->orderBy('price', 'asc');
                    break;
                case 'created_at':
                    $query->orderBy('created_at', 'desc');
                    break;
                case 'sales':
                    $query->withSum('order_items', 'quantity')
                        ->orderBy('order_items_sum_quantity', 'desc');
                    break;
            }
        }

        $products = $query->paginate(12);

        $stats = [
            'totalProducts' => Product::count(),
            'totalFeaturedProduct' => Product::where('is_featured', true)->count(),
            'watchProductCount' => Product::where('category_id', 1)->count(),
            'accessoryProductsCount' => Product::where('category_id', 2)->count(),
        ];

        return response()->json([
            'stats' => $stats,
            'products' => ProductResource::collection($products),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'last_page' => $products->lastPage(),
            ],
        ]);
    }

    public function store(ProductRequest $request)
    {
        DB::beginTransaction();
        try {
            $product = Product::create($request->validated());

            if (!$request->has('colors') || count($request->colors) < 1) {
                return response()->json([
                    'message' => 'Colors are required',
                ], 422);
            }

            foreach ($request->colors as $colorData) {
                if (!isset($colorData['images']) || count($colorData['images']) < 1) {
                    return response()->json([
                        'message' => "Color ID {$colorData['color_id']} must have at least one image",
                    ], 422);
                }
            }

            foreach ($request->colors as $colorData) {
                foreach ($colorData['images'] as $image) {
                    // الصورة هتيجي كـ base64 أو UploadedFile
                    // الـ Model Mutator هيتعامل معاها تلقائي
                    ProductColorImage::create([
                        'product_id' => $product->id,
                        'color_id'   => $colorData['color_id'],
                        'image'      => $image, // base64 string أو file
                    ]);
                }
            }

            DB::commit();

            $product->load(['productColorImages.color']);

            return response()->json([
                'message' => 'Product created successfully',
                'product' => new ProductResource($product),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create product',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function show($id)
    {
        $product = Product::with(['productColorImages.color'])->findOrFail($id);
        return new ProductResource($product);
    }

    public function update(UpdateProductRequest $request, $id)
    {
        DB::beginTransaction();
        try {
            $product = Product::findOrFail($id);

            // تحديث بيانات المنتج الأساسية
            $product->update([
                'name' => $request->name,
                'category_id' => $request->category_id,
                'description' => $request->description,
                'product_advantage' => $request->product_advantage ?? $product->product_advantage,
                'price' => $request->price,
                'is_featured' => $request->is_featured ?? false,
            ]);

            // جمع الـ color_ids اللي جايين من الـ request
            $requestColorIds = collect($request->colors)->pluck('color_id')->toArray();

            // حذف الألوان والصور اللي مش موجودة في الـ request
            ProductColorImage::where('product_id', $product->id)
                ->whereNotIn('color_id', $requestColorIds)
                ->delete();

            // معالجة كل لون
            foreach ($request->colors as $colorData) {
                $colorId = $colorData['color_id'];

                // 1️⃣ جمع IDs الصور القديمة اللي المفروض تفضل
                $existingImageIds = [];
                if (isset($colorData['existing_images']) && is_array($colorData['existing_images'])) {
                    foreach ($colorData['existing_images'] as $imageUrl) {
                        // استخراج الـ ID من الـ URL
                        // مثال: http://domain.com/api/product-images/123 → 123
                        preg_match('/\/products?\/images\/(\d+)/', $imageUrl, $matches);
                        if (isset($matches[1])) {
                            $existingImageIds[] = (int)$matches[1];
                        }
                    }
                }

                // 2️⃣ حذف الصور القديمة اللي مش موجودة في الـ request
                ProductColorImage::where('product_id', $product->id)
                    ->where('color_id', $colorId)
                    ->whereNotIn('id', $existingImageIds)
                    ->delete();

                // 3️⃣ إضافة الصور الجديدة (Files)
                if (isset($colorData['new_images']) && is_array($colorData['new_images'])) {
                    foreach ($colorData['new_images'] as $file) {
                        if ($file instanceof \Illuminate\Http\UploadedFile) {
                            ProductColorImage::create([
                                'product_id' => $product->id,
                                'color_id'   => $colorId,
                                'image'      => $file, // الـ Model Mutator هيحوله base64 تلقائي
                            ]);
                        }
                    }
                }
            }

            DB::commit();

            $product->load(['productColorImages.color']);

            return response()->json([
                'message' => 'Product updated successfully',
                'product' => new ProductResource($product),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to update product',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $product = Product::findOrFail($id);

            // مش محتاج تمسح الصور من Storage لأنها دلوقتي في الداتا بيز
            // الصور هتتمسح تلقائي لما تمسح الـ productColorImages

            $product->productColorImages()->delete();

            $product->delete();

            DB::commit();

            return response()->json([
                'message' => 'Product deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to delete product',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
