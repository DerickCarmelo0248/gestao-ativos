<?php
namespace App\Http\Controllers;

use App\Actions\RegisterAssetExit;
use App\Actions\RegisterStockExit;
use App\Models\{Asset, Item, ItemRequisition, Establishment, Sector, Unit, Technician};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ItemRequisitionController extends Controller
{
    private function access(Request $request, bool $admin = false): void
    {
        abort_unless($admin ? $request->user()?->isAdmin() : in_array($request->user()?->role, ['operator','admin','super_admin'], true), 403);
    }
    private function catalogs(): array
    {
        return [
            'items'=>Item::where('is_active',true)->orderBy('name')->get(),
            'establishments'=>Establishment::where('is_active',true)->orderByRaw('CAST(code AS INTEGER)')->get(),
            'sectors'=>Sector::where('is_active',true)->orderBy('name')->get(),
        ];
    }
    public function create(Request $request)
    {
        $this->access($request);
        return view('requisitions.form', $this->catalogs()+['requisition'=>null]);
    }
    private function validated(Request $request): array
    {
        $data=$request->validate([
            'ticket_number'=>['required','string','max:100'],
            'destination_establishment_id'=>['required','integer',Rule::exists('establishments','id')->where('is_active',true)],
            'destination_sector_id'=>['required','integer',Rule::exists('sectors','id')->where('is_active',true)],
            'notes'=>['nullable','string','max:2000'],
            'lines'=>['required','array','min:1','max:50'],
            'lines.*.item_id'=>['required','integer','distinct',Rule::exists('items','id')->where('is_active',true)],
            'lines.*.quantity'=>['required','integer','min:1','max:10000'],
        ]);
        $data['lines']=collect($data['lines'])->map(function ($line) {
            $item=Item::findOrFail($line['item_id']);
            return ['item_id'=>$item->id,'quantity'=>(int)$line['quantity'],'name'=>$item->name,'code'=>$item->code,'tracking_type'=>$item->tracking_type];
        })->values()->all();
        return $data;
    }
    public function store(Request $request)
    {
        $this->access($request);
        $data=$this->validated($request);
        $record=ItemRequisition::create($data+['original_request'=>$data,'user_id'=>$request->user()->id]);
        return redirect()->route('requisitions.show',$record)->with('status','Solicitação registrada. O estoque será baixado somente no aceite.');
    }
    public function index(Request $request)
    {
        $this->access($request);
        $filters=$request->validate(['status'=>['nullable',Rule::in(['pending','accepted','rejected'])]]);
        $records=ItemRequisition::with(['requester','establishment','sector'])
            ->when(!$request->user()->isAdmin(),fn($q)=>$q->where('user_id',$request->user()->id))
            ->when($filters['status']??null,fn($q,$status)=>$q->where('status',$status))
            ->orderByDesc('id')->paginate(20)->withQueryString();
        return view('requisitions.index',compact('records','filters'));
    }
    public function show(Request $request, ItemRequisition $requisition)
    {
        $this->access($request);
        abort_unless($request->user()->isAdmin() || $requisition->user_id===$request->user()->id,403);
        $requisition->load(['requester','handler','establishment','sector']);
        $assets=$request->user()->isAdmin() ? Asset::with('unit')->where('status','available')->whereIn('item_id',array_column($requisition->lines,'item_id'))->orderBy('patrimony')->get() : collect();
        return view('requisitions.show',[
            'requisition'=>$requisition,'assets'=>$assets,
            'units'=>Unit::where('is_active',true)->orderBy('name')->get(),
            'technicians'=>Technician::where('is_active',true)->orderBy('name')->get(),
            'balances'=>DB::table('stock_balances')->whereIn('item_id',array_column($requisition->lines,'item_id'))->get()->keyBy(fn($balance)=>$balance->item_id.':'.$balance->unit_id),
        ]);
    }
    public function edit(Request $request, ItemRequisition $requisition)
    {
        $this->access($request,true);
        abort_unless($requisition->status==='pending',409);
        return view('requisitions.form',$this->catalogs()+compact('requisition'));
    }
    private function pending(ItemRequisition $record, Request $request): void
    {
        if ($record->status!=='pending' || $record->version!==(int)$request->input('version')) {
            throw ValidationException::withMessages(['requisition'=>'Esta solicitação foi alterada ou atendida. Atualize a página.']);
        }
    }
    public function update(Request $request, ItemRequisition $requisition)
    {
        $this->access($request,true);
        $data=$this->validated($request);
        DB::transaction(function() use($request,$requisition,$data) {
            $record=ItemRequisition::lockForUpdate()->findOrFail($requisition->id);
            $this->pending($record,$request);
            $revisions=$record->revisions??[];
            $revisions[]=['user_id'=>$request->user()->id,'name'=>$request->user()->name,'at'=>now()->toIso8601String(),'before'=>$record->only(['ticket_number','destination_establishment_id','destination_sector_id','notes','lines'])];
            $record->fill($data); $record->revisions=$revisions; $record->version++; $record->save();
        });
        return redirect()->route('requisitions.show',$requisition)->with('status','Solicitação editada. A solicitação original foi preservada.');
    }
    public function reject(Request $request, ItemRequisition $requisition)
    {
        $this->access($request,true);
        DB::transaction(function() use($request,$requisition) {
            $record=ItemRequisition::lockForUpdate()->findOrFail($requisition->id);
            $this->pending($record,$request);
            $record->update(['status'=>'rejected','handled_by'=>$request->user()->id,'handled_at'=>now(),'version'=>$record->version+1]);
        });
        return redirect()->route('requisitions.show',$requisition)->with('status','Solicitação recusada. Nenhum estoque foi alterado.');
    }
    public function accept(Request $request, ItemRequisition $requisition)
    {
        $this->access($request,true);
        $data=$request->validate([
            'technician_id'=>['required','integer',Rule::exists('technicians','id')->where('is_active',true)],
            'fulfillment'=>['required','array','max:50'],
            'fulfillment.*.unit_id'=>['nullable','integer',Rule::exists('units','id')->where('is_active',true)],
            'fulfillment.*.asset_ids'=>['nullable','array','max:10000'],
            'fulfillment.*.asset_ids.*'=>['integer','distinct','exists:assets,id'],
        ]);
        DB::transaction(function() use($request,$requisition,$data) {
            $record=ItemRequisition::lockForUpdate()->findOrFail($requisition->id);
            $this->pending($record,$request);
            $common=['technician_id'=>$data['technician_id'],'ticket_number'=>$record->ticket_number,
                'destination_establishment_id'=>$record->destination_establishment_id,'destination_sector_id'=>$record->destination_sector_id,
                'replacement_required'=>false,'notes'=>'Requisição #'.$record->id.' — Solicitante: '.$record->requester->name.'. '.$record->notes];
            $fulfilled=[];
            foreach ($record->lines as $index=>$line) {
                $selection=$data['fulfillment'][$index]??[];
                $item=Item::findOrFail($line['item_id']);
                if ($item->tracking_type==='individual') {
                    $ids=$selection['asset_ids']??[];
                    if (count($ids)!==$line['quantity'] || count(array_unique($ids))!==count($ids) || Asset::whereIn('id',$ids)->where('item_id',$item->id)->count()!==count($ids)) {
                        throw ValidationException::withMessages(['fulfillment'=>'Selecione exatamente '.$line['quantity'].' patrimônio(s) do item '.$line['name'].'.']);
                    }
                    $sent=app(RegisterAssetExit::class)->handleMany($common+['asset_ids'=>$ids],$request->user());
                    $fulfilled[]=$line+['asset_ids'=>$ids,'patrimonies'=>$sent->pluck('patrimony')->all()];
                } else {
                    if (empty($selection['unit_id'])) throw ValidationException::withMessages(['fulfillment'=>'Selecione o estoque de origem de '.$line['name'].'.']);
                    app(RegisterStockExit::class)->handle($common+['item_id'=>$item->id,'quantity'=>$line['quantity'],'unit_id'=>$selection['unit_id']],$request->user());
                    $fulfilled[]=$line+['unit_id'=>$selection['unit_id']];
                }
            }
            $record->update(['status'=>'accepted','fulfillment'=>$fulfilled,'handled_by'=>$request->user()->id,'handled_at'=>now(),'version'=>$record->version+1]);
        },3);
        return redirect()->route('requisitions.show',$requisition)->with('status','Solicitação atendida. Estoque atualizado e saídas registradas no histórico.');
    }
}
