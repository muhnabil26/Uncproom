{{-- Satu-satunya implementasi togglePassword untuk seluruh halaman auth.
     Di-include sekali oleh layouts/auth.blade.php. --}}
<script>
window.togglePassword = function (inputId, btn) {
    var input = document.getElementById(inputId);
    if (!input || !btn) return;
    var isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    var eyeOpen = btn.querySelector('.eye-open');
    var eyeClosed = btn.querySelector('.eye-closed');
    if (eyeOpen && eyeClosed) {
        eyeOpen.classList.toggle('hidden', isPassword);
        eyeClosed.classList.toggle('hidden', !isPassword);
    }
    btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
    btn.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
};
</script>
