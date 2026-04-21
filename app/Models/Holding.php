<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holding extends Model
{
    protected $fillable = ['symbol', 'coin_name','coin_id', 'amount', 'buy_price'];
}