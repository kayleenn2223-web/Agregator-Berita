<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beritas', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 500);
            $table->string('link', 1000)->unique();  // ← PENTING: 1000 karakter
            $table->text('deskripsi')->nullable();
            $table->string('author', 255)->nullable();
            $table->string('kategori', 500)->nullable();
            $table->dateTime('tanggal_publish')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beritas');
    }
};