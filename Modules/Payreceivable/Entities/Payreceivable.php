<?php

namespace Modules\Payreceivable\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\User\Entities\User;
use Modules\Accounting\Entities\Account;

class Payreceivable extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'register',
        'type',
        'status',
        'user_id',
        'login_id',
        'account_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id')->select('*')->with('contact');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id')->select('*');
    }

     public function scopeFilterInput($query, $request)
    {
        //if keyword
        if ($request->keyword != "") {
            $keyword = $request->keyword;
            $query->where(function ($qry) use ($keyword) {
                $qry->where('payreceivables.code', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('payreceivables.title', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('payreceivables.memo', 'LIKE', '%'.$keyword.'%');
            });
        }
        //if user_id 
        if ($request->user_id != "") {
            $query->where('payreceivables.user_id', $request->user_id);
        }
        //if register
        if ($request->register_start != "") {
            $query->whereBetween(DB::raw('DATE(payreceivables.register)'), [$request->register_start, $request->register_end]);
        }
        //if type
        if ($request->type != "") {
            $query->where('payreceivables.type', $request->type);
        }
        //if status
        if ($request->status != "") {
            $query->where('payreceivables.status', $request->status);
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
            $query->orderBy('payreceivables.'.$request->order_by, $order_by_dir);
        }
        return $query;
    }
}
