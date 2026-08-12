<?php
namespace App\Http\Controllers;
use App\Models\PosTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
class PosTransactionController extends Controller {
 public function index(Request $r): View {
  $v=$r->validate(['date'=>['nullable','date'],'cashier_id'=>['nullable','exists:users,id'],'status'=>['nullable',Rule::in(['OPEN','PAID','VOID','REFUNDED'])],'payment_status'=>['nullable',Rule::in(['UNPAID','PAID','VOID'])],'order_type'=>['nullable',Rule::in(['DINE_IN','TAKEAWAY','DELIVERY'])]]);
  $q=PosTransaction::with(['cashier','table','payments'])->withCount('items')->latest();
  if($r->user()->role==='kasir')$q->where('user_id',$r->user()->id);
  foreach(['user_id'=>'cashier_id','status'=>'status','payment_status'=>'payment_status','order_type'=>'order_type'] as $column=>$filter)if($v[$filter]??null)$q->where($column,$v[$filter]);
  if($v['date']??null)$q->whereDate('created_at',$v['date']);
  return view('pos.transactions.index',['transactions'=>$q->paginate(20)->withQueryString(),'cashiers'=>User::whereIn('role',['admin','kasir'])->orderBy('name')->get(),'filters'=>$v]);
 }
 public function show(PosTransaction $transaction,Request $r): View { if($r->user()->role==='kasir'&&$transaction->user_id!==$r->user()->id)abort(403);return view('pos.transactions.show',['transaction'=>$transaction->load('cashier','shift','table','items','payments','voidLogs.user')]); }
}
