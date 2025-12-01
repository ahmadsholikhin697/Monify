<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('bkm_exceptions', function (Blueprint $table) {
            $table->id();
            $table->string('estate');
            $table->string('periode');
            $table->integer('remise');
            $table->integer('tanggal'); // simpan tanggal pengecualian, contoh: 17, 18, 25
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bkm_exceptions');
    }
};
