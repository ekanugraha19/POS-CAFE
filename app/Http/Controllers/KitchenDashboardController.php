<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PosTransaction;
use App\Models\PosTransactionItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KitchenDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $makeOrders = Order::query()
            ->with('items.menu:id,name')
            ->whereIn('status', [Order::STATUS_PAID, Order::STATUS_PROCESSING])
            ->oldest('created_at')
            ->get();

        $upcomingOrders = Order::query()
            ->withCount('items')
            ->where('status', Order::STATUS_PENDING)
            ->oldest('created_at')
            ->limit(15)
            ->get();

        $posOrders = PosTransaction::query()->with(['items'=>fn($q)=>$q->whereNotIn('kitchen_status',['SERVED','CANCELLED']),'table'])
            ->whereNotIn('status',['VOID','REFUNDED'])->whereHas('items',fn($q)=>$q->whereNotIn('kitchen_status',['SERVED','CANCELLED']))
            ->oldest()->get();

        return view('kitchen.index', [
            'makeOrders' => $makeOrders,
            'upcomingOrders' => $upcomingOrders,
            'posOrders' => $posOrders,
            'stats' => [
                'paid' => $makeOrders->where('status', Order::STATUS_PAID)->count(),
                'processing' => $makeOrders->where('status', Order::STATUS_PROCESSING)->count(),
                'pending' => $upcomingOrders->count(),
            ],
        ]);
    }

    public function updatePosItem(Request $request, PosTransactionItem $item): RedirectResponse
    {
        $v=$request->validate(['kitchen_status'=>['required',Rule::in(['NEW','PROCESS','READY','SERVED','CANCELLED'])]]);
        $item->update($v); $transaction=$item->posTransaction()->with('items')->first();
        if($transaction){$active=$transaction->items->where('kitchen_status','!=','CANCELLED');$status=$active->every(fn($i)=>$i->kitchen_status==='SERVED')?'SERVED':($active->every(fn($i)=>in_array($i->kitchen_status,['READY','SERVED']))?'READY':($active->contains(fn($i)=>$i->kitchen_status==='PROCESS')?'PROCESS':'NEW'));$transaction->update(['kitchen_status'=>$status]);}
        return back()->with('order_status_updated','Status item dapur diperbarui.');
    }
}
