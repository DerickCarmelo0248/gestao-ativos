<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $existing = DB::table('technicians')->whereRaw('upper(trim(name)) = ?', ['BEATRIZ RIOS'])->first();
        if ($existing) {
            DB::table('technicians')->where('id', $existing->id)->update(['is_active'=>true, 'updated_at'=>now()]);
        } else {
            DB::table('technicians')->insert(['name'=>'BEATRIZ RIOS', 'is_active'=>true, 'created_at'=>now(), 'updated_at'=>now()]);
        }
    }

    public function down(): void
    {
        // Preserve the technician and any linked movement history on rollback.
    }
};
