<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ItemRequisitionTest extends TestCase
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

    private function payload(array $lines): array
    {
        $est=\App\Models\Establishment::create(['code'=>(string)random_int(100000,99999999),'name'=>'Destino requisição']);
        $sector=\App\Models\Sector::create(['name'=>'Setor '.bin2hex(random_bytes(6))]);
        return ['ticket_number'=>'REQ-123','destination_establishment_id'=>$est->id,'destination_sector_id'=>$sector->id,'notes'=>'Teste de requisição','lines'=>$lines];
    }
    public function test_acceptance_moves_mixed_stock_once_and_appears_in_exit_history(): void
    {
        $this->signIn('operator');
        $asset=$this->asset();
        $item=Item::create(['category_id'=>$asset->item->category_id,'code'=>'Q-'.bin2hex(random_bytes(5)),'name'=>'Mouse requisição','tracking_type'=>'quantity']);
        DB::table('stock_balances')->insert(['item_id'=>$item->id,'unit_id'=>$asset->unit_id,'quantity'=>5]);
        $data=$this->payload([['item_id'=>$asset->item_id,'quantity'=>1],['item_id'=>$item->id,'quantity'=>2]]);
        $this->get(route('requisitions.create'))->assertOk();
        $this->post(route('requisitions.store'),$data)->assertSessionHasNoErrors();
        $record=\App\Models\ItemRequisition::latest('id')->firstOrFail();
        $this->assertSame('available',$asset->fresh()->status);
        $this->get(route('requisitions.show',$record))->assertOk()->assertDontSee('Aceitar e registrar saídas');
        $this->postJson(route('requisitions.accept',$record),[])->assertForbidden();
        $this->postJson(route('requisitions.reject',$record),['version'=>1])->assertForbidden();
        $this->putJson(route('requisitions.update',$record),$data+['version'=>1])->assertForbidden();
        $this->signIn('operator');
        $this->get(route('requisitions.show',$record))->assertForbidden();
        $this->get(route('requisitions.index'))->assertOk()->assertDontSee('REQ-123');
        $this->signIn('super_admin');
        $tech=\App\Models\Technician::create(['name'=>'Técnico '.bin2hex(random_bytes(6))]);
        $accept=['version'=>1,'technician_id'=>$tech->id,'fulfillment'=>[['asset_ids'=>[$asset->id]],['unit_id'=>$asset->unit_id]]];
        $this->get(route('requisitions.index'))->assertOk()->assertSee('REQ-123');
        $this->get(route('requisitions.show',$record))->assertOk()->assertSee('Aceitar e registrar saídas');
        $this->post(route('requisitions.accept',$record),$accept)->assertSessionHasNoErrors();
        $this->assertSame('accepted',$record->fresh()->status);
        $this->assertSame('in_use',$asset->fresh()->status);
        $this->assertDatabaseHas('stock_balances',['item_id'=>$item->id,'quantity'=>3]);
        $this->get(route('movements.exit-history',['search'=>$item->code]))->assertOk()->assertSee('Requisição #'.$record->id);
        $this->get(route('movements.exit-history',['search'=>$asset->patrimony]))->assertOk()->assertSee('Requisição #'.$record->id);
        $this->postJson(route('requisitions.accept',$record),$accept)->assertUnprocessable();
        $this->postJson(route('requisitions.reject',$record),['version'=>2])->assertUnprocessable();
        $this->assertSame(1,DB::table('stock_movements')->where('item_id',$item->id)->count());
    }
    public function test_edit_preserves_original_and_reject_does_not_change_stock(): void
    {
        $this->signIn('operator'); $asset=$this->asset(); $replacement=$this->asset();
        $data=$this->payload([['item_id'=>$asset->item_id,'quantity'=>2]]);
        $this->post(route('requisitions.store'),$data)->assertSessionHasNoErrors();
        $record=\App\Models\ItemRequisition::latest('id')->firstOrFail();
        $this->signIn('admin');
        $this->get(route('requisitions.edit',$record))->assertOk();
        $data['lines']=[['item_id'=>$replacement->item_id,'quantity'=>1]];
        $this->put(route('requisitions.update',$record),$data+['version'=>1])->assertSessionHasNoErrors();
        $record->refresh();
        $this->assertSame($asset->item_id,$record->original_request['lines'][0]['item_id']);
        $this->assertSame($replacement->item_id,$record->lines[0]['item_id']);
        $this->assertCount(1,$record->revisions);
        $this->putJson(route('requisitions.update',$record),$data+['version'=>1])->assertUnprocessable();
        $this->post(route('requisitions.reject',$record),['version'=>2])->assertSessionHasNoErrors();
        $this->assertSame('rejected',$record->fresh()->status);
        $this->assertSame('available',$asset->fresh()->status);
        $this->assertSame('available',$replacement->fresh()->status);
        $this->get(route('requisitions.show',$record))->assertOk()->assertSee('Solicitação original');
        $this->get(route('requisitions.edit',$record))->assertStatus(409);
    }
    public function test_insufficient_stock_rolls_back_all_lines_and_invalid_patrimony_is_rejected(): void
    {
        $this->signIn('admin'); $asset=$this->asset(); $other=$this->asset();
        $item=Item::create(['category_id'=>$asset->item->category_id,'code'=>'Q-'.bin2hex(random_bytes(5)),'name'=>'Mouse teste','tracking_type'=>'quantity']);
        DB::table('stock_balances')->insert(['item_id'=>$item->id,'unit_id'=>$asset->unit_id,'quantity'=>1]);
        $this->post(route('requisitions.store'),$this->payload([['item_id'=>$asset->item_id,'quantity'=>1],['item_id'=>$item->id,'quantity'=>2]]))->assertSessionHasNoErrors();
        $record=\App\Models\ItemRequisition::latest('id')->firstOrFail();
        $tech=\App\Models\Technician::create(['name'=>'Técnico '.bin2hex(random_bytes(6))]);
        $accept=['version'=>1,'technician_id'=>$tech->id,'fulfillment'=>[['asset_ids'=>[$asset->id]],['unit_id'=>$asset->unit_id]]];
        $this->postJson(route('requisitions.accept',$record),$accept)->assertUnprocessable();
        $this->assertSame('available',$asset->fresh()->status);
        $this->assertSame('pending',$record->fresh()->status);
        $this->assertSame(0,DB::table('asset_movements')->where('asset_id',$asset->id)->count());
        $accept['fulfillment'][0]['asset_ids']=[$other->id];
        $this->postJson(route('requisitions.accept',$record),$accept)->assertUnprocessable();
        $accept['fulfillment'][0]['asset_ids']=[$asset->id];
        $asset->status='in_use'; $asset->save();
        $this->postJson(route('requisitions.accept',$record),$accept)->assertUnprocessable();
        $this->assertDatabaseHas('stock_balances',['item_id'=>$item->id,'quantity'=>1]);
    }
    public function test_invalid_requests_and_guests_are_rejected(): void
    {
        $this->get(route('requisitions.create'))->assertRedirect(route('login'));
        $this->post(route('requisitions.store'),[])->assertRedirect(route('login'));
        $this->signIn('operator'); $asset=$this->asset();
        $data=$this->payload([['item_id'=>$asset->item_id,'quantity'=>0]]);
        $this->postJson(route('requisitions.store'),$data)->assertUnprocessable();
        $data['lines']=[['item_id'=>$asset->item_id,'quantity'=>1],['item_id'=>$asset->item_id,'quantity'=>1]];
        $this->postJson(route('requisitions.store'),$data)->assertUnprocessable();
    }
}