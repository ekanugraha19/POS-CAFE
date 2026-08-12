<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class PosTransaction extends Model {
    protected $fillable = ['invoice_number','cashier_shift_id','user_id','cafe_table_id','order_type','subtotal','discount','tax','service_charge','grand_total','paid_total','change_amount','status','payment_status','kitchen_status','void_reason','paid_at'];
    protected function casts(): array { return ['paid_at'=>'datetime','subtotal'=>'decimal:2','discount'=>'decimal:2','tax'=>'decimal:2','service_charge'=>'decimal:2','grand_total'=>'decimal:2','paid_total'=>'decimal:2','change_amount'=>'decimal:2']; }
    public function shift(): BelongsTo { return $this->belongsTo(CashierShift::class, 'cashier_shift_id'); }
    public function cashier(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function table(): BelongsTo { return $this->belongsTo(CafeTable::class, 'cafe_table_id'); }
    public function items(): HasMany { return $this->hasMany(PosTransactionItem::class); }
    public function payments(): HasMany { return $this->hasMany(PosTransactionPayment::class); }
    public function voidLogs(): HasMany { return $this->hasMany(PosVoidLog::class); }
}
