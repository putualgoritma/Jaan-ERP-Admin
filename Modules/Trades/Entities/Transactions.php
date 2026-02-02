<?php

namespace Modules\Trades\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\User\Entities\User;
//use Modules\Trades\Entities\TransactionProduct;

class Transactions extends Model
{
    use HasFactory;

    protected $fillable = [
        'register',
        'type',
        'status',
        // 'supplier_id'
        'user_id',
        'parent_id',
        'code',
        'payment',
        'payreceivable_id',
        'ledger_id'
    ];

    public function scopeFilterInput($query, $request)
    {
        //if keyword
        if ($request->keyword != "") {
            $keyword = $request->keyword;
            $query->where(function ($qry) use ($keyword) {
                $qry->where('transactions.status', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('transactions.register', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('transactions.code', 'LIKE', '%' . $keyword . '%');
            });
        }
        //if range date
        if ($request->date_start != "" && $request->date_end != "") {
            $query->whereBetween('transactions.register', [$request->date_start, $request->date_end]);
        }

        //if range date
        if ($request->status) {
            $query->where('transactions.status', $request->status);
        }

        //if type
        if ($request->type) {
            $query->where('transactions.type', $request->type);
        }

        //if user_id
        if ($request->user_id) {
            $query->where('transactions.user_id', $request->user_id);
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
            $query->orderBy('transactions.' . $request->order_by, $order_by_dir);
        }
        return $query;
    }    

    public function transaction_product()
    {
        return $this->belongsToMany(Products::class, 'transaction_product', 'transaction_id', 'product_id')->with('units')->withPivot('price', 'unit', 'qty', 'sub_total', 'cogs', 'refill', 'out', 'in', 'reject')->with('transaction_product_material.materials');
    }

    public function product_inventories()
    {
        return $this->belongsToMany(Products::class, 'product_inventories', 'transaction_id', 'product_id')->with('units')->withPivot('qty', 'type', 'warehouse_id');
    }

    public function warehouses()
    {
        return $this->belongsToMany(Warehouses::class, 'product_inventories', 'transaction_id', 'warehouse_id')->withPivot('qty', 'type', 'warehouse_id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'id', 'user_id')->with('contact');
    }

    public function suppliers()
    {
        return $this->hasOne(Supplier::class);
    }

    public function parents()
    {
        return $this->hasMany(Transactions::class, 'id', 'parent_id');
    }

    protected static function newFactory()
    {
        return \Modules\Trades\Database\factories\TransactionsFactory::new();
    }
}
