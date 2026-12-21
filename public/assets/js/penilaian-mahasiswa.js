document.addEventListener('DOMContentLoaded', () => {
    const PENILAIAN_ENDPOINT = '/penilaian';
    const MAHASISWA_ENDPOINT = '/mahasiswa';

    let allPenilaianData = [];
    let allMahasiswaList = [];
    let currentDataView = [];

    let currentPage = 1;
    const itemsPerPage = 10;

    let sortState = { key: null, order: 'asc' };

    const tableBody = document.getElementById('penilaian-table-body');
    const paginationControls = document.getElementById('pagination-controls');
    const modal = document.getElementById('penilaian-modal');
    const modalTitle = document.getElementById('modal-title');
    const form = document.getElementById('penilaian-form');
    const closeModalBtn = document.querySelector('.close-btn');
    const addBtn = document.querySelector('.add-btn');
    const importBtn = document.querySelector('.import-btn');
    const importFileInput = document.getElementById('import-file-input');
    const searchInput = document.getElementById('search-input');

    const formatDateToWIB = (dateString) => {
        if (!dateString) return '-';
        const date = new Date(dateString);
        return `${date.toLocaleDateString('id-ID', {day:'numeric',month:'long',year:'numeric',timeZone:'Asia/Jakarta'})} | ${date.toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',hour12:false,timeZone:'Asia/Jakarta'})} WIB`;
    };

    const renderTable = () => {
        tableBody.innerHTML = '';

        const startIndex = (currentPage - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;
        const paginatedData = currentDataView.slice(startIndex, endIndex);

        if (paginatedData.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="8" style="text-align:center;">Tidak ada data.</td></tr>`;
            return;
        }
        paginatedData.forEach(p => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${escapeHtml(p.npm)}</td>
                <td>${escapeHtml(p.nama)}</td>
                <td>${p.keaktifan_organisasi.toFixed(2)}</td>
                <td>${p.ipk.toFixed(2)}</td>
                <td>${(p.persentase_kehadiran * 100).toFixed(0)}%</td>
                <td>${formatDateToWIB(p.created_at)}</td>
                <td>${formatDateToWIB(p.updated_at)}</td>
                <td>
                    <a href="#" class="action-btn edit-btn" title="Edit" data-npm="${escapeHtml(p.npm)}"><i class="fa-solid fa-pencil"></i></a>
                    <a href="#" class="action-btn delete-btn" title="Hapus" data-npm="${escapeHtml(p.npm)}"><i class="fa-solid fa-trash"></i></a>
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
        prevButton.textContent = '« Sebelumnya';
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
        nextButton.textContent = 'Berikutnya »';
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

    const fetchAllStudents = async () => {
        try {
            const response = await apiFetch(MAHASISWA_ENDPOINT);
            if (!response.ok) throw new Error('Gagal memuat daftar mahasiswa.');
            const result = await response.json();
            allMahasiswaList = result.data || [];
        } catch (error) {
            if (error.message !== 'Unauthorized') {
                console.error(error);
                alert('Gagal memuat daftar mahasiswa untuk form.');
            }
        }
    };

    const fetchPenilaianData = async () => {
        tableBody.innerHTML = `<tr><td colspan="8" style="text-align:center;">Memuat data...</td></tr>`;
        try {
            const response = await apiFetch(PENILAIAN_ENDPOINT);
            if (!response.ok) throw new Error('Gagal memuat data penilaian.');
            const result = await response.json();
            allPenilaianData = result.data || [];
            processAndDisplayData(allPenilaianData);
        } catch (error) {
            if (error.message !== 'Unauthorized') {
                console.error(error);
                tableBody.innerHTML = `<tr><td colspan="8" style="text-align:center;">${escapeHtml(error.message)}</td></tr>`;
            }
        }
    };

    const openModal = (mode = 'add', npm = null) => {
        form.reset();
        document.getElementById('form-mode').value = mode;
        const npmSelect = document.getElementById('npm');
        modalTitle.textContent = mode === 'edit' ? 'Edit Penilaian' : 'Tambah Penilaian';

        if (mode === 'edit') {
            npmSelect.disabled = true;
            const p = allPenilaianData.find(item => item.npm === npm);
            if(p) {
                npmSelect.innerHTML = `<option value="${escapeHtml(p.npm)}">${escapeHtml(p.npm)} - ${escapeHtml(p.nama)}</option>`;
                document.getElementById('jabatan_struktur').value = p.jabatan_struktur;
                document.getElementById('keterlibatan_program_kerja').value = p.keterlibatan_program_kerja;
                document.getElementById('penilaian_kinerja').value = p.penilaian_kinerja;
                document.getElementById('keikutsertaan_lomba').value = p.keikutsertaan_lomba;
                document.getElementById('ipk').value = p.ipk;
                document.getElementById('persentase_kehadiran').value = Number((p.persentase_kehadiran * 100).toFixed(2));
            }
        } else {
            npmSelect.disabled = false;
            npmSelect.innerHTML = '<option value="">-- Pilih Mahasiswa --</option>';
            const existingNpms = allPenilaianData.map(p => p.npm);
            const availableStudents = allMahasiswaList.filter(s => !existingNpms.includes(s.npm));
            if (availableStudents.length > 0) {
                availableStudents.forEach(student => {
                    npmSelect.appendChild(new Option(`${escapeHtml(student.npm)} - ${student.nama}`, student.npm));
                });
            } else {
                npmSelect.innerHTML = '<option value="">Semua mahasiswa sudah dinilai.</option>';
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
        const data = {
            jabatan_struktur: parseInt(document.getElementById('jabatan_struktur').value),
            keterlibatan_program_kerja: parseInt(document.getElementById('keterlibatan_program_kerja').value),
            penilaian_kinerja: parseInt(document.getElementById('penilaian_kinerja').value),
            keikutsertaan_lomba: parseInt(document.getElementById('keikutsertaan_lomba').value),
            ipk: parseFloat(document.getElementById('ipk').value),
            persentase_kehadiran: parseFloat(document.getElementById('persentase_kehadiran').value),
        };

        let url = PENILAIAN_ENDPOINT;
        let method = 'POST';
        if (mode === 'edit') {
            url = `${PENILAIAN_ENDPOINT}/${npm}`;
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
                fetchPenilaianData();
            }
        } catch (error) {
            if (error.message !== 'Unauthorized') {
                alert('Terjadi kesalahan.');
                console.error(error);
            }
        }
    });

    const deletePenilaian = async (npm) => {
        try {
            const response = await apiFetch(`${PENILAIAN_ENDPOINT}/${npm}`, { method: 'DELETE' });
            const result = await response.json();
            alert(result.message);
            if (response.ok) fetchPenilaianData();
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
            if (confirm(`Yakin ingin menghapus penilaian untuk NPM ${npm}?`)) {
                deletePenilaian(npm);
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
        const response = await apiFetch(`${PENILAIAN_ENDPOINT}/import`, {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Terjadi kesalahan saat impor.');
        }
        let alertMessage = result.message;
        const errors = result.details.data_dilewati_errors;
        if (errors && errors.length > 0) {
            const errorDetails = errors.join('\n- ');
            alertMessage += `\n\nCatatan Data yang Dilewati:\n- ${errorDetails}`;
        }
        alert(alertMessage);

        fetchPenilaianData();

    } catch (error) {
        console.error('Error saat impor:', error);
        alert(`Gagal mengimpor file: ${error.message}`);
    } finally {
        importFileInput.value = '';
    }
});

    searchInput.addEventListener('input', () => {
        const searchTerm = searchInput.value.toLowerCase().trim();
        const filteredData = allPenilaianData.filter(p =>
            p.npm.toLowerCase().includes(searchTerm) || p.nama.toLowerCase().includes(searchTerm)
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

    const initializePage = async () => {
        await fetchAllStudents();
        await fetchPenilaianData();
    };

    initializePage();
});
