<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserRoleTest extends TestCase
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

    public function test_only_super_admin_changes_roles_and_cannot_demote_itself(): void
    {
        $owner = User::factory()->create(['password'=>'Secret123!']); $owner->role='super_admin'; $owner->save();
        $target = User::factory()->create(); $target->role='operator'; $target->save();
        $this->actingAs($owner);
        $this->get(route('users.index'))->assertOk()->assertSee('Superadministrador')->assertSee('Alterar perfil');
        $this->get(route('items.create'))->assertOk();
        $this->get(route('maintenance.create'))->assertOk();
        $this->get(route('users.role.edit',$target))->assertOk();
        $this->putJson(route('users.role.update',$target),['role'=>'admin','current_password'=>'wrong'])->assertUnprocessable();
        foreach (['admin','operator'] as $role) {
            $this->put(route('users.role.update',$target),['role'=>$role,'current_password'=>'Secret123!'])->assertSessionHasNoErrors();
            $this->assertSame($role,$target->fresh()->role);
        }
        $this->putJson(route('users.role.update',$target),['role'=>'super_admin','current_password'=>'Secret123!'])->assertUnprocessable();
        $this->putJson(route('users.role.update',$owner),['role'=>'operator','current_password'=>'Secret123!'])->assertForbidden();
        $this->assertSame('super_admin',$owner->fresh()->role);
        foreach (['admin','operator'] as $role) {
            $actor=User::factory()->create(); $actor->role=$role; $actor->save(); $this->actingAs($actor);
            $this->get(route('users.role.edit',$target))->assertForbidden();
            $this->putJson(route('users.role.update',$target),['role'=>'admin','current_password'=>'password'])->assertForbidden();
            $this->get(route('users.password.edit',$owner))->assertForbidden();
            $this->putJson(route('users.password.reset',$owner),[])->assertForbidden();
            if ($role === 'admin') {
                $this->postJson(route('users.store'), ['name'=>'Invalid owner','email'=>'invalid-owner@example.com',
                    'role'=>'super_admin','password'=>'Secret123!','password_confirmation'=>'Secret123!'])
                    ->assertUnprocessable()->assertJsonValidationErrors('role');
            }
        }
    }
}
