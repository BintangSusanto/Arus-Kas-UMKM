document.addEventListener('DOMContentLoaded', function () {

    const page = document.getElementById('categoryPage');

    if (!page) return;

    // Konfigurasi halaman
    const isPreview = page.dataset.preview === 'true';
    const endpoint = page.dataset.api;

    let categories = JSON.parse(page.dataset.categories);

    let nextId = Math.max(
        0, ...categories.map(category => category.id)
    ) + 1;

    let editingId = null;
    let deletingId = null;

    let currentPage = 1;
    let lastPage = 1;
    let requestVersion = 0;
    let searchTimer;

    let saving = false;
    let deleting = false;

    // Elemen halaman
    const search = document.getElementById('searchCategory');
    const filter = document.getElementById('filterType');
    const table = document.getElementById('categoryRows');
    const message = document.getElementById('categoryMessage');
    const addButton = document.getElementById('addCategoryBtn');

    const pagination = document.getElementById('categoryPagination');
    const pageInfo = document.getElementById('pageInfo');
    const prevButton = document.getElementById('prevPage');
    const nextButton = document.getElementById('nextPage');

    // Elemen formulir
    const form = document.getElementById('categoryForm');
    const nameInput = document.getElementById('categoryName');
    const typeInput = document.getElementById('categoryType');
    const descriptionInput = document.getElementById('categoryDescription');
    const error = document.getElementById('categoryError');

    const saveButton = form.querySelector('[type="submit"]');
    const deleteButton = document.getElementById('confirmDeleteBtn');
    const deleteError = document.getElementById('deleteError');

    search.maxLength = 100;

    // Konfigurasi Axios
    let api = null;

    if (!isPreview) {

        if (!window.axios) {
            showMessage('Axios gagal dimuat. Periksa koneksi internet.', true);
            return;
        }

        api = axios.create({
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': page.dataset.csrf
            }
        });

    }

    // Modal Bootstrap
    const modalElement = document.getElementById('categoryModal');

    const deleteModalElement = document.getElementById(
        'deleteCategoryModal'
    );

    document.body.appendChild(modalElement);
    document.body.appendChild(deleteModalElement);

    const categoryModal = new bootstrap.Modal(modalElement);
    const deleteModal = new bootstrap.Modal(deleteModalElement);

    // Pesan keberhasilan dan kegagalan
    function showMessage(text, failed = false) {

        message.className = failed
            ? 'alert alert-danger'
            : 'alert alert-success';

        message.textContent = text;
        message.hidden = false;

    }

    // Membaca pesan error dari Laravel
    function getErrorMessage(err) {

        const status = err.response?.status;
        const data = err.response?.data;

        if (status === 401) {
            return 'Silakan login terlebih dahulu.';
        }

        if (status === 403) {
            return 'Anda tidak memiliki hak akses.';
        }

        if (status === 419) {
            return 'Sesi telah berakhir. Muat ulang halaman.';
        }

        if (status === 404) {
            return 'Kategori tidak ditemukan.';
        }

        if (status === 422 && data?.errors) {
            return Object.values(data.errors).flat().join(' ');
        }

        if (status === 409 && data?.message) {
            return data.message;
        }

        return 'Permintaan gagal. Silakan periksa koneksi atau coba kembali.';

    }

    // Menampilkan informasi di dalam tabel
    function tableMessage(text) {

        table.replaceChildren();

        const row = table.insertRow();
        const cell = row.insertCell();

        cell.colSpan = 3;
        cell.className = 'text-center text-secondary py-4';
        cell.textContent = text;

    }

    // Membuat tombol aksi
    function createButton(label, icon, style, action) {

        const button = document.createElement('button');

        button.type = 'button';
        button.className = `btn btn-sm ${style} ms-1`;
        button.title = label;
        button.setAttribute('aria-label', label);

        const symbol = document.createElement('i');
        symbol.className = `bi ${icon}`;

        button.appendChild(symbol);
        button.addEventListener('click', action);

        return button;

    }

    // Menampilkan tabel
    function renderCategories(rows) {

        table.replaceChildren();

        if (rows.length === 0) {
            tableMessage('Kategori tidak ditemukan.');
            return;
        }

        rows.forEach(category => {

            const row = table.insertRow();

            const nameCell = row.insertCell();
            nameCell.className = 'fw-semibold';
            nameCell.textContent = category.name;

            const typeCell = row.insertCell();
            const badge = document.createElement('span');

            if (category.type === 'income') {

                badge.className = 'badge bg-success-subtle text-success';
                badge.textContent = 'Pemasukan';

            } else {

                badge.className = 'badge bg-danger-subtle text-danger';
                badge.textContent = 'Pengeluaran';

            }

            typeCell.appendChild(badge);

            const actionCell = row.insertCell();
            actionCell.className = 'text-end';

            actionCell.appendChild(createButton(
                'Ubah',
                'bi-pencil-square',
                'btn-outline-success',
                () => editCategory(category.id)
            ));

            actionCell.appendChild(createButton(
                'Hapus',
                'bi-trash',
                'btn-outline-danger',
                () => prepareDelete(category.id)
            ));

        });

    }

    // Membaca data kategori
    async function loadCategories(pageNumber = 1, notice = '') {

        const keyword = search.value.trim();
        const type = filter.value;

        // Mode pratinjau
        if (isPreview) {

            const filtered = categories.filter(category => {

                const matchName = category.name
                    .toLowerCase()
                    .includes(keyword.toLowerCase());

                const matchType = type === '' || category.type === type;

                return matchName && matchType;

            });

            renderCategories(filtered);
            addButton.disabled = false;

            if (notice) showMessage(notice);

            return;

        }

        // Mode halaman Admin
        const version = ++requestVersion;

        tableMessage('Memuat data...');

        addButton.disabled = true;
        prevButton.disabled = true;
        nextButton.disabled = true;

        try {

            const response = await api.get(endpoint, {
                params: {
                    search: keyword || undefined,
                    type: type || undefined,
                    page: pageNumber,
                    per_page: 15
                }
            });

            if (version !== requestVersion) return;

            const meta = response.data.meta;

            if (pageNumber > meta.last_page) {
                return loadCategories(meta.last_page, notice);
            }

            categories = response.data.data;

            currentPage = meta.current_page;
            lastPage = meta.last_page;

            renderCategories(categories);

            pagination.classList.remove('d-none');

            pageInfo.textContent =
                `Halaman ${currentPage} dari ${lastPage} · ${meta.total} kategori`;

            prevButton.disabled = currentPage <= 1;
            nextButton.disabled = currentPage >= lastPage;

            addButton.disabled = false;

            if (notice) {
                showMessage(notice);
            } else {
                message.hidden = true;
            }

        } catch (err) {

            if (version !== requestVersion) return;

            tableMessage('Data gagal dimuat.');

            const detail = getErrorMessage(err);

            showMessage(
                notice
                    ? notice + ' Namun, pemuatan ulang data gagal. ' + detail
                    : detail,
                true
            );

        }

    }

    // Membuka modal tambah
    addButton.addEventListener('click', function () {

        editingId = null;

        form.reset();
        error.hidden = true;

        document.getElementById('categoryModalTitle')
            .textContent = 'Tambah Kategori';

        categoryModal.show();

    });

    // Membuka modal ubah
    function editCategory(id) {

        const category = categories.find(item => item.id === id);

        if (!category) return;

        editingId = id;

        nameInput.value = category.name;
        typeInput.value = category.type;
        descriptionInput.value = category.description || '';

        error.hidden = true;

        document.getElementById('categoryModalTitle')
            .textContent = 'Ubah Kategori';

        categoryModal.show();

    }

    // Menyimpan kategori
    form.addEventListener('submit', async function (event) {

        event.preventDefault();

        if (saving) return;

        const payload = {
            name: nameInput.value.trim(),
            type: typeInput.value,
            description: descriptionInput.value.trim() || null
        };

        const id = editingId;

        error.hidden = true;

        if (!payload.name ||
            !['income', 'expense'].includes(payload.type)) {

            error.textContent = 'Nama dan jenis kategori wajib diisi.';
            error.hidden = false;

            return;

        }

        saving = true;
        saveButton.disabled = true;

        let notice;

        try {

            if (isPreview) {

                const duplicate = categories.some(category =>

                    category.id !== id &&
                    category.name.toLowerCase() === payload.name.toLowerCase() &&
                    category.type === payload.type

                );

                if (duplicate) {

                    error.textContent = 'Kategori tersebut sudah tersedia.';
                    error.hidden = false;

                    return;

                }

                if (id === null) {

                    categories.push({
                        id: nextId++,
                        ...payload
                    });

                } else {

                    const category = categories.find(item => item.id === id);

                    if (!category) return;

                    Object.assign(category, payload);

                }

                notice = 'Kategori berhasil disimpan pada pratinjau.';

            } else {

                if (id === null) {

                    const response = await api.post(endpoint, payload);
                    notice = response.data.message;

                } else {

                    const response = await api.patch(
                        `${endpoint}/${id}`,
                        payload
                    );

                    notice = response.data.message;

                }

            }

            clearTimeout(searchTimer);

            search.value = '';
            filter.value = '';

            saving = false;
            categoryModal.hide();

            await loadCategories(1, notice);

        } catch (err) {

            error.textContent = getErrorMessage(err);
            error.hidden = false;

        } finally {

            saving = false;
            saveButton.disabled = false;

        }

    });

    // Membuka konfirmasi hapus
    function prepareDelete(id) {

        const category = categories.find(item => item.id === id);

        if (!category) return;

        deletingId = id;
        deleteError.hidden = true;

        document.getElementById('deleteCategoryName')
            .textContent = category.name;

        deleteModal.show();

    }

    // Menghapus kategori
    deleteButton.addEventListener('click', async function () {

        if (deleting || deletingId === null) return;

        const id = deletingId;

        deleting = true;
        deleteButton.disabled = true;
        deleteError.hidden = true;

        try {

            let notice;

            if (isPreview) {

                categories = categories.filter(
                    category => category.id !== id
                );

                notice = 'Kategori berhasil dihapus pada pratinjau.';

            } else {

                await api.delete(`${endpoint}/${id}`);

                notice = 'Kategori berhasil dihapus.';

            }

            deletingId = null;
            deleting = false;

            deleteModal.hide();

            await loadCategories(currentPage, notice);

        } catch (err) {

            deleteError.textContent = getErrorMessage(err);
            deleteError.hidden = false;

        } finally {

            deleting = false;
            deleteButton.disabled = false;

        }

    });

    // Pencarian
    search.addEventListener('input', function () {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(function () {
            loadCategories(1);
        }, 300);

    });

    // Filter jenis
    filter.addEventListener('change', function () {

        clearTimeout(searchTimer);
        loadCategories(1);

    });

    // Navigasi halaman
    prevButton.addEventListener('click', function () {

        if (currentPage > 1) {
            loadCategories(currentPage - 1);
        }

    });

    nextButton.addEventListener('click', function () {

        if (currentPage < lastPage) {
            loadCategories(currentPage + 1);
        }

    });

    // Mencegah modal ditutup saat proses penyimpanan
    modalElement.addEventListener('hide.bs.modal', function (event) {

        if (saving) event.preventDefault();

    });

    deleteModalElement.addEventListener('hide.bs.modal', function (event) {

        if (deleting) event.preventDefault();

    });

    modalElement.addEventListener('shown.bs.modal', function () {

        nameInput.focus();

    });

    // Memuat data ketika halaman dibuka
    loadCategories();

});