<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class CashierShift extends Model {
    protected $fillable = ['user_id','opening_cash','opening_time','closing_time','expected_cash','actual_cash','cash_difference','cash_expense','status','opening_note','closing_note'];
    protected function casts(): array { return ['opening_time'=>'datetime','closing_time'=>'datetime','opening_cash'=>'decimal:2','expected_cash'=>'decimal:2','actual_cash'=>'decimal:2','cash_difference'=>'decimal:2']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function transactions(): HasMany { return $this->hasMany(PosTransaction::class); }
}
