// Tampilkan/sembunyikan password
document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = document.querySelector(btn.getAttribute('data-toggle-password'));
        if (!input) return;
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
});

// Pratinjau foto sebelum diunggah
document.querySelectorAll('[data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
        var img = document.querySelector(input.getAttribute('data-preview'));
        if (!img || !input.files[0]) return;
        img.src = URL.createObjectURL(input.files[0]);
        img.classList.remove('d-none');
    });
});

// Alert sukses hilang otomatis
document.querySelectorAll('.alert-success[data-autohide]').forEach(function (el) {
    setTimeout(function () { el.classList.remove('show'); setTimeout(function () { el.remove(); }, 200); }, 5000);
});

// Konfirmasi sebelum aksi penting
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        if (!confirm(form.getAttribute('data-confirm'))) e.preventDefault();
    });
});

// Kontrol jumlah (+ / −)
document.querySelectorAll('.fl-qty').forEach(function (box) {
    var input = box.querySelector('input');
    box.querySelectorAll('[data-qty]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var v = (parseInt(input.value, 10) || 1) + parseInt(btn.getAttribute('data-qty'), 10);
            var max = parseInt(input.getAttribute('max'), 10) || 99;
            input.value = Math.min(Math.max(v, 1), max);
        });
    });
});
