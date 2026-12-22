<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ozellik;
use App\Models\OzellikDegeri;
use Illuminate\Database\Seeder;

/**
 * PARLA NK kategori yapısı. CANLIDA da çalıştırılır: yalnız eksik olanı ekler,
 * panelden değiştirilen ad/sıra/görsele dokunmaz (firstOrCreate).
 */
class ParlaKatalogSeeder extends Seeder
{
    /** [ad, slug, alt kategoriler] */
    public const KATEGORILER = [
        ['Takım Elbise', 'takim-elbise', []],
        ['Damatlık / Smokin', 'damatlik-smokin', []],
        ['Üst Giyim', 'ust-giyim', []],
        ['Alt Giyim', 'alt-giyim', []],
        ['Aksesuar', 'aksesuar', []],
        ['Ayakkabı', 'ayakkabi', []],
        ['Okul Kıyafetleri', 'okul-kiyafetleri', [
            ['İlkokul Kıyafetleri', 'ilkokul-kiyafetleri'],
            ['Ortaokul Kıyafetleri', 'ortaokul-kiyafetleri'],
            ['Lise Kıyafetleri', 'lise-kiyafetleri'],
        ]],
        ['Çocuk Abiye', 'cocuk-abiye', []],
        ['Çocuk Takım Elbise', 'cocuk-takim-elbise', []],
        ['Okul Çantası', 'okul-cantasi', []],
    ];

    /** Vitrinde küçükten büyüğe: harf, pantolon, ayakkabı, takım elbise, çocuk yaşları, tek beden. */
    public const BEDENLER = [
        'XS', 'S', 'M', 'L', 'XL', 'XXL',
        '30', '32', '34', '36', '38',
        '39', '40', '41', '42', '43', '44',
        '46', '48', '50', '52', '54', '56',
        '4-5 Yaş', '6-7 Yaş', '8-9 Yaş', '10-11 Yaş', '12-13 Yaş',
        'Standart',
    ];

    public function run(): void
    {
        foreach (self::KATEGORILER as $sira => [$ad, $slug, $altlar]) {
            $ust = Category::firstOrCreate(
                ['slug' => $slug],
                ['name' => $ad, 'position' => $sira, 'is_active' => true]
            );

            foreach ($altlar as $altSira => [$altAd, $altSlug]) {
                Category::firstOrCreate(
                    ['slug' => $altSlug],
                    ['name' => $altAd, 'parent_id' => $ust->id, 'position' => $altSira, 'is_active' => true]
                );
            }
        }

        // Ürün formunda hazır seçilebilsin diye ortak özellikler; bedenler vitrinde bu sırayla görünür
        $beden = Ozellik::firstOrCreate(['ad' => 'Beden'], ['tur' => 'text']);
        Ozellik::firstOrCreate(['ad' => 'Renk'], ['tur' => 'color']);

        foreach (self::BEDENLER as $sira => $deger) {
            OzellikDegeri::updateOrCreate(['ozellik_id' => $beden->id, 'deger' => $deger], ['sira' => $sira]);
        }
    }
}
