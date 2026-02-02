<?php

namespace Modules\Trades\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\User\Entities\User;

class Refillcontainers extends Model
{
    protected $table = 'refillcontainers';

    protected $fillable = [
        'user_id',
        'product_id',
        'transaction_id',
        'amount',
        'model',
        'type',
        'description',
        'register',
    ];

    public function products()
    {
        return $this->hasMany(Products::class, 'id', 'product_id')->with('units');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'id', 'user_id')->with('contact');
    }

    public function transactions()
    {
        return $this->hasMany(Transactions::class, 'id', 'transaction_id');
    }

    public function scopeFilterInput($query, $request)
    {
        //if keyword
        if ($request->keyword != "") {
            $keyword = $request->keyword;
            $query->where(function ($qry) use ($keyword) {
                $qry->where('description', 'LIKE', '%' . $keyword . '%');
            });
        }
        //if range date
        if ($request->date_start != "" && $request->date_end != "") {
            $query->whereBetween('register', [$request->date_start, $request->date_end]);
        }

        //if range status
        if ($request->status) {
            $query->where('status', $request->status);
        }

        //if model
        if ($request->model) {
            $query->where('model', $request->model);
        }

        //if user_id
        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        //if product_id
        if ($request->product_id) {
            $query->where('product_id', $request->product_id);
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
            $query->orderBy('' . $request->order_by, $order_by_dir);
        }
        return $query;
    } 

    public function scopeFilterDelete($query, $request)
    {
        //if id
        if ($request->id != "") {
            $query->where('id', $request->id);
        }
        //if transaction_id
        if ($request->transaction_id != "") {
            $query->where('transaction_id', $request->transaction_id);
        }
        return $query;
    }
}
