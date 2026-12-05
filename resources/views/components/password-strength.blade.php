@props(['inputId' => 'password'])

{{-- Animated password strength indicator.
     Render tepat di bawah input password yang ingin dipantau. --}}
<div class="psw-strength mt-1.5" data-psw-for="{{ $inputId }}">
    <div class="flex items-center justify-between gap-2">
        <span class="text-[11px] text-[#8FA898]">Kekuatan password</span>
        <span class="psw-label text-[11px] font-semibold" data-psw-label></span>
    </div>
    <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-[#E0E9E2]">
        <div class="psw-bar h-full rounded-full" data-psw-bar style="width:0%; background-color:#E0E9E2;"></div>
    </div>
</div>

<style>
    .psw-strength [data-psw-bar],
    .psw-strength [data-psw-label] { transition: width 300ms ease, background-color 300ms ease, color 300ms ease, opacity 300ms ease; }
    .psw-strength [data-psw-label] { opacity: 0; }
    @media (prefers-reduced-motion: reduce) {
        .psw-strength [data-psw-bar],
        .psw-strength [data-psw-label] { transition: none; }
    }
</style>

<script>
(function () {
    var wrap = document.querySelector('.psw-strength[data-psw-for="{{ $inputId }}"]');
    if (!wrap) return;
    if (wrap.hasAttribute('data-psw-initialized')) return;
    wrap.setAttribute('data-psw-initialized', 'true');

    var input = document.getElementById('{{ $inputId }}');
    if (!input) return;
    var bar = wrap.querySelector('[data-psw-bar]');
    var label = wrap.querySelector('[data-psw-label]');

    var COLORS = {
        1: '#EF4444', // lemah
        2: '#F59E0B', // sedang
        3: '#22C55E'  // kuat
    };
    var LABELS = { 1: 'Lemah', 2: 'Sedang', 3: 'Kuat' };

    function scorePassword(pw) {
        if (!pw) return 0;
        var score = 0;
        var len = pw.length;
        var variety =
            (/[a-z]/.test(pw) ? 1 : 0) +
            (/[A-Z]/.test(pw) ? 1 : 0) +
            (/\d/.test(pw) ? 1 : 0) +
            (/[^A-Za-z0-9]/.test(pw) ? 1 : 0);

        if (len >= 8) score += 1;
        if (len >= 12) score += 1;
        if (len >= 16) score += 1;
        score += variety;

        // Penalti pola yang mudah ditebak.
        if (/(.)\1{3,}/.test(pw)) score -= 2;                                   // 4+ karakter berulang
        if (/(?:012|123|234|345|456|567|678|789|abc|qwe|asd|zxc)/i.test(pw)) score -= 2; // urutan
        if (/(?:password|pass|admin|uncp|uncok|letmein|qwerty|rahasia)/i.test(pw)) score -= 2; // kamus
        if (len < 8) score -= 1;

        if (score <= 3) return 1;
        if (score <= 5) return 2;
        return 3;
    }

    function apply(level) {
        input.style.transition = 'border-color 300ms ease, box-shadow 300ms ease';
        if (!level) {
            input.style.borderColor = '';
            input.style.boxShadow = '';
            bar.style.width = '0%';
            bar.style.backgroundColor = '#E0E9E2';
            label.textContent = '';
            label.style.opacity = '0';
            return;
        }
        var c = COLORS[level];
        var pct = level === 1 ? 33 : (level === 2 ? 66 : 100);
        input.style.borderColor = c;
        input.style.boxShadow = '0 0 0 3px ' + hexToRgba(c, 0.15) + ', 0 0 12px ' + hexToRgba(c, 0.25);
        bar.style.width = pct + '%';
        bar.style.backgroundColor = c;
        label.textContent = LABELS[level];
        label.style.color = c;
        label.style.opacity = '1';
    }

    function hexToRgba(hex, alpha) {
        var h = hex.replace('#', '');
        var r = parseInt(h.substring(0, 2), 16);
        var g = parseInt(h.substring(2, 4), 16);
        var b = parseInt(h.substring(4, 6), 16);
        return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alpha + ')';
    }

    function update() {
        apply(scorePassword(input.value));
    }

    input.addEventListener('input', update);
    update(); // evaluasi awal (mis. old() saat validasi gagal)
})();
</script>
