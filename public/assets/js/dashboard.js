document.addEventListener('DOMContentLoaded', () => {
    let allAssessmentData = [];
    const tableBody = document.getElementById('assessment-table-body');
    const searchInput = document.getElementById('search-input');
    const exportBtn = document.querySelector('.export-btn');
    const calculateBtn = document.querySelector('.assess-btn');

    const renderTable = (dataToRender) => {
        tableBody.innerHTML = '';
        if (dataToRender && dataToRender.length > 0) {
            dataToRender.forEach(student => {
                const row = document.createElement('tr');
                const formattedScoreSaw = (parseFloat(student.skor_akhir_saw) * 100).toFixed(2);
                const formattedScoreStandar = (parseFloat(student.skor_akhir_standar) * 100).toFixed(2);
                const scoreForAction = student.skor_akhir_standar ?? student.skor_akhir_saw;
                let actionButtonHtml = scoreForAction < 0.7
                    ? `<a href="#" class="action-btn warning-btn" data-npm="${escapeHtml(student.npm)}"><i class="fa-solid fa-triangle-exclamation"></i> Kirim Peringatan</a>`
                    : `<a class="action-btn disabled-btn" aria-disabled="true"><i class="fa-solid fa-check"></i> Aman</a>`;

                row.innerHTML = `
                    <td>${escapeHtml(student.ranking_saw)}</td>
                    <td>${escapeHtml(student.npm)}</td>
                    <td>${escapeHtml(student.nama)}</td>
                    <td>${formattedScoreSaw}</td>
                    <td>${formattedScoreStandar}</td>
                    <td>${escapeHtml(student.status)}</td>
                    <td>${actionButtonHtml}</td>
                `;
                tableBody.appendChild(row);
            });
        } else {
            tableBody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Data tidak ditemukan.</td></tr>';
        }
    };

const fetchAssessmentData = async () => {
    const tableBody = document.getElementById('assessment-table-body');
    const summaryContainer = document.getElementById('summary-container');

    tableBody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Memuat data...</td></tr>';
    summaryContainer.innerHTML = '';

    try {
        const response = await apiFetch('/hasil-saw');
        if (!response.ok) throw new Error('Gagal mengambil data.');
        const result = await response.json();
        allAssessmentData = result.data || [];
        let belowStandardCount = 0;
        let safeCount = 0;

        allAssessmentData.forEach(student => {
            const scoreForAction = student.skor_akhir_standar ?? student.skor_akhir_saw;
            if (scoreForAction < 0.7) {
                belowStandardCount++;
            } else {
                safeCount++;
            }
        });

        summaryContainer.innerHTML = `
            <p class="summary-text">Jumlah Mahasiswa yang berada dibawah standar: <strong>${belowStandardCount} Orang</strong></p>
            <p class="summary-text">Jumlah Mahasiswa yang aman (diatas standar): <strong>${safeCount} Orang</strong></p>
        `;

        renderTable(allAssessmentData);
    } catch (error) {
        if (error.message !== 'Unauthorized') {
            console.error('Gagal mengambil data penilaian:', error);
            tableBody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Gagal memuat data.</td></tr>';
        }
    }
};

    searchInput.addEventListener('input', () => {
        const searchTerm = searchInput.value.toLowerCase().trim();
        const filteredData = allAssessmentData.filter(student =>
            student.npm.toLowerCase().includes(searchTerm) || student.nama.toLowerCase().includes(searchTerm)
        );
        renderTable(filteredData);
    });

    let sortState = { key: 'ranking', order: 'asc' };
    document.querySelectorAll('.data-table th.sortable').forEach(header => {
        header.addEventListener('click', () => {
            const sortKey = header.getAttribute('data-sort-key');
            sortState.order = (sortState.key === sortKey && sortState.order === 'asc') ? 'desc' : 'asc';
            sortState.key = sortKey;

            allAssessmentData.sort((a, b) => {
                let valA = a[sortKey], valB = b[sortKey];
                const comparison = String(valA).localeCompare(String(valB), undefined, { numeric: true });
                return sortState.order === 'asc' ? comparison : -comparison;
            });
            renderTable(allAssessmentData);
        });
    });

    exportBtn.addEventListener('click', async (event) => {
        event.preventDefault();
        const originalText = exportBtn.innerHTML;
        exportBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Mengekspor...`;
        exportBtn.disabled = true;

        try {
            const response = await apiFetch('/hasil-saw/export');
            if (!response.ok) throw new Error('Gagal mengekspor data.');

            const disposition = response.headers.get('content-disposition');
            let filename = 'Hasil Penilaian Mahasiswa Menggunakan Metode SAW.xlsx';
            if (disposition && disposition.includes('attachment')) {
                const filenameMatch = disposition.match(/filename="?([^"]+)"?/);
                if (filenameMatch && filenameMatch[1]) filename = filenameMatch[1];
            }

            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.style.display = 'none';
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        } catch (error) {
            if (error.message !== 'Unauthorized') {
                console.error('Error saat ekspor:', error);
                alert('Gagal mengekspor file. Silakan coba lagi.');
            }
        } finally {
            exportBtn.innerHTML = originalText;
            exportBtn.disabled = false;
        }
    });

    calculateBtn.addEventListener('click', async (event) => {
        event.preventDefault();
        if (!confirm('Apakah Anda yakin ingin melakukan perhitungan ulang penilaian?')) return;

        const originalText = calculateBtn.innerHTML;
        calculateBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Memproses...`;
        calculateBtn.disabled = true;

        try {
            const response = await apiFetch('/hasil-saw/calculate', { method: 'POST' });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Gagal melakukan perhitungan.');

            alert(result.message || 'Perhitungan berhasil diselesaikan!');
            fetchAssessmentData();
        } catch (error) {
            if (error.message !== 'Unauthorized') {
                console.error('Error saat kalkulasi:', error);
                alert(`Terjadi kesalahan: ${error.message}`);
            }
        } finally {
            calculateBtn.innerHTML = originalText;
            calculateBtn.disabled = false;
        }
    });

    tableBody.addEventListener('click', async (event) => {
        const target = event.target.closest('.warning-btn');
        if (!target || target.disabled) return;
        event.preventDefault();

        const npm = target.dataset.npm;
        const originalText = target.innerHTML;
        target.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Mengirim...`;
        target.disabled = true;

        try {
            const response = await apiFetch(`/hasil-saw/send-warning/${npm}`, { method: 'POST' });
            const result = await response.json();
            alert(result.message);
        } catch (error) {
            if (error.message !== 'Unauthorized') {
                console.error('Gagal mengirim peringatan:', error);
                alert('Gagal mengirim email peringatan.');
            }
        } finally {
            target.innerHTML = originalText;
            target.disabled = false;
        }
    });

    fetchAssessmentData();
});
