<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PosTransactionPayment extends Model { protected $fillable = ['payment_method','amount','reference_number','change_amount']; }
