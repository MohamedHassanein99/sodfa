<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\user\PaymentMethod;
use Illuminate\Http\Response;

class ReceiptImageController extends Controller
{
    public function show($id)
    {
        // جلب الصورة من قاعدة البيانات
        $receipt = PaymentMethod::findOrFail($id);

        $base64String = $receipt->receipt_image;

        // استخراج نوع الصورة من base64 إن وجد
        if (preg_match('/^data:image\/(\w+);base64,/', $base64String, $matches)) {
            $base64String = substr($base64String, strpos($base64String, ',') + 1);
            $imageType = $matches[1];
        } else {
            $imageType = $receipt->receipt_image_type ?? 'jpeg';
        }

        $imageData = base64_decode($base64String);

        if ($imageData === false) {
            return response()->json(['message' => 'Invalid image data'], 400);
        }

        // إرجاع الصورة بالـ Content-Type المناسب
        return response($imageData, 200)
            ->header('Content-Type', 'image/' . $imageType)
            ->header('Cache-Control', 'private, max-age=0, no-store, must-revalidate');
    }
}
