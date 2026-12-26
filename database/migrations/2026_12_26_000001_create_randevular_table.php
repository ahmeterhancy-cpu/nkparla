<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mağaza (prova) randevu talepleri. Misafir de alabilir; hesap gerekmez.
        Schema::create('randevular', function (Blueprint $table) {
            $table->id();
            $table->string('ad', 80);
            $table->string('telefon', 30);
            $table->string('eposta', 190)->nullable();
            $table->date('tarih')->index();
            $table->string('saat', 5);                       // 14:30
            $table->unsignedTinyInteger('kisi_sayisi')->default(1);
            $table->string('konu', 30);
            $table->text('not')->nullable();
            $table->string('durum', 20)->default('beklemede')->index(); // beklemede | onaylandi | tamamlandi | iptal
            $table->text('yonetici_notu')->nullable();
            $table->timestamp('kvkk_onay_at')->nullable();
            $table->timestamps();

            $table->index(['tarih', 'saat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('randevular');
    }
};
