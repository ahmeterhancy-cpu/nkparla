{{-- Panel giriş sayfası görünümü (Filament "basit düzen": giriş, parola sıfırlama). --}}
<style>
    .fi-simple-layout {
        min-height: 100vh;
        background:
            radial-gradient(60% 50% at 50% 0%, rgba(196, 166, 100, .22), rgba(196, 166, 100, 0) 70%),
            linear-gradient(160deg, #1b2742 0%, #101829 55%, #0a101c 100%);
    }
    .fi-simple-main-ctn { padding-block: 2rem; }
    .fi-simple-main {
        border-radius: 1rem;
        box-shadow: 0 24px 60px rgba(0, 0, 0, .45), 0 0 0 1px rgba(196, 166, 100, .25);
        padding: 2.25rem 2rem 2rem;
    }
    .fi-simple-header { margin-bottom: 1.25rem; }
    .fi-simple-header .fi-logo { height: 5.5rem !important; width: auto; margin-inline: auto; }
    .fi-simple-header-heading { font-size: 1.35rem; letter-spacing: .01em; }
    .fi-simple-header-subheading { color: #6b7280; }
    .fi-simple-layout .fi-btn.fi-color-primary:not(.fi-outlined) { background: #7f6a3d; color: #fff; }
    .fi-simple-layout .fi-btn.fi-color-primary:not(.fi-outlined):hover { background: #61512e; }
    .giris-alt { text-align: center; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid #eceae4; font-size: .8125rem; color: #6b7280; }
    .giris-alt a { color: #7f6a3d; font-weight: 500; text-decoration: none; }
    .giris-alt a:hover { text-decoration: underline; }
</style>
