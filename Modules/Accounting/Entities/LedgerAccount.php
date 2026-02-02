<?php

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LedgerAccount extends Model
{
    use HasFactory;

    protected $table = 'ledger_account';

    protected $fillable = [
        'type',
        'amount',
        'ledger_id',
        'account_id',
    ];

    public function scopeFilterDelete($query, $request)
    {
        //if id
        if ($request->id != "") {
            $query->where('id', $request->id);
        }
        //if ledger_id
        if ($request->ledger_id != "") {
            $query->where('ledger_id', $request->ledger_id);
        }
        return $query;
    }

    public function ledgers()
    {
        return $this->belongsToMany(Ledgers::class, 'ledger_account', 'account_id', 'ledger_id');
    }
    
    protected static function newFactory()
    {
        return \Modules\Accounting\Database\factories\LedgerAccountFactory::new();
    }
}
