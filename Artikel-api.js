const API_URL = 'api/artikel.php';
let artikelSedangDiedit = null;

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : '';
}

async function loadArtikel() {
    const container = document.getElementById('daftar-artikel');
    if (!container) return;

    container.textContent = 'Memuat data...';
    try {
        const response = await fetch(API_URL);
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const result = await response.json();
        if (!result.success) throw new Error(result.message || 'Gagal mengambil data');
        if (result.data.length === 0) {
            container.textContent = 'Belum ada artikel.';
            return;
        }

        container.replaceChildren();
        result.data.forEach((artikel) => {
            const item = document.createElement('article');
            const judul = document.createElement('h3');
            const isi = document.createElement('p');
            judul.textContent = artikel.judul;
            isi.textContent = artikel.isi;
            item.append(judul, isi);

            if (container.dataset.canEdit === 'true') {
                const actions = document.createElement('div');
                actions.className = 'article-actions';

                const editButton = document.createElement('button');
                editButton.type = 'button';
                editButton.dataset.action = 'edit';
                editButton.dataset.id = artikel.id;
                editButton.textContent = 'Edit';

                const deleteButton = document.createElement('button');
                deleteButton.type = 'button';
                deleteButton.dataset.action = 'delete';
                deleteButton.dataset.id = artikel.id;
                deleteButton.textContent = 'Hapus';

                actions.append(editButton, deleteButton);
                item.appendChild(actions);
            }
            container.appendChild(item);
        });
    } catch (error) {
        container.textContent = 'Gagal memuat data: ' + error.message;
        console.error(error);
    }
}

async function kirimArtikel(event) {
    event.preventDefault();
    const form = event.target;
    const pesan = document.getElementById('pesan-api');
    const payload = {
        judul: document.getElementById('judul').value.trim(),
        isi: document.getElementById('isi').value.trim(),
    };
    pesan.textContent = 'Mengirim data...';
    try {
        const url = artikelSedangDiedit === null
            ? API_URL
            : `${API_URL}?id=${encodeURIComponent(artikelSedangDiedit)}`;
        const response = await fetch(url, {
            method: artikelSedangDiedit === null ? 'POST' : 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': getCsrfToken(),
            },
            body: JSON.stringify(payload),
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || `HTTP ${response.status}`);
        pesan.textContent = result.message;
        resetFormArtikel();
        await loadArtikel();
    } catch (error) {
        pesan.textContent = 'Gagal: ' + error.message;
    }
}

function resetFormArtikel() {
    artikelSedangDiedit = null;
    document.getElementById('form-artikel').reset();
    document.getElementById('judul-form-artikel').textContent = 'Tambah Artikel';
    document.getElementById('tombol-simpan-artikel').textContent = 'Simpan Artikel';
    document.getElementById('tombol-batal-edit').hidden = true;
}

async function hapusArtikel(id) {
    if (!window.confirm('Yakin ingin menghapus artikel ini?')) return;

    const pesan = document.getElementById('pesan-api');
    pesan.textContent = 'Menghapus artikel...';
    try {
        const response = await fetch(`${API_URL}?id=${encodeURIComponent(id)}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-Token': getCsrfToken() },
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || `HTTP ${response.status}`);
        if (String(artikelSedangDiedit) === String(id)) resetFormArtikel();
        pesan.textContent = result.message;
        await loadArtikel();
    } catch (error) {
        pesan.textContent = 'Gagal: ' + error.message;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    loadArtikel();
    const form = document.getElementById('form-artikel');
    if (form) {
        form.addEventListener('submit', kirimArtikel);
        document.getElementById('tombol-batal-edit').addEventListener('click', resetFormArtikel);
    }

    document.getElementById('daftar-artikel').addEventListener('click', (event) => {
        const button = event.target.closest('button[data-action]');
        if (!button) return;

        if (button.dataset.action === 'delete') {
            hapusArtikel(button.dataset.id);
            return;
        }

        if (button.dataset.action === 'edit' && form) {
            const artikel = button.closest('article');
            artikelSedangDiedit = button.dataset.id;
            document.getElementById('judul').value = artikel.querySelector('h3').textContent;
            document.getElementById('isi').value = artikel.querySelector('p').textContent;
            document.getElementById('judul-form-artikel').textContent = 'Edit Artikel';
            document.getElementById('tombol-simpan-artikel').textContent = 'Simpan Perubahan';
            document.getElementById('tombol-batal-edit').hidden = false;
            document.getElementById('judul').focus();
        }
    });
});
