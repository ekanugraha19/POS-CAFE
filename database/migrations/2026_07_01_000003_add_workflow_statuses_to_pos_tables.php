<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('pos_transactions',function(Blueprint $t):void{$t->string('payment_status',20)->default('UNPAID')->after('status');$t->string('kitchen_status',20)->default('NEW')->after('payment_status');$t->index(['payment_status','kitchen_status']);});
  Schema::table('pos_transaction_items',function(Blueprint $t):void{$t->string('kitchen_status',20)->default('NEW')->after('note');$t->index('kitchen_status');});
  DB::table('pos_transactions')->where('status','SAVED')->update(['status'=>'OPEN','payment_status'=>'UNPAID','kitchen_status'=>'NEW']);
  DB::table('pos_transactions')->where('status','PAID')->update(['payment_status'=>'PAID','kitchen_status'=>'NEW']);
  DB::table('pos_transactions')->whereIn('status',['VOID','REFUNDED'])->update(['payment_status'=>'VOID','kitchen_status'=>'CANCELLED']);
 }
 public function down(): void { Schema::table('pos_transaction_items',fn(Blueprint $t)=>$t->dropColumn('kitchen_status'));Schema::table('pos_transactions',fn(Blueprint $t)=>$t->dropColumn(['payment_status','kitchen_status'])); }
};
