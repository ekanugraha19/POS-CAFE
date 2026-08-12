<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PosTransactionItem extends Model { protected $fillable = ['menu_id','product_name','qty','price','discount','subtotal','note','kitchen_status']; public function posTransaction(): BelongsTo { return $this->belongsTo(PosTransaction::class); } }
