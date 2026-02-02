<?php

namespace Modules\Payreceivable\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Accounting\Entities\Account;
use Modules\Accounting\Entities\Ledger;

class PayreceivableTransaction extends Model
{
    use HasFactory;

    protected $table = 'payreceivable_transaction';

    protected $fillable = [
        'code',
        'title',
        'memo',
        'register',
        'amount',
        'type',
        'status',
        'payreceivable_id',
        'account_id',
        'ledger_id',
        'login_id',
    ];

    public function payreceivable()
    {
        return $this->belongsTo(Payreceivable::class, 'payreceivable_id')->select('*')->with('user');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id')->select('*');
    }

    public function ledger()
    {
        return $this->belongsTo(Ledger::class, 'ledger_id')->select('*');
    }

    public function scopeFilterDelete($query, $request)
    {
        //if id
        if ($request->id != "") {
            $query->where('id', $request->id);
        }
        //if payreceivable_id
        if ($request->payreceivable_id != "") {
            $query->where('payreceivable_id', $request->payreceivable_id);
        }
        return $query;
    }

    public function scopeFilterInput($query, $request)
    {
        //if keyword
        if ($request->keyword != "") {
            $keyword = $request->keyword;
            $query->where(function ($qry) use ($keyword) {
                $qry->where('payreceivable_transaction.code', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('payreceivable_transaction.title', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('payreceivable_transaction.memo', 'LIKE', '%'.$keyword.'%');
            });
        }
        //if payreceivable_id 
        if ($request->payreceivable_id != "") {
            $query->where('payreceivable_transaction.payreceivable_id', $request->payreceivable_id);
        }
        //if account_id 
        if ($request->account_id != "") {
            $query->where('payreceivable_transaction.account_id', $request->account_id);
        }
        //if register
        if ($request->register_start != "") {
            $query->whereBetween(DB::raw('DATE(payreceivable_transaction.register)'), [$request->register_start, $request->register_end]);
        }
        //if type
        if ($request->type != "") {
            $query->where('payreceivable_transaction.type', $request->type);
        }
        //if status
        if ($request->status != "") {
            $query->where('payreceivable_transaction.status', $request->status);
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
            $query->orderBy('payreceivable_transaction.'.$request->order_by, $order_by_dir);
        }
        return $query;
    }
}
