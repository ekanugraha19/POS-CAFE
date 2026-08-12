<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PosVoidLog extends Model { protected $fillable = ['pos_transaction_id','user_id','action','amount','is_cash','reason']; protected function casts(): array { return ['is_cash'=>'boolean','amount'=>'decimal:2']; } public function user(): BelongsTo { return $this->belongsTo(User::class); } public function transaction(): BelongsTo { return $this->belongsTo(PosTransaction::class, 'pos_transaction_id'); } }
