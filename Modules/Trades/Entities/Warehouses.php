<?php

namespace Modules\Trades\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Warehouses extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address'
    ];

    public function scopeFilterInput($query, $request)
    {
        //if keyword
        if ($request->keyword != "") {
            $keyword = $request->keyword;
            $query->where(function ($qry) use ($keyword) {
                $qry->where('warehouses.name', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('warehouses.address', 'LIKE', '%' . $keyword . '%');
            });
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

    public function Transactions()
    {
        return $this->belongsToMany(Warehouses::class, 'transaction_product', 'warehouse_id', 'transaction_id')->withPivot('product_id', 'price', 'qty', 'sub_total', 'type', 'warehouse_id');;
    }

    protected static function newFactory()
    {
        return \Modules\Trades\Database\factories\WarehousesFactory::new();
    }
}
