<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\User;
use App\Services\CashierShiftReportService;
use App\Services\XlsxWriter;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CashierShiftReportController extends Controller
{
    public function __construct(private CashierShiftReportService $reports) {}
    public function index(Request $request): View
    {
        $filters=$this->reports->filters($request); $shifts=$this->reports->query($filters)->paginate(20)->withQueryString();
        $this->reports->attachMetrics($shifts->getCollection());
        $cashiers=User::whereIn('role',['kasir','admin'])->orderBy('name')->get(['id','name']);
        return view('admin.pos-shifts.index',compact('shifts','cashiers','filters'));
    }
    public function show(CashierShift $shift): View { return view('admin.pos-shifts.show',$this->reports->detail($shift)); }
    public function export(Request $request, XlsxWriter $xlsx): BinaryFileResponse
    {
        $filters=$this->reports->filters($request); $shifts=$this->reports->query($filters)->get(); $this->reports->attachMetrics($shifts);
        $rows=[['Tanggal','Kasir','Buka','Tutup','Opening Cash','Cash Sales','Non-cash Sales','Total Sales','Expected Cash','Actual Cash','Selisih','Status']];
        foreach($shifts as $s)$rows[]=[date('d/m/Y',strtotime($s->opening_time)),$s->user->name,$s->opening_time->format('H:i'),$s->closing_time?->format('H:i')??'-',(float)$s->opening_cash,$s->report_cash_sales,$s->report_non_cash_sales,$s->report_total_sales,$s->report_expected_cash,$s->actual_cash===null?'':(float)$s->actual_cash,$s->cash_difference===null?'':(float)$s->cash_difference,$s->status];
        $path=$xlsx->create([['name'=>'Laporan Shift','rows'=>$rows,'header_rows'=>[1],'currency_columns'=>[5,6,7,8,9,10,11],'widths'=>[1=>14,2=>24,3=>10,4=>10,5=>18,6=>18,7=>18,8=>18,9=>18,10=>18,11=>18,12=>12]]]);
        return response()->download($path,'laporan-shift-pos-'.now()->format('Ymd-His').'.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
    }
}
