<?php
namespace App\Http\Controllers;

use App\Models\{Asset, StockBalance, Unit};
use App\Queries\LowStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LowStockExportController extends Controller
{
    public function __invoke(Request $request)
    {
        Gate::authorize('viewAny', Asset::class);
        Gate::authorize('viewAny', StockBalance::class);
        $filters=$request->validate([
            'format'=>['required','in:pdf-simple,pdf-detailed,xlsx'],
            'search'=>['nullable','string','max:150'],
            'unit_id'=>['nullable','integer','exists:units,id'],
            'stock_report'=>['nullable','in:minimum,zero'],
        ]);
        $rows=LowStock::filtered($filters)->get();
        $title=($filters['stock_report']??'minimum')==='zero' ? 'Relatório de saldo zerado' : 'Itens no estoque mínimo';
        $generated=now()->timezone('America/Sao_Paulo')->format('d/m/Y H:i');
        $summary=['Consulta'=>$title,'Unidade'=>!empty($filters['unit_id']) ? Unit::findOrFail($filters['unit_id'])->name : 'Todas as unidades','Busca'=>$filters['search']??''];
        $detailed=$filters['format']==='pdf-detailed';
        if ($filters['format']!=='xlsx') {
            return Pdf::loadView('dashboard-stock-export',compact('rows','title','generated','summary','detailed'))
                ->setPaper('a4','landscape')->download('estoque-'.$filters['format'].'.pdf');
        }
        $book=new Spreadsheet();
        $sheet=$book->getActiveSheet()->setTitle('Estoque');
        $sheet->fromArray([['Código','Item / modelo','Unidade','Tipo de controle','Disponível','Mínimo','Controle de mínimo','Situação']]);
        foreach ($rows as $index=>$row) {
            $values=[$row->code,$row->name,$row->unit_name,$row->tracking_type==='individual'?'Com patrimônio':'Por quantidade',
                (int)$row->quantity,$row->minimum_stock_enabled?(int)$row->minimum_stock:'Desativado',
                $row->minimum_stock_enabled?'Ativado':'Desativado',$row->quantity==0?'Sem saldo':'Repor estoque'];
            foreach ($values as $column=>$value) $sheet->setCellValueExplicit([$column+1,$index+2],$value,is_int($value)?DataType::TYPE_NUMERIC:DataType::TYPE_STRING);
        }
        $meta=$book->createSheet()->setTitle('Consulta');
        $metadata=array_merge([['Filtro','Valor'],['Gerado em',$generated],['Registros',(string)$rows->count()]],array_map(fn($k,$v)=>[$k,$v],array_keys($summary),array_values($summary)));
        foreach ($metadata as $r=>$row) foreach ($row as $c=>$value) $meta->setCellValueExplicit([$c+1,$r+1],(string)$value,DataType::TYPE_STRING);
        foreach ($book->getAllSheets() as $page) {
            $page->getStyle('A1:'.$page->getHighestColumn().'1')->getFont()->setBold(true);
            $page->getStyle($page->calculateWorksheetDimension())->getAlignment()->setWrapText(true);
            foreach (range('A',$page->getHighestColumn()) as $column) $page->getColumnDimension($column)->setWidth(25);
            $page->freezePane('A2'); $page->setAutoFilter($page->calculateWorksheetDimension());
        }
        $book->setActiveSheetIndex(0);
        return response()->streamDownload(function() use($book) {
            try { (new Xlsx($book))->save('php://output'); } finally { $book->disconnectWorksheets(); }
        },'estoque.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
