<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Ozellik;
use App\Models\OzellikDegeri;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\ProductVariant;
use App\Services\UrunVaryantlari;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * DEMO veri.
 *
 * ⚠️ Adı bilerek "Demo": bu seeder panelden yapılan düzenlemeleri EZER.
 * Canlı veritabanında asla çalıştırılmamalıdır. Ürün adları, fiyatlar ve
 * fotoğraflar temsilîdir (fotoğraf kaynakları: demo-fotograflar/KAYNAK.md);
 * PARLA NK'nin gerçek ürünlerini göstermez.
 */
class DemoSeeder extends Seeder
{
    private const YETISKIN = ['46', '48', '50', '52', '54', '56'];

    private const UST = ['S', 'M', 'L', 'XL', 'XXL'];

    private const ALT = ['30', '32', '34', '36', '38'];

    private const AYAKKABI = ['39', '40', '41', '42', '43', '44'];

    private const COCUK = ['4-5 Yaş', '6-7 Yaş', '8-9 Yaş', '10-11 Yaş', '12-13 Yaş'];

    private const LISE = ['XS', 'S', 'M', 'L', 'XL'];

    private const TEK = ['Standart'];

    /**
     * [ad, kategori, alt kategori, koleksiyon, fiyat, eski fiyat, bedenler, [[renk, renk kodu, fotoğraf], ...], rozet]
     * Fotoğraf: database/seeders/demo-fotograflar/<ad>.jpg
     */
    private function urunler(): array
    {
        return [
            ['Slim Fit Lacivert Takım Elbise', 'takim-elbise', null, 'ozel-gun', 4999, 5999, self::YETISKIN, [['Lacivert', '#1f2c4c', 'navy-0'], ['Siyah', '#17171a', 'black-3']], 'Yeni'],
            ['Klasik Antrasit Takım Elbise', 'takim-elbise', null, 'ozel-gun', 4599, null, self::YETISKIN, [['Antrasit', '#3d4046', 'navy-9'], ['Lacivert', '#1f2c4c', 'navy-12']], null],
            ['Yelekli Siyah Takım Elbise', 'takim-elbise', null, 'ozel-gun', 5499, null, self::YETISKIN, [['Siyah', '#17171a', 'black-5'], ['Antrasit', '#3d4046', 'black-9']], null],
            ['Kruvaze Siyah Takım Elbise', 'takim-elbise', null, 'ozel-gun', 5799, null, self::YETISKIN, [['Siyah', '#17171a', 'black-0']], null],
            ['Ekose Lacivert Takım Elbise', 'takim-elbise', null, 'ozel-gun', 5299, 6299, self::YETISKIN, [['Lacivert', '#1f2c4c', 'navy-2']], null],
            ['Şal Yaka Siyah Smokin', 'damatlik-smokin', null, 'ozel-gun', 6999, null, self::YETISKIN, [['Siyah', '#121214', 'tux-4'], ['Beyaz', '#f4f1ea', 'tux-11']], 'Yeni'],
            ['Gri Damatlık Takım', 'damatlik-smokin', null, 'ozel-gun', 7499, 8499, self::YETISKIN, [['Gri', '#6b6e74', 'groom-1'], ['Buz Mavisi', '#8fa3b8', 'groom-2']], null],
            ['Beyaz Klasik Gömlek', 'ust-giyim', null, null, 799, null, self::UST, [['Beyaz', '#fbfbf9', 'shirt-2'], ['Açık Mavi', '#b9d3e6', 'shirt-3']], 'Yeni'],
            ['Mavi Oxford Gömlek', 'ust-giyim', null, null, 899, null, self::UST, [['Mavi', '#8fadd0', 'shirt-6'], ['Beyaz', '#fbfbf9', 'shirt-7']], null],
            ['Bordo Bisiklet Yaka Kazak', 'ust-giyim', null, null, 999, 1299, self::UST, [['Bordo', '#6d2432', 'knit-10'], ['Lacivert', '#22304f', 'knit-11']], null],
            ['Hardal Triko Kazak', 'ust-giyim', null, null, 1099, null, self::UST, [['Hardal', '#b98a2e', 'knit-7']], null],
            ['Yeşil Balıkçı Triko Kazak', 'ust-giyim', null, null, 1149, null, self::UST, [['Yeşil', '#2f4a3c', 'knit-0']], null],
            ['Çizgili Triko Kazak', 'ust-giyim', null, null, 1199, null, self::UST, [['Lacivert', '#263554', 'knit-2']], null],
            ['Pileli Gri Pantolon', 'alt-giyim', null, null, 1199, null, self::ALT, [['Gri', '#8a8a82', 'chino-3']], null],
            ['Bej Chino Pantolon', 'alt-giyim', null, null, 999, null, self::ALT, [['Bej', '#bfa983', 'chino-5'], ['Haki', '#8c8466', 'chino-0']], 'Yeni'],
            ['İpek Dokulu Kravat', 'aksesuar', null, 'ozel-gun', 349, null, self::TEK, [['Lacivert', '#1f2c4c', 'tie-0'], ['Yeşil', '#1f5a3a', 'tie-5']], null],
            ['Saten Papyon', 'aksesuar', null, 'ozel-gun', 299, null, self::TEK, [['Siyah', '#141416', 'tux-0'], ['Bordo', '#7a1f30', 'tux-1']], null],
            ['Siyah Klasik Ayakkabı', 'ayakkabi', null, 'ozel-gun', 1899, null, self::AYAKKABI, [['Siyah', '#19181a', 'shoes-0'], ['Taba', '#8a5228', 'shoes-3']], 'Yeni'],
            ['Taba Loafer', 'ayakkabi', null, null, 1699, 1999, self::AYAKKABI, [['Taba', '#8a5228', 'loafer-0'], ['Siyah', '#19181a', 'loafer-8']], null],
            ['Bordo Brogue Ayakkabı', 'ayakkabi', null, 'ozel-gun', 2099, null, self::AYAKKABI, [['Bordo', '#4a2230', 'shoes-4']], null],
            ['Bej Süet Loafer', 'ayakkabi', null, null, 1799, null, self::AYAKKABI, [['Bej', '#b99b6b', 'loafer-7']], null],
            ['İlkokul Polo Yaka Tişört', 'okul-kiyafetleri', 'ilkokul-kiyafetleri', 'okula-hazir', 299, null, self::COCUK, [['Turkuaz', '#2aa7c9', 'school-13']], null],
            ['İlkokul Lacivert Sweatshirt', 'okul-kiyafetleri', 'ilkokul-kiyafetleri', 'okula-hazir', 449, null, self::COCUK, [['Lacivert', '#1e2a4a', 'school-5']], null],
            ['Ortaokul Gri Pantolon', 'okul-kiyafetleri', 'ortaokul-kiyafetleri', 'okula-hazir', 499, null, self::COCUK, [['Gri', '#6b6e74', 'school-2']], null],
            ['Ortaokul Beyaz Gömlek', 'okul-kiyafetleri', 'ortaokul-kiyafetleri', 'okula-hazir', 429, null, self::COCUK, [['Beyaz', '#fbfbf9', 'school-3']], null],
            ['Ortaokul Kareli Okul Ceketi', 'okul-kiyafetleri', 'ortaokul-kiyafetleri', 'okula-hazir', 1099, null, self::COCUK, [['Lacivert', '#2a3550', 'teen-8']], null],
            ['Okul Hırkası', 'okul-kiyafetleri', 'ortaokul-kiyafetleri', 'okula-hazir', 549, null, self::COCUK, [['Lacivert', '#1e2a4a', 'school-0']], null],
            ['Lise Okul Ceketi', 'okul-kiyafetleri', 'lise-kiyafetleri', 'okula-hazir', 1299, null, self::LISE, [['Lacivert', '#1c2744', 'teen-3'], ['Siyah', '#17171a', 'teen-7']], 'Yeni'],
            ['Lise Beyaz Gömlek', 'okul-kiyafetleri', 'lise-kiyafetleri', 'okula-hazir', 449, null, self::LISE, [['Beyaz', '#fbfbf9', 'teen-13']], null],
            ['Çiçek İşlemeli Krem Abiye', 'cocuk-abiye', null, 'ozel-gun', 1599, null, self::COCUK, [['Krem', '#efe3d2', 'dress-0']], null],
            ['Tül Etekli Pudra Abiye', 'cocuk-abiye', null, 'ozel-gun', 1499, null, self::COCUK, [['Pudra', '#e8c3bd', 'dress-4'], ['Beyaz', '#f6f3ee', 'dress-5']], 'Yeni'],
            ['Mavi Saten Abiye', 'cocuk-abiye', null, 'ozel-gun', 1399, 1699, self::COCUK, [['Mavi', '#8fb0cf', 'dress-2']], null],
            ['Nane Yeşili Abiye', 'cocuk-abiye', null, 'ozel-gun', 1449, null, self::COCUK, [['Nane', '#b9dcc9', 'dress-3']], null],
            ['Pembe Abiye', 'cocuk-abiye', null, 'ozel-gun', 1349, null, self::COCUK, [['Pembe', '#efb5c2', 'dress-6']], null],
            ['Çocuk Mavi Takım Elbise', 'cocuk-takim-elbise', null, 'ozel-gun', 1799, null, self::COCUK, [['Mavi', '#2f6fb0', 'boy-5']], null],
            ['Çocuk Beyaz Smokin Ceket', 'cocuk-takim-elbise', null, 'ozel-gun', 1599, null, self::COCUK, [['Beyaz', '#f4f1ea', 'boy-4']], null],
            ['Çocuk Lacivert Takım Elbise', 'cocuk-takim-elbise', null, 'ozel-gun', 1899, null, self::COCUK, [['Lacivert', '#22304f', 'boy-9']], null],
            ['Çocuk Yelekli Lacivert Takım', 'cocuk-takim-elbise', null, 'ozel-gun', 1999, null, self::COCUK, [['Lacivert', '#1b2640', 'boy-2']], null],
            ['Siyah Okul Sırt Çantası', 'okul-cantasi', null, 'okula-hazir', 699, null, self::TEK, [['Siyah', '#1a1a1a', 'bag-2']], 'Yeni'],
            ['Renkli Çocuk Sırt Çantası', 'okul-cantasi', null, 'okula-hazir', 649, null, self::TEK, [['Pembe', '#e58fb0', 'bag-3']], null],
            ['Turuncu Tavşan Desenli Çanta', 'okul-cantasi', null, 'okula-hazir', 679, 799, self::TEK, [['Turuncu', '#e8963a', 'bag-5']], null],
        ];
    }

    public function run(): void
    {
        if (app()->environment('production') && ! config('shop.demo_seed_izin')) {
            $this->command?->error('DemoSeeder canlı ortamda çalıştırılamaz. Vitrini demo içerikle doldurmak istiyorsanız .env içine DEMO_SEED_IZIN=true yazın ve iş bitince kaldırın.');

            return;
        }

        $this->call(ParlaKatalogSeeder::class);

        $disk = Storage::disk('public');
        $kaynak = database_path('seeders/demo-fotograflar');
        $foto = function (string $ad) use ($disk, $kaynak): ?string {
            $dosya = $kaynak.'/'.$ad.'.jpg';
            if (! is_file($dosya)) {
                return null;
            }
            $disk->put('urunler/demo/'.$ad.'.jpg', file_get_contents($dosya));

            return 'urunler/demo/'.$ad.'.jpg';
        };

        $kategoriler = Category::pluck('id', 'slug');

        $koleksiyonlar = [];
        foreach ([
            ['Özel Gün', 'ozel-gun', 'Takım elbise, damatlık, smokin, ayakkabı ve aksesuar.', 'tux-4'],
            ['Okula Hazır', 'okula-hazir', 'Okul kıyafetleri ve okul çantaları.', 'school-2'],
        ] as $i => [$ad, $slug, $aciklama, $gorsel]) {
            $koleksiyonlar[$slug] = Collection::updateOrCreate(
                ['slug' => $slug],
                ['name' => $ad, 'description' => $aciklama, 'position' => $i, 'is_active' => true, 'image' => $foto($gorsel)]
            );
        }

        $beden = Ozellik::firstOrCreate(['ad' => 'Beden'], ['tur' => 'text']);
        $renk = Ozellik::firstOrCreate(['ad' => 'Renk'], ['tur' => 'color']);
        $sayac = 1;
        $sayi = 0;

        foreach ($this->urunler() as [$ad, $kat, $alt, $koleksiyon, $fiyat, $eski, $bedenler, $renkler, $rozet]) {
            $product = Product::firstOrCreate(
                ['slug' => Str::slug($ad)],
                [
                    'name' => $ad,
                    'collection_id' => $koleksiyon ? $koleksiyonlar[$koleksiyon]->id : null,
                    'base_sku' => 'PRL-'.str_pad((string) $sayac, 3, '0', STR_PAD_LEFT),
                    'short_description' => 'Demo ürün — açıklama ve fotoğraf mağaza tarafından girilecek.',
                    'badge' => $rozet,
                    'is_active' => true,
                    'is_featured' => $rozet === 'Yeni',
                    'position' => $sayac,
                ]
            );

            $product->categories()->syncWithoutDetaching(array_filter([$kategoriler[$kat], $alt ? $kategoriler[$alt] : null]));

            app(UrunVaryantlari::class)->esitle($product, [
                ['ozellik_id' => $beden->id, 'degerler' => collect($bedenler)
                    ->map(fn ($b) => OzellikDegeri::firstOrCreate(['ozellik_id' => $beden->id, 'deger' => $b])->id)->all()],
                ['ozellik_id' => $renk->id, 'degerler' => collect($renkler)
                    ->map(fn ($r) => OzellikDegeri::firstOrCreate(['ozellik_id' => $renk->id, 'deger' => $r[0]], ['renk_kodu' => $r[1]])->id)->all()],
            ], ['fiyat' => $fiyat, 'eski_fiyat' => $eski]);

            // Gerçekçi stok dağılımı: bazı bedenler tükenmiş olsun
            foreach ($product->fresh()->variants as $i => $variant) {
                $variant->update(['stock' => $i % 5 === 4 ? 0 : random_int(2, 9)]);
            }

            // Her renk için bir fotoğraf; ilki kapak, sonrakiler kartta üzerine gelince görünür
            ProductMedia::where('product_id', $product->id)->where('path', 'like', 'urunler/demo/%')->delete();
            $yollar = [];
            $degerler = $product->fresh()->options->firstWhere('kind', 'color')?->values ?? collect();

            foreach ($renkler as [$renkAdi, , $dosya]) {
                $deger = $degerler->firstWhere('value', $renkAdi);
                $yol = $foto($dosya);
                if (! $deger || ! $yol) {
                    continue;
                }
                ProductMedia::create([
                    'product_id' => $product->id,
                    'product_option_value_id' => $deger->id,
                    'path' => $yol,
                    'alt' => $product->name.' — '.$renkAdi,
                    'position' => count($yollar),
                ]);
                $yollar[] = $yol;
                $sayi++;
            }

            foreach (array_slice($yollar, 1) as $i => $yol) {
                ProductMedia::create(['product_id' => $product->id, 'path' => $yol, 'alt' => $product->name, 'position' => 10 + $i]);
            }

            $product->forceFill(['hero_image' => $yollar[0] ?? null])->saveQuietly();
            $sayac++;
        }

        // Kategori görselleri (kategori kutuları)
        foreach ([
            'takim-elbise' => 'navy-0', 'damatlik-smokin' => 'tux-4', 'ust-giyim' => 'shirt-2', 'alt-giyim' => 'chino-5', 'aksesuar' => 'tie-0',
            'ayakkabi' => 'shoes-0', 'okul-kiyafetleri' => 'school-13', 'cocuk-abiye' => 'dress-4', 'cocuk-takim-elbise' => 'boy-5', 'okul-cantasi' => 'bag-2',
        ] as $slug => $dosya) {
            if ($yol = $foto($dosya)) {
                Category::where('slug', $slug)->first()?->forceFill(['image' => $yol])->save();
                $sayi++;
            }
        }

        // Ana sayfa: slayt, geniş şerit ve afişler (panel: Vitrin → Slayt ve Afişler)
        $banner = function (string $yer, int $sira, array $alanlar, string $dosya) use ($foto, &$sayi): void {
            $yol = $foto($dosya);
            Banner::updateOrCreate(['yer' => $yer, 'sira' => $sira], $alanlar + ['gorsel' => $yol, 'aktif' => true]);
            $sayi += $yol ? 1 : 0;
        };

        $banner('slayt', 0, ['ust_metin' => 'Özel gün', 'baslik' => 'Gününüze yakışan şıklık', 'alt_metin' => 'Takım elbise, damatlık ve smokin modelleri.',
            'dugme_metni' => 'Alışverişe başla', 'baglanti' => '/kategori/takim-elbise', 'metin_konumu' => 'sol'], 'hero-groom-6');
        $banner('slayt', 1, ['ust_metin' => 'Yeni dönem', 'baslik' => 'Okula hazır', 'alt_metin' => 'İlkokuldan liseye okul kıyafetleri ve çantalar.',
            'dugme_metni' => 'Alışverişe başla', 'baglanti' => '/kategori/okul-kiyafetleri', 'metin_konumu' => 'sol'], 'hero-bag-0');
        $banner('slayt', 2, ['ust_metin' => 'Çocuklar için', 'baslik' => 'Minik şıklar', 'alt_metin' => 'Çocuk abiye ve çocuk takım elbise.',
            'dugme_metni' => 'Alışverişe başla', 'baglanti' => '/kategori/cocuk-abiye', 'metin_konumu' => 'sol'], 'hero-dress-8');
        $banner('genis', 0, ['ust_metin' => 'Tamamlayan detaylar', 'baslik' => 'Kravat ve aksesuar', 'dugme_metni' => 'Koleksiyonu keşfet',
            'baglanti' => '/kategori/aksesuar', 'metin_konumu' => 'sol'], 'genis-tie-3');
        $banner('afis', 0, ['ust_metin' => 'Damatlık & smokin', 'baslik' => 'Özel gün koleksiyonu', 'dugme_metni' => 'Alışverişe başla',
            'baglanti' => '/kategori/damatlik-smokin', 'metin_konumu' => 'sol'], 'tux-4');
        $banner('afis', 1, ['ust_metin' => 'Okul zamanı', 'baslik' => 'Okul kıyafetleri', 'dugme_metni' => 'Alışverişe başla',
            'baglanti' => '/kategori/okul-kiyafetleri', 'metin_konumu' => 'sol'], 'school-2');

        // Panoda grafik ve tablolar boş görünmesin: son 2 haftaya yayılmış örnek siparişler (yalnız hiç sipariş yoksa)
        if (\App\Models\Order::count() === 0) {
            foreach ([
                ['Ayşe Yılmaz', 4999, 1], ['Mehmet Kaya', 1299, 2], ['Elif Demir', 7499, 2], ['Can Öztürk', 899, 3], ['Zeynep Arslan', 2398, 5],
                ['Burak Şahin', 5499, 6], ['Selin Aydın', 1499, 6], ['Emre Çelik', 999, 8], ['Derya Koç', 6999, 9], ['Murat Yıldız', 1799, 10],
                ['Gamze Polat', 449, 12], ['Ali Tekin', 4599, 13],
            ] as $i => [$musteri, $tutar, $gunOnce]) {
                $odendi = $i !== 1;
                $durum = ! $odendi ? 'pending' : ($gunOnce > 6 ? 'delivered' : ($gunOnce > 2 ? 'shipped' : 'paid'));
                \App\Models\Order::create([
                    'number' => 'PRL-'.now()->subDays($gunOnce)->format('ymd').'-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                    'customer_name' => $musteri,
                    'customer_email' => Str::slug($musteri).'@example.test',
                    'customer_phone' => '5550000'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                    'shipping_address' => ['city' => 'Demo'],
                    'status' => $durum,
                    'payment_status' => $odendi ? 'paid' : 'pending',
                    'subtotal' => $tutar,
                    'grand_total' => $tutar,
                    'paid_at' => $odendi ? now()->subDays($gunOnce) : null,
                    'created_at' => now()->subDays($gunOnce),
                    'updated_at' => now()->subDays($gunOnce),
                ]);
            }
        }

        $this->command?->info('Demo: '.Product::count().' ürün, '.ProductVariant::count().' varyant, '.$sayi.' görsel.');
    }
}
