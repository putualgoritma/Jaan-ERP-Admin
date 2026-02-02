<?php

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use DB;

class Account extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'type',
        'postable',
    ];
    
    protected static function newFactory()
    {
        return \Modules\Accounting\Database\factories\AccountFactory::new();
    }

    public function scopeFilterInput($query, $request)
    {
        //if id
        if ($request->id != "") {
            $query->where('accounts.id', $request->id);
        }
        //if parent
        if ($request->parent_id != "") {
            $query->where('accounts.parent_id', $request->parent_id);
        }
        //if postable
        if ($request->postable != "") {
            $query->where('accounts.postable', $request->postable);
        }
        //if keyword
        if ($request->keyword != "") {
            $keyword = $request->keyword;
            $query->where(function ($qry) use ($keyword) {
                $qry->where('accounts.code', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('accounts.name', 'LIKE', '%'.$keyword.'%');
            });
        }
        //if register
        if ($request->register_start != "") {
            $query->whereBetween(DB::raw('DATE(accounts.created_at)'), [$request->register_start, $request->register_end]);
        }
        //if status
        if ($request->status != "") {
            $query->where('accounts.status', $request->status);
        }
        //if type
        if ($request->type != "") {
            $query->where('accounts.type', $request->type);
        }
        //if ledger register
        if ($request->ledger_register_start != "") {
            $query->whereBetween(DB::raw('DATE(ledgers.register)'), [$request->ledger_register_start, $request->ledger_register_end]);
        }
        //if ledger status
        if ($request->ledger_status != "") {
            $query->where('ledgers.status', $request->ledger_status);
        }
        return $query;
    }

    public function scopeSetOrderBy($query, $request)
    {
        //if parent
        if (isset($request->order_by)) {
            if(!isset($request->order_by_dir)){
                $order_by_dir = 'ASC';
            }else{
                $order_by_dir = $request->order_by_dir;
            }
            $query->orderBy($request->order_by, $order_by_dir);
        }
        return $query;
    }

    public function scopeSetOrderByLedger($query, $request)
    {
        //if parent
        if (isset($request->order_by)) {
            if(!isset($request->order_by_dir)){
                $order_by_dir = 'ASC';
            }else{
                $order_by_dir = $request->order_by_dir;
            }
            $query->orderBy('ledgers.'.$request->order_by, $order_by_dir);
        }
        return $query;
    }
}
