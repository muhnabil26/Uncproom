{{-- Registrasi Service Worker PWA (HIGH-3). --}}
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/js/service-worker.js', { scope: '/' })
                .catch(function (err) { console.warn('[PWA] Service Worker gagal didaftarkan:', err); });
        });
    }
</script>
