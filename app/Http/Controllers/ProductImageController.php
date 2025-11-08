<?php

namespace App\Http\Controllers;

use App\Models\products\ProductColorImage;
use Illuminate\Http\Request;

class ProductImageController extends Controller
{
    public function show($id)
    {
        // جلب الصورة من قاعدة البيانات
        $image = ProductColorImage::findOrFail($id);

        // إزالة البادئة لو موجودة
        $base64String = $image->image;

        if (preg_match('/^data:image\/(\w+);base64,/', $base64String, $matches)) {
            $base64String = substr($base64String, strpos($base64String, ',') + 1);
            $imageType = $matches[1];
        } else {
            $imageType = 'jpeg';
        }

        // فك التشفير
        $imageData = base64_decode($base64String);

        // التأكد من نجاح فك التشفير
        if ($imageData === false) {
            return response()->json(['error' => 'Invalid image data'], 400);
        }

        // إرجاع الصورة
        return response($imageData, 200)
            ->header('Content-Type', 'image/' . $imageType)
            ->header('Cache-Control', 'public, max-age=31536000')
            ->header('Expires', gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
    }
}
