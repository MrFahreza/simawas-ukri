document.addEventListener('DOMContentLoaded', () => {
    const ENDPOINT = '/mahasiswa';
    let allMahasiswaData = [];
    let currentDataView = [];

    let currentPage = 1;
    const itemsPerPage = 10;
    let sortState = { key: 'npm', order: 'asc' };

    const tableBody = document.getElementById('mahasiswa-table-body');
    const paginationControls = document.getElementById('pagination-controls');
    const modal = document.getElementById('mahasiswa-modal');
    const modalTitle = document.getElementById('modal-title');
    const form = document.getElementById('mahasiswa-form');
    const closeModalBtn = document.querySelector('.close-btn');
    const addBtn = document.querySelector('.add-btn');
    const importBtn = document.querySelector('.import-btn');
    const importFileInput = document.getElementById('import-file-input');
    const searchInput = document.getElementById('search-input');

    const formatDateToWIB = (dateString) => {
        if (!dateString) return '-';
        const date = new Date(dateString);
        const dateOptions = { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' };
        const timeOptions = { hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'Asia/Jakarta' };
        const datePart = date.toLocaleDateString('id-ID', dateOptions);
        const timePart = date.toLocaleTimeString('id-ID', timeOptions);
        return `${datePart} | ${timePart} WIB`;
    };

    const renderTable = () => {
        tableBody.innerHTML = '';
        const startIndex = (currentPage - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;
        const paginatedData = currentDataView.slice(startIndex, endIndex);

        if (paginatedData.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="7" style="text-align:center;">Tidak ada data.</td></tr>`;
            return;
        }
        paginatedData.forEach(mhs => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${escapeHtml(mhs.npm)}</td>
                <td>${escapeHtml(mhs.nama)}</td>
                <td>${escapeHtml(mhs.email)}</td>
                <td>${escapeHtml(mhs.semester)}</td>
                <td>${formatDateToWIB(mhs.created_at)}</td>
                <td>${formatDateToWIB(mhs.updated_at)}</td>
                <td>
                    <a href="#" class="action-btn edit-btn" title="Edit" data-npm="${escapeHtml(mhs.npm)}"><i class="fa-solid fa-pencil"></i></a>
                    <a href="#" class="action-btn delete-btn" title="Hapus" data-npm="${escapeHtml(mhs.npm)}"><i class="fa-solid fa-trash"></i></a>
                </td>
            `;
            tableBody.appendChild(row);
        });
    };

    const renderPagination = () => {
        paginationControls.innerHTML = '';
        const totalPages = Math.ceil(currentDataView.length / itemsPerPage);
        if (totalPages <= 1) return;

        const prevButton = document.createElement('button');
        prevButton.innerHTML = '&laquo; Sebelumnya';
        prevButton.disabled = currentPage === 1;
        prevButton.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                renderTable();
                renderPagination();
            }
        });
        paginationControls.appendChild(prevButton);

        const pageInfo = document.createElement('span');
        pageInfo.textContent = ` Halaman ${currentPage} dari ${totalPages} `;
        pageInfo.style.margin = "0 10px";
        paginationControls.appendChild(pageInfo);

        const nextButton = document.createElement('button');
        nextButton.innerHTML = 'Berikutnya &raquo;';
        nextButton.disabled = currentPage === totalPages;
        nextButton.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage++;
                renderTable();
                renderPagination();
            }
        });
        paginationControls.appendChild(nextButton);
    };

    const processAndDisplayData = (data) => {
        currentDataView = [...data];
        currentPage = 1;
        renderTable();
        renderPagination();
    };

    const fetchMahasiswaData = async () => {
        tableBody.innerHTML = `<tr><td colspan="7" style="text-align:center;">Memuat data...</td></tr>`;
        try {
            const response = await apiFetch(ENDPOINT);
            if (!response.ok) throw new Error('Gagal memuat data mahasiswa.');
            const result = await response.json();
            allMahasiswaData = result.data || [];
            processAndDisplayData(allMahasiswaData);
        } catch (error) {
            if (error.message !== 'Unauthorized') {
                console.error(error);
                tableBody.innerHTML = `<tr><td colspan="7" style="text-align:center;">${escapeHtml(error.message)}</td></tr>`;
            }
        }
    };

    const openModal = (mode = 'add', npm = null) => {
        form.reset();
        document.getElementById('form-mode').value = mode;
        const npmInput = document.getElementById('npm');
        modalTitle.textContent = mode === 'edit' ? 'Edit Mahasiswa' : 'Tambah Mahasiswa';
        npmInput.readOnly = (mode === 'edit');
        if (mode === 'edit') {
            const mhs = allMahasiswaData.find(m => m.npm === npm);
            if (mhs) {
                npmInput.value = mhs.npm;
                document.getElementById('nama').value = mhs.nama;
                document.getElementById('email').value = mhs.email;
                document.getElementById('semester').value = mhs.semester;
            }
        }
        modal.style.display = 'block';
    };
    const closeModal = () => modal.style.display = 'none';

    addBtn.addEventListener('click', () => openModal('add'));
    closeModalBtn.addEventListener('click', closeModal);
    window.addEventListener('click', (event) => { if (event.target == modal) closeModal(); });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const mode = document.getElementById('form-mode').value;
        const npm = document.getElementById('npm').value;
        const nama = document.getElementById('nama').value;
        const email = document.getElementById('email').value;
        const semester = parseInt(document.getElementById('semester').value);

        const npmRegex = /^\d+$/;
        if (!npmRegex.test(npm)) { return alert('NPM hanya boleh berisi angka.'); }
        const emailRegex = /^[^\s@]+@([\w-]+\.)+[\w-]{2,4}$/;
        if (!emailRegex.test(email)) { return alert('Format email tidak valid.'); }
        if (semester < 1 || semester > 14) { return alert('Semester harus di antara 1 dan 14.'); }

        const data = { nama, email, semester: String(semester) };
        let url = ENDPOINT;
        let method = 'POST';
        if (mode === 'edit') {
            url = `${ENDPOINT}/${npm}`;
            method = 'PUT';
        } else {
            data.npm = npm;
        }

        try {
            const response = await apiFetch(url, {
                method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await response.json();
            alert(result.message);
            if (response.ok) {
                closeModal();
                fetchMahasiswaData();
            }
        } catch (error) {
            if (error.message !== 'Unauthorized') {
                alert('Terjadi kesalahan. Coba lagi.');
                console.error(error);
            }
        }
    });

    const deleteMahasiswa = async (npm) => {
        try {
            const response = await apiFetch(`${ENDPOINT}/${npm}`, { method: 'DELETE' });
            const result = await response.json();
            alert(result.message);
            if (response.ok) fetchMahasiswaData();
        } catch (error) {
            if (error.message !== 'Unauthorized') {
                alert('Gagal menghapus data.');
                console.error(error);
            }
        }
    };

    tableBody.addEventListener('click', (event) => {
        const target = event.target.closest('a');
        if (!target) return;
        const npm = target.dataset.npm;
        if (target.classList.contains('edit-btn')) {
            event.preventDefault();
            openModal('edit', npm);
        }
        if (target.classList.contains('delete-btn')) {
            event.preventDefault();
            if (confirm(`Apakah Anda yakin ingin menghapus mahasiswa dengan NPM ${npm}?`)) {
                deleteMahasiswa(npm);
            }
        }
    });

    importBtn.addEventListener('click', () => importFileInput.click());
    importFileInput.addEventListener('change', async (event) => {
        const file = event.target.files[0];
        if (!file) return;
        const formData = new FormData();
        formData.append('file', file);
        try {
            const response = await apiFetch(`${ENDPOINT}/import`, { method: 'POST', body: formData });
            const result = await response.json();
            let alertMessage = `${result.message}\n\nData Berhasil Ditambahkan: ${result.data_berhasil_ditambahkan}`;
            if (result.catatan_error_data_dilewati && result.catatan_error_data_dilewati.length > 0) {
                alertMessage += `\n\nCatatan (Data Dilewati):\n- ${result.catatan_error_data_dilewati.join('\n- ')}`;
            }
            alert(alertMessage);
            if (response.ok) fetchMahasiswaData();
        } catch (error) {
            if (error.message !== 'Unauthorized') {
                alert('Gagal mengimpor file.');
                console.error(error);
            }
        }
        importFileInput.value = '';
    });

    searchInput.addEventListener('input', () => {
        const searchTerm = searchInput.value.toLowerCase().trim();
        const filteredData = allMahasiswaData.filter(mhs =>
            mhs.npm.toLowerCase().includes(searchTerm) || mhs.nama.toLowerCase().includes(searchTerm)
        );
        processAndDisplayData(filteredData);
    });

    document.querySelectorAll('.data-table th.sortable').forEach(header => {
        header.addEventListener('click', () => {
            const sortKey = header.getAttribute('data-sort-key');
            sortState.order = (sortState.key === sortKey && sortState.order === 'asc') ? 'desc' : 'asc';
            sortState.key = sortKey;
            currentDataView.sort((a, b) => {
                const valA = a[sortKey];
                const valB = b[sortKey];
                const comparison = String(valA).localeCompare(String(valB), undefined, { numeric: true });
                return sortState.order === 'asc' ? comparison : -comparison;
            });
            processAndDisplayData(currentDataView);
        });
    });

    fetchMahasiswaData();
});
