<?php

namespace Modules\Capital\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Accounting\Entities\Ledger;

class Capital extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'ledger_id',
        'login_id',
        'code',
        'memo',
        'type',
        'amount',
        'register',
        'period',
        'status',
        'model',
    ];

   protected static function newFactory()
    {
        return \Modules\Capital\Database\factories\CapitalFactory::new();
    }

    public function ledger()
    {
        return $this->belongsTo(Ledger::class, 'ledger_id')->select('*')->with('accounts');
    }

    public function scopeFilterInput($query, $request)
    {
        //if keyword
        if ($request->keyword != "") {
            $keyword = $request->keyword;
            $query->where(function ($qry) use ($keyword) {
                $qry->where('capitals.code', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('capitals.email', 'LIKE', '%'.$keyword.'%');
            });
        }
        //if user_id 
        if ($request->user_id != "") {
            $query->where('user_id', $request->user_id);
        }
        //if model 
        if ($request->model != "") {
            $query->where('model', $request->model);
        }
        //if register
        if ($request->register_start != "") {
            $query->whereBetween(DB::raw('DATE(capitals.register)'), [$request->register_start, $request->register_end]);
        }
        //if type
        if ($request->type != "") {
            $query->where('type', $request->type);
        }
        //if status
        if ($request->status != "") {
            $query->where('status', $request->status);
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
            $query->orderBy('capitals.'.$request->order_by, $order_by_dir);
        }
        return $query;
    }
}
