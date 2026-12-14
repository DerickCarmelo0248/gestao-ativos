<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LowStockExportTest extends TestCase
{
    private bool $transactionStarted = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $connection = DB::selectOne('SELECT current_database() AS banco, current_user AS usuario');
        $this->assertSame('gestao_ativos_test', $connection->banco);
        $this->assertSame('gestao_test', $connection->usuario);
        $this->artisan('migrate')->assertExitCode(0);
        DB::beginTransaction();
        $this->transactionStarted = true;
    }

    protected function tearDown(): void
    {
        try {
            if ($this->transactionStarted) {
                DB::rollBack();
            }
        } finally {
            parent::tearDown();
        }
    }

    private function signIn(string $role): void
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();
        $this->actingAs($user);
    }

    private function category(): Category
    {
        return Category::create(['name' => 'Categoria '.bin2hex(random_bytes(8))]);
    }

    private function asset(): \App\Models\Asset
    {
        $item = Item::create(['category_id' => $this->category()->id,
            'code' => 'EDIT-'.bin2hex(random_bytes(6)), 'name' => 'Monitor', 'tracking_type' => 'individual']);
        $unit = \App\Models\Unit::create(['code' => bin2hex(random_bytes(3)), 'name' => 'Unidade teste']);
        return \App\Models\Asset::create(['item_id' => $item->id, 'unit_id' => $unit->id,
            'patrimony' => 'PAT-'.bin2hex(random_bytes(8))]);
    }

    public function test_exports_all_filtered_rows_and_zero_mode_and_safe_spreadsheet(): void
    {
        $this->signIn('operator');
        $asset=$this->asset(); $unit=$asset->unit;
        $prefix='REPORT-'.bin2hex(random_bytes(4));
        for($i=0;$i<8;$i++) {
            $item=Item::create(['category_id'=>$asset->item->category_id,'code'=>$prefix.'-'.$i,'name'=>'=Teste '.$i,'tracking_type'=>'quantity','minimum_stock'=>2,'minimum_stock_enabled'=>true]);
            DB::table('stock_balances')->insert(['item_id'=>$item->id,'unit_id'=>$unit->id,'quantity'=>$i===0?0:1]);
        }
        $filters=['search'=>$prefix,'unit_id'=>$unit->id];
        $this->get(route('dashboard',$filters))->assertOk()->assertViewHas('lowBalances',fn($rows)=>$rows->total()===8 && $rows->count()===6);
        foreach(['pdf-simple','pdf-detailed'] as $format) {
            $response=$this->get(route('dashboard.stock-export',$filters+['format'=>$format]));
            $response->assertOk()->assertHeader('content-type','application/pdf');
            $this->assertStringStartsWith('%PDF-',$response->getContent());
        }
        foreach(['minimum'=>9,'zero'=>2] as $mode=>$expectedRows) {
            $response=$this->get(route('dashboard.stock-export',$filters+['format'=>'xlsx','stock_report'=>$mode,'page'=>2]));
            $response->assertOk(); $file=tempnam(sys_get_temp_dir(),'lowstock-');
            try {
                file_put_contents($file,$response->streamedContent());
                $book=\PhpOffice\PhpSpreadsheet\IOFactory::load($file); $sheet=$book->getSheetByName('Estoque');
                $this->assertSame($expectedRows,$sheet->getHighestRow());
                $this->assertSame('=Teste 0',$sheet->getCell('B2')->getValue());
                $this->assertSame('s',$sheet->getCell('B2')->getDataType());
                $this->assertSame('n',$sheet->getCell('E2')->getDataType());
                $book->disconnectWorksheets();
            } finally { unlink($file); }
        }
        $other=\App\Models\Unit::create(['code'=>bin2hex(random_bytes(3)),'name'=>'Outra unidade']);
        $this->assertCount(0,\App\Queries\LowStock::filtered(['unit_id'=>$other->id])->get());
        $this->get(route('dashboard.stock-export',['unit_id'=>$other->id,'format'=>'pdf-simple']))->assertOk();
    }
    public function test_guests_and_invalid_filters_are_rejected(): void
    {
        $this->get(route('dashboard.stock-export',['format'=>'xlsx']))->assertRedirect(route('login'));
        $this->signIn('operator');
        $this->getJson(route('dashboard.stock-export',['format'=>'exe']))->assertUnprocessable();
        $this->getJson(route('dashboard.stock-export',['format'=>'xlsx','stock_report'=>'invalid']))->assertUnprocessable();
    }
}