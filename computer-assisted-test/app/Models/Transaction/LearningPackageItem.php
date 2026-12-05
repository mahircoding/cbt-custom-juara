<?php

namespace App\Models\Transaction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LearningPackageItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'learning_package_id',
        'item_type',
        'item_id',
    ];

    public function learningPackage()
    {
        return $this->belongsTo(LearningPackage::class, 'learning_package_id');
    }

    public function item()
    {
        return $this->morphTo(null, 'item_type', 'item_id');
    }
}
