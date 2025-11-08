<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\products\BaseModel;

class PaymentMethod extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'method',
        'receipt_image',
        'receipt_image_type', // إضافة نوع الصورة
        'status'
    ];

    // Accessor: لإرجاع الصورة بصيغة base64 كاملة
    public function getReceiptImageAttribute($value)
    {
        if ($value) {
            $imageType = $this->attributes['receipt_image_type'] ?? 'jpeg';
            return 'data:image/' . $imageType . ';base64,' . $value;
        }
        return null;
    }

    // Mutator: لحفظ الصورة كـ base64 فقط (بدون الـ prefix)
    public function setReceiptImageAttribute($value)
    {
        // لو الصورة جاية من file upload
        if ($value instanceof \Illuminate\Http\UploadedFile) {
            $this->attributes['receipt_image'] = base64_encode(file_get_contents($value->getRealPath()));
            $this->attributes['receipt_image_type'] = $value->getClientOriginalExtension();
        }
        // لو الصورة جاية كـ base64 string مع prefix
        elseif (is_string($value) && str_starts_with($value, 'data:image')) {
            // استخراج نوع الصورة والـ base64
            preg_match('/data:image\/(\w+);base64,(.*)/', $value, $matches);
            if (count($matches) === 3) {
                $this->attributes['receipt_image_type'] = $matches[1];
                $this->attributes['receipt_image'] = $matches[2];
            }
        }
        // لو الصورة جاية كـ base64 عادي
        else {
            $this->attributes['receipt_image'] = $value;
        }
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
