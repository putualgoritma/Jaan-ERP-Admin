<?php

namespace Modules\Trades\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionProduct extends Model
{
    use HasFactory;

    protected $table = 'transaction_product';

    protected $fillable = [
        'product_id',
        'transaction_id',
        'price',
        'unit',
        'qty',
        'sub_total',
        'cogs',
        'refill',
        'out',
        'in',
        'reject',
    ];

    public function products()
    {
        return $this->hasMany(Products::class, 'id', 'product_id')->with('units');
    }

    public function materials()
    {
        return $this->belongsToMany(Products::class, 'transaction_product_material', 'transaction_product_id', 'product_id')->with('units')->withPivot('qty', 'qty_init');
    }

    protected static function newFactory()
    {
        return \Modules\Trades\Database\factories\ProductMaterialsFactory::new ();
    }
}
