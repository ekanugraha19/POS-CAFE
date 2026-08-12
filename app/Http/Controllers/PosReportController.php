<?php
namespace App\Http\Controllers;
use App\Models\CashierShift;
use App\Models\PosTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
class PosReportController extends Controller {
    public function index(Request $r): View {
        $q=PosTransaction::query()->with('cashier','shift','payments','table')->latest();
        if($r->user()->role!=='admin') $q->where('user_id',$r->user()->id);
        $q->when($r->date_from,fn($x,$v)=>$x->whereDate('created_at','>=',$v))->when($r->date_to,fn($x,$v)=>$x->whereDate('created_at','<=',$v))->when($r->cashier_id,fn($x,$v)=>$x->where('user_id',$v))->when($r->shift_id,fn($x,$v)=>$x->where('cashier_shift_id',$v))->when($r->status,fn($x,$v)=>$x->where('status',$v))->when($r->payment_method,fn($x,$v)=>$x->whereHas('payments',fn($p)=>$p->where('payment_method',$v)));
        $transactions=$q->paginate(25)->withQueryString();
        $base=PosTransaction::query()->whereIn('id',$transactions->pluck('id'));
        $totals=['sales'=>(clone $base)->where('status','PAID')->sum('grand_total'),'void'=>(clone $base)->whereIn('status',['VOID','REFUNDED'])->sum('grand_total')];
        $cashiers=$r->user()->role==='admin'?User::whereIn('role',['admin','kasir'])->orderBy('name')->get():collect([$r->user()]);
        $shifts=CashierShift::with('user')->when($r->user()->role!=='admin',fn($x)=>$x->where('user_id',$r->user()->id))->latest()->limit(100)->get();
        return view('pos.reports',compact('transactions','totals','cashiers','shifts'));
    }
}
