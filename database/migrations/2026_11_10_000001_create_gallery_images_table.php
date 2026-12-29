<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gallery_id')->constrained('galleries')->cascadeOnDelete();
            $table->string('image');
            $table->unsignedInteger('position')->default(1);
            $table->timestamps();
        });

        // Pindahkan foto galeri yang sudah ada ke tabel baru agar
        // satu kegiatan bisa memiliki lebih dari satu foto.
        DB::table('galleries')
            ->whereNotNull('image')
            ->where('image', '!=', '')
            ->orderBy('id')
            ->get(['id', 'image'])
            ->each(function ($gallery): void {
                DB::table('gallery_images')->insert([
                    'gallery_id' => $gallery->id,
                    'image' => $gallery->image,
                    'position' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_images');
    }
};
