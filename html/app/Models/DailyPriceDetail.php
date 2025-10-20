<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyPriceDetail extends Model
{
    protected $table = 'daily_price_details';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $primaryKey = ['stock_id', 'date'];

    public $timestamps = false;

    protected $fillable = [
        'stock_id',
        'date',
        'open_price',
        'close_price',
        'high_price',
        'low_price',
        'price_diff',
        'volume',
        'trade_count',
        'amount',
    ];

    protected $casts = [
        'date' => 'date',
        'open_price' => 'decimal:2',
        'close_price' => 'decimal:2',
        'high_price' => 'decimal:2',
        'low_price' => 'decimal:2',
        'price_diff' => 'decimal:2',
    ];

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id', 'id');
    }
}
