<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->text('claim_pin')->nullable()->change();
            $table->text('reporter_id_number')->nullable()->change();
            $table->text('reporter_contact')->change();
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->string('claim_pin', 10)->nullable()->change();
            $table->string('reporter_id_number', 50)->nullable()->change();
            $table->string('reporter_contact')->change();
        });
    }
};
