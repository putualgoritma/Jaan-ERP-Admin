<?php

namespace Modules\Trades\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductUnits extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'product_id',
        'qty',
        'price'
    ];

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
        return \Modules\Trades\Database\factories\ProductUnitsFactory::new();
    }
}
