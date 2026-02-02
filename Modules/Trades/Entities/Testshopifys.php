<?php

namespace Modules\Trades\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Testshopifys extends Model
{
    protected $table = 'testshopifys';
    
    use HasFactory;

    protected $fillable = [
        'query'
    ];
}
