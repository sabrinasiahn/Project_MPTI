<ul class="rules" id="rules">
    <li data-r="len"><i class="bi bi-circle"></i>Minimal 7 karakter</li>
    <li data-r="up"><i class="bi bi-circle"></i>Huruf besar (A–Z)</li>
    <li data-r="low"><i class="bi bi-circle"></i>Huruf kecil (a–z)</li>
    <li data-r="num"><i class="bi bi-circle"></i>Angka (0–9)</li>
    <li data-r="sym"><i class="bi bi-circle"></i>Simbol (! @ # $ % ...)</li>
</ul>
<small class="hint mb-3" id="matchLabel">&nbsp;</small>
@push('scripts')
<script>
    (function () {
        const pw = document.getElementById('password'), cf = document.getElementById('confirm_password'),
              ul = document.getElementById('rules'), mt = document.getElementById('matchLabel'), form = pw.closest('form');
        const tests = { len: v => v.length >= 7, up: v => /[A-Z]/.test(v), low: v => /[a-z]/.test(v), num: v => /\d/.test(v), sym: v => /[^A-Za-z0-9]/.test(v) };
        function aturanOk() {
            let all = true;
            ul.querySelectorAll('li').forEach(function (li) {
                const ok = tests[li.dataset.r](pw.value);
                li.classList.toggle('ok', ok);
                li.querySelector('i').className = ok ? 'bi bi-check-circle-fill' : 'bi bi-circle';
                if (!ok) all = false;
            });
            return all;
        }
        function cek() {
            const ok = aturanOk();
            if (ok) ul.classList.remove('show-bad');
            if (cf.value) {
                const sama = cf.value === pw.value;
                mt.textContent = sama ? 'Password cocok' : 'Password belum cocok';
                mt.style.color = sama ? '#4f8a1c' : '#c0392b';
            } else { mt.innerHTML = '&nbsp;'; }
            return ok && cf.value === pw.value;
        }
        pw.addEventListener('input', cek); cf.addEventListener('input', cek);
        form.addEventListener('submit', function (e) {
            if (!cek()) { e.preventDefault(); ul.classList.add('show-bad'); (aturanOk() ? cf : pw).focus(); }
        });
    })();
</script>
@endpush
