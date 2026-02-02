<?php

namespace Modules\Trades\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductMaterials extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'child_id',
        'qty'
    ];

    protected static function newFactory()
    {
        return \Modules\Trades\Database\factories\ProductMaterialsFactory::new();
    }
}
