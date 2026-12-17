// Pratinjau file: nama, ukuran, tipe, dan SHA-256 di browser
document.querySelectorAll('.dropzone').forEach(zone => {
    const input = zone.querySelector('input[type=file]');
    const preview = document.getElementById(zone.dataset.preview);

    const show = async () => {
        const file = input.files[0];
        if (!file || !preview) return;
        preview.classList.remove('d-none');
        const set = (key, value) => { preview.querySelector(`[data-info=${key}]`).textContent = value; };
        set('name', file.name);
        set('size', file.size >= 1048576 ? (file.size / 1048576).toFixed(2) + ' MB' : (file.size / 1024).toFixed(1) + ' KB');
        set('type', file.name.split('.').pop().toUpperCase());
        // crypto.subtle hanya tersedia di localhost atau HTTPS
        if (window.crypto?.subtle) {
            set('hash', 'Menghitung...');
            const digest = await crypto.subtle.digest('SHA-256', await file.arrayBuffer());
            if (input.files[0] === file) {
                set('hash', Array.from(new Uint8Array(digest), b => b.toString(16).padStart(2, '0')).join(''));
            }
        } else {
            set('hash', 'Dihitung oleh server setelah upload');
        }
    };
    input.addEventListener('change', show);

    ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => {
        e.preventDefault();
        zone.classList.add('dragover');
    }));
    ['dragleave', 'drop'].forEach(ev => zone.addEventListener(ev, e => {
        e.preventDefault();
        zone.classList.remove('dragover');
    }));
    zone.addEventListener('drop', e => {
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            show();
        }
    });
});

// Salin teks ke clipboard
document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
    await navigator.clipboard.writeText(document.querySelector(button.dataset.copy).textContent.trim());
    button.textContent = 'Tersalin';
}));

// Konfirmasi sebelum aksi penting
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', e => {
    if (!confirm(form.dataset.confirm)) e.preventDefault();
}));

// Cegah klik ganda pada proses yang agak lama
document.querySelectorAll('form[data-loading]').forEach(form => form.addEventListener('submit', e => {
    const button = form.querySelector('button[type=submit]');
    if (!e.defaultPrevented && button) {
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Memproses...';
    }
}));
