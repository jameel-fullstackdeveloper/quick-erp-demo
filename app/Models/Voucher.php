<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'voucher_type', 'date', 'reference_number', 'total_amount', 'description', 'status', 'created_by','updated_by','company_id','financial_year_id','image_path'
    ];

    public function voucherDetails()
    {
        return $this->hasMany(VoucherDetail::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }


}
