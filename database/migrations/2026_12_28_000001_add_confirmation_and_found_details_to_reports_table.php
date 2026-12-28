<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->string('found_location')->nullable()->after('location');
            $table->timestamp('found_at')->nullable()->after('found_location');
            $table->text('found_notes')->nullable()->after('found_at');
            $table->text('resolution_note')->nullable()->after('found_notes');
            $table->timestamp('lost_confirmed_at')->nullable()->after('returned_at');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn([
                'found_location',
                'found_at',
                'found_notes',
                'resolution_note',
                'lost_confirmed_at',
            ]);
        });
    }
};
