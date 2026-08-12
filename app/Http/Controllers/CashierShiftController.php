<?php
namespace App\Http\Controllers;
use App\Services\PosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
class CashierShiftController extends Controller {
    public function __construct(private PosService $pos) {}
    public function show(Request $r): View { $shift=$this->pos->activeShift($r->user()->id); abort_unless($shift,404); $summary=$shift->transactions()->where('status','PAID')->with('payments')->get()->flatMap->payments->groupBy('payment_method')->map->sum('amount'); return view('pos.closing',compact('shift','summary')); }
    public function close(Request $r): RedirectResponse { $shift=$this->pos->activeShift($r->user()->id); abort_unless($shift,404); $v=$r->validate(['actual_cash'=>['required','numeric','min:0'],'cash_expense'=>['nullable','numeric','min:0'],'closing_note'=>['nullable','string','max:1000']]); $this->pos->close($shift,(float)$v['actual_cash'],$v['closing_note']??null,(float)($v['cash_expense']??0)); return to_route('pos.index')->with('success','Shift berhasil ditutup.'); }
}
