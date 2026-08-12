<?php
namespace App\Http\Controllers;
use App\Models\CafeTable;
use App\Models\Category;
use App\Models\PosTransaction;
use App\Services\PosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
class PosController extends Controller {
    public function __construct(private PosService $pos) {}
    public function index(Request $request): View {
        $shift = $this->pos->activeShift($request->user()->id);
        $categories = Category::query()
            ->whereHas('menus', fn ($query) => $query->available())
            ->with(['menus' => fn ($query) => $query->available()
                ->select(['id', 'category_id', 'name', 'description', 'price', 'image', 'is_available'])
                ->orderBy('name')])
            ->orderBy('name')
            ->get();
        $tables = CafeTable::active()->orderBy('number')->get();
        $openOrders = $shift ? PosTransaction::with('table')->where('cashier_shift_id',$shift->id)->where('status','OPEN')->latest()->get() : collect();
        return view('pos.index', compact('shift','categories','tables','openOrders'));
    }
    public function open(Request $request): RedirectResponse {
        $v=$request->validate(['opening_cash'=>['required','numeric','min:0'],'opening_note'=>['nullable','string','max:1000']]);
        $this->pos->openShift($request->user()->id,(float)$v['opening_cash'],$v['opening_note']??null);
        return to_route('pos.index')->with('success','Shift kasir berhasil dibuka.');
    }
    public function store(Request $request): RedirectResponse {
        $shift=$this->pos->activeShift($request->user()->id); abort_unless($shift,403,'Buka shift terlebih dahulu.');
        $data=$this->validated($request,false); $trx=$this->pos->save($shift,$data,false);
        return to_route('pos.index')->with('success',"Order {$trx->invoice_number} berhasil disimpan.");
    }
    public function pay(Request $request): RedirectResponse {
        $shift=$this->pos->activeShift($request->user()->id); abort_unless($shift,403,'Buka shift terlebih dahulu.');
        $trx=$this->pos->save($shift,$this->validated($request,true),true);
        return to_route('pos.receipt',$trx)->with('success','Pembayaran berhasil.');
    }
    public function receipt(PosTransaction $transaction, Request $request): View { abort_unless($transaction->user_id===$request->user()->id || $request->user()->role==='admin',403); return view('pos.receipt',['transaction'=>$transaction->load('items','payments','cashier','table')]); }
    public function void(PosTransaction $transaction, Request $request): RedirectResponse { abort_unless($transaction->user_id===$request->user()->id || $request->user()->role==='admin',403); $v=$request->validate(['reason'=>['required','string','min:5','max:1000']]); $this->pos->void($transaction,$request->user()->id,$v['reason']); return back()->with('success','Transaksi berhasil di-void/refund.'); }
    private function validated(Request $r,bool $pay): array { return $r->validate([
        'order_type'=>['required','in:DINE_IN,TAKEAWAY,DELIVERY'],'cafe_table_id'=>['nullable','required_if:order_type,DINE_IN','exists:cafe_tables,id'],
        'items'=>['required','array','min:1'],'items.*.menu_id'=>['required','exists:menus,id'],'items.*.qty'=>['required','integer','min:1'],'items.*.discount'=>['nullable','numeric','min:0'],'items.*.note'=>['nullable','string','max:500'],
        'discount'=>['nullable','numeric','min:0'],'tax_percent'=>['nullable','numeric','min:0','max:100'],'service_percent'=>['nullable','numeric','min:0','max:100'],
        'payments'=>$pay?['required','array','min:1']:['nullable','array'],'payments.*.payment_method'=>['required_with:payments','in:'.implode(',',PosService::METHODS)],'payments.*.amount'=>['required_with:payments','numeric','gt:0'],'payments.*.reference_number'=>['nullable','string','max:100'],
    ]); }
}
