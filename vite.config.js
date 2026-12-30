import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/urun.js'],
            refresh: true,
            /*
             * Fontlar derleme aninda indirilip kendi sunucumuzdan servis edilir.
             * Calisma aninda hicbir dis istege cikilmaz (gizlilik + hiz).
             *
             * Poppins: PressMart referansinin govde ve baslik yazisi.
             * Cormorant Garamond italik: yalnizca vurgu satiri (referanstaki
             * el yazisi "Summer Sale" satirinin markaya uyarlanmis hali).
             */
            fonts: [
                bunny('Poppins', { weights: [300, 400, 500, 600, 700], subsets: ['latin', 'latin-ext'] }),
                // latin-ext: Türkçe ş, ğ, İ harfleri bu alt kümede; olmazsa sistem yazısına düşüp kalın görünür
                bunny('Cormorant Garamond', { weights: [500, 600], styles: ['normal', 'italic'], subsets: ['latin', 'latin-ext'] }),
            ],
        }),
    ],
    server: {
        // IPv4'e ve sabit porta kilitli: [::1] çözülemeyen ya da 5173'ü başka bir proje tutan makinelerde sayfa stilsiz açılmasın
        host: '127.0.0.1',
        port: 5181,
        strictPort: true,
        hmr: { host: '127.0.0.1' },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
