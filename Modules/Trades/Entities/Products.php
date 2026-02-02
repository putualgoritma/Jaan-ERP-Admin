<?php

namespace Modules\Trades\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Products extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'unit_id',
        'code',
        'cogs',
        'type'
    ];

    public function units()
    {
        return $this->hasOne(Units::class, 'id', 'unit_id');
    }

    public function productUnits()
    {
        return $this->hasMany(ProductUnits::class, 'product_id', 'id');
    }

    public function productQtyPrices()
    {
        return $this->hasMany(ProductQtyPrices::class, 'product_id', 'id');
    }

    public function product_materials()
    {
        return $this->belongsToMany(Products::class, 'product_materials', 'parent_id', 'child_id')->withPivot('qty');
    }

    public function transaction_product_material()
    {
        return $this->belongsTo(TransactionProduct::class, 'id', 'product_id')->select('id','product_id','transaction_id');
    }

    public function scopeFilterInput($query, $request)
    {
        //if keyword
        if ($request->keyword != "") {
            $keyword = $request->keyword;
            $query->where(function ($qry) use ($keyword) {
                $qry->where('products.name', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('products.price', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('products.code', 'LIKE', '%' . $keyword . '%');
            });
        }
        //if range price
        if ($request->price_start != "" && $request->price_end != "") {
            $query->whereBetween('products.price', [$request->price_start, $request->price_end]);
        }

        //if warehouse
        if ($request->warehouse_id != "") {
            $query->where('product_inventories.warehouse_id', $request->warehouse_id);
        }

        //if type
        if ($request->type != "") {
            $query->where('products.type', $request->type);
        }

        return $query;
    }

    public function scopeSetOrderBy($query, $request)
    {
        //if parent
        if (isset($request->order_by)) {
            if (!isset($request->order_by_dir)) {
                $order_by_dir = 'ASC';
            } else {
                $order_by_dir = $request->order_by_dir;
            }
            $query->orderBy('products.' . $request->order_by, $order_by_dir);
        }
        return $query;
    }


    protected static function newFactory()
    {
        return \Modules\Trades\Database\factories\ProductsFactory::new();
    }
}
