<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('item_requisitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('ticket_number', 100);
            $table->foreignId('destination_establishment_id')->constrained('establishments')->restrictOnDelete();
            $table->foreignId('destination_sector_id')->constrained('sectors')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->jsonb('lines');
            $table->jsonb('original_request');
            $table->jsonb('revisions')->nullable();
            $table->jsonb('fulfillment')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('handled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('handled_at')->nullable();
            $table->timestampsTz();
        });
    }
    public function down(): void { Schema::dropIfExists('item_requisitions'); }
};
