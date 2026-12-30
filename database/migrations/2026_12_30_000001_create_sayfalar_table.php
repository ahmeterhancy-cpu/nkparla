<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Panelden düzenlenen kurumsal sayfalar (Hakkımızda gibi)
        Schema::create('sayfalar', function (Blueprint $table) {
            $table->id();
            $table->string('baslik', 120);                    // menü, sekme ve panelde görünen ad
            $table->string('slug', 120)->unique();
            $table->string('ust_baslik', 80)->nullable();     // kapakta küçük etiket
            $table->string('kapak_baslik', 160)->nullable();  // kapakta büyük başlık (boşsa `baslik`)
            $table->text('ozet')->nullable();                 // kapakta başlığın altındaki giriş metni
            $table->string('kapak')->nullable();              // kapak fotoğrafı (public disk)
            $table->longText('icerik')->nullable();           // zengin metin (HTML)
            $table->json('galeri')->nullable();               // ek fotoğraflar
            $table->boolean('cta_goster')->default(true);     // altta "mağaza randevusu" bandı
            $table->boolean('footerda_goster')->default(true);
            $table->boolean('yayinda')->default(true);
            $table->unsignedInteger('sira')->default(0);
            $table->string('meta_aciklama', 300)->nullable();
            $table->timestamps();
        });

        // Hakkımızda: ilk metin hazır gelir, sonra panelden düzenlenir
        DB::table('sayfalar')->insert([
            'baslik' => 'Hakkımızda',
            'slug' => 'hakkimizda',
            'ust_baslik' => 'PARLA NK',
            'kapak_baslik' => 'Şıklığın ve Kalitenin Buluşma Noktası',
            'ozet' => 'Edirne Merkez’de faaliyet gösteren PARLA NK, tekstil sektöründeki köklü aile tecrübesini ikinci nesil mağazacılık anlayışıyla birleştiren, kaliteyi ve müşteri memnuniyetini ön planda tutan bir giyim markasıdır.',
            'icerik' => implode('', [
                '<p>Klasik ve modern çizgileri bir araya getiren koleksiyonlarımızla, hayatınızın en özel anlarında şıklığınıza eşlik ediyoruz. Her yaşa ve farklı giyim tarzlarına hitap eden ürünlerimizle, estetik görünümü, konforu ve kaliteyi bir arada sunmayı hedefliyoruz.</p>',
                '<p>Geniş ürün yelpazemizde;</p>',
                '<ul>',
                '<li>Erkek takım elbise ve smokin modelleri</li>',
                '<li>Çocuk takım elbise ve baba-oğul kombinleri</li>',
                '<li>Erkek gömlek, kravat ve giyim aksesuarları</li>',
                '<li>Kız çocuk ve bebek abiye modelleri</li>',
                '<li>Sünnet kıyafetleri</li>',
                '<li>Okul kıyafetleri ve öğrenci formaları</li>',
                '<li>Klasik ve özel gün ayakkabıları</li>',
                '</ul>',
                '<p>yer almaktadır.</p>',
                '<p>Ürün seçimlerimizde kumaş kalitesine, işçiliğe, tasarıma ve kullanım konforuna önem veriyor; müşterilerimizin ihtiyaçlarına uygun seçenekler sunuyoruz.</p>',
                '<p>Edirne’deki üç katlı mağazamızın yanı sıra nkparla.com üzerinden de koleksiyonlarımızı müşterilerimizle buluşturuyoruz.</p>',
                '<h2>Vizyonumuz</h2>',
                '<p>Kaliteli ürünleri, modern mağazacılık anlayışını ve güçlü marka kimliğini bir araya getirerek Türkiye’de ve uluslararası pazarda tercih edilen, güvenilir ve saygın bir giyim markası olmak.</p>',
                '<h2>Misyonumuz</h2>',
                '<p>Müşterilerimize kaliteli, şık ve özenle seçilmiş ürünler sunmak; alışverişin her aşamasında güvene, dürüstlüğe ve müşteri memnuniyetine dayalı bir hizmet anlayışı benimsemek.</p>',
                '<blockquote><p>PARLA NK olarak şıklığın yalnızca bir görünüm değil, aynı zamanda bir duruş olduğuna inanıyoruz.</p></blockquote>',
                '<p><strong>PARLA NK – Her Yaşta Şıklık, Her Detayda Kalite.</strong></p>',
            ]),
            'cta_goster' => true,
            'footerda_goster' => true,
            'yayinda' => true,
            'sira' => 1,
            'meta_aciklama' => 'Edirne Merkez’de faaliyet gösteren PARLA NK; köklü aile tecrübesini ikinci nesil mağazacılık anlayışıyla birleştiren, kaliteyi ve müşteri memnuniyetini ön planda tutan bir giyim markasıdır.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('sayfalar');
    }
};
