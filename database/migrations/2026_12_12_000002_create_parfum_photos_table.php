<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parfum_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parfum_id')->constrained('parfums')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        // Backfill foto produk lama ke tabel parfum_photos
        $existingParfums = DB::table('parfums')
            ->whereNotNull('foto')
            ->where('foto', '!=', '')
            ->get(['id', 'foto']);

        $now = now();
        foreach ($existingParfums as $parfum) {
            DB::table('parfum_photos')->insert([
                'parfum_id'  => $parfum->id,
                'path'       => $parfum->foto,
                'sort_order' => 0,
                'is_primary' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('parfum_photos');
    }
};
