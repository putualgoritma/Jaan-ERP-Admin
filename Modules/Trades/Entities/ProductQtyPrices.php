<?php

namespace Modules\Trades\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductQtyPrices extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'price',
        'qty',
    ];

    public function scopeFilterDelete($query, $request)
    {
        //if id
        if ($request->id != "") {
            $query->where('id', $request->id);
        }
        //if product_id
        if ($request->product_id != "") {
            $query->where('product_id', $request->product_id);
        }
        return $query;
    }

    public function scopeFilterInput($query, $request)
    {
        //if keyword
        if ($request->keyword != "") {
            $keyword = $request->keyword;
            // $query->where(function ($qry) use ($keyword) {
            //     $qry->where('unit.name', 'LIKE', '%' . $keyword . '%');
            // });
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
            $query->orderBy('warehouses.' . $request->order_by, $order_by_dir);
        }
        return $query;
    }

    protected static function newFactory()
    {
        return \Modules\Trades\Database\factories\ProductQtyPricesFactory::new();
    }
}
