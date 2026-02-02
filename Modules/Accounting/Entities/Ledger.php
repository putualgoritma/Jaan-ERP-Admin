<?php

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use DB;

class Ledger extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'user_id',
        'register',
        'title',
        'memo',
        'status',
        'login_id',
        'code',
    ];

    protected static function newFactory()
    {
        return \Modules\Accounting\Database\factories\LedgerFactory::new ();
    }

    public function accounts()
    {
        return $this->belongsToMany(Account::class, 'ledger_account', 'ledger_id', 'account_id')->withPivot([
            'type',
            'amount'
        ]);
    }

    public function scopeFilterInput($query, $request)
    {
        //if id
        if ($request->id != "") {
            $query->where('ledgers.id', $request->id);
        }        
        //if keyword
        if ($request->keyword != "") {
            $keyword = $request->keyword;
            $query->where(function ($qry) use ($keyword) {
                $qry->where('ledgers.code', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('ledgers.memo', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('ledgers.title', 'LIKE', '%' . $keyword . '%');
            });
        }
        //if register
        if ($request->register_start != "") {
            $query->whereBetween(DB::raw('DATE(ledgers.register)'), [$request->register_start, $request->register_end]);
        }
        //if status
        if ($request->status != "") {
            $query->where('ledgers.status', $request->status);
        }
        //if account_id
        if ($request->account_id != "") {
            $query->where('ledger_account.account_id', $request->account_id);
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
            $query->orderBy('ledgers.'.$request->order_by, $order_by_dir);
        }
        return $query;
    }
}
