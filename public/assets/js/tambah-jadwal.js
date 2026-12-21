document.addEventListener('DOMContentLoaded', () => {
    const ENDPOINT = '/jadwal';
    let allJadwalData = [];

    const tableBody = document.getElementById('jadwal-table-body');
    const modal = document.getElementById('jadwal-modal');
    const form = document.getElementById('jadwal-form');
    const addBtn = document.querySelector('.add-btn');
    const closeModalBtn = document.querySelector('.close-btn');

    const datePickerInput = document.getElementById('run_date_picker');
    const timePickerInput = document.getElementById('run_time_picker');

    flatpickr(datePickerInput, {
        "locale": "id",
        altInput: true,
        altFormat: "j F Y",
        dateFormat: "Y-m-d",
        minDate: new Date().fp_incr(1)
    });

    flatpickr(timePickerInput, {
        enableTime: true,
        noCalendar: true,
        dateFormat: "H:i",
        time_24hr: true
    });

    const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' });
    const formatTime = (dateString) => new Date(dateString).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' }) + ' WIB';
    const formatRunDate = (dateString) => `${formatDate(dateString)} | ${formatTime(dateString)}`;

    const renderTable = (data) => {
        tableBody.innerHTML = '';
        if (data.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center;">Tidak ada jadwal.</td></tr>`;
            return;
        }
        data.forEach(jadwal => {
            const row = document.createElement('tr');
            const statusIcon = jadwal.status
                ? '<i class="fa-solid fa-circle-check status-true"></i>'
                : '<i class="fa-regular fa-circle status-false"></i>';
            row.innerHTML = `
                <td>${formatDate(jadwal.created_at)}</td>
                <td>${formatTime(jadwal.created_at)}</td>
                <td>${escapeHtml(jadwal.period_name)}</td>
                <td>${formatRunDate(jadwal.run_date)}</td>
                <td style="text-align:center;">${statusIcon}</td>
                <td>
                    <a href="#" class="action-btn delete-btn" title="Hapus Jadwal" data-job-id="${escapeHtml(jadwal._id)}" data-run-date="${jadwal.run_date}">
                        <i class="fa-solid fa-trash"></i>
                    </a>
                </td>
            `;
            tableBody.appendChild(row);
        });
    };

    const fetchJadwalData = async () => {
        tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center;">Memuat jadwal...</td></tr>`;
        try {
            const response = await apiFetch(ENDPOINT);
            if (!response.ok) throw new Error('Gagal memuat jadwal.');
            const result = await response.json();
            allJadwalData = result.data || [];
            renderTable(allJadwalData);
        } catch (error) {
            if(error.message !== 'Unauthorized') tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center;">${escapeHtml(error.message)}</td></tr>`;
        }
    };

    const openModal = () => {
        form.reset();

        modal.style.display = 'block';
    };
    const closeModal = () => modal.style.display = 'none';

    addBtn.addEventListener('click', openModal);
    closeModalBtn.addEventListener('click', closeModal);
    window.addEventListener('click', (event) => { if (event.target == modal) closeModal(); });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const period_name = document.getElementById('period_name').value;
        const dateValue = document.getElementById('run_date_picker').value;
        const timeValue = document.getElementById('run_time_picker').value;

        const run_date = `${dateValue}T${timeValue}:00`;

        try {
            const response = await apiFetch(ENDPOINT, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ run_date, period_name })
            });
            const result = await response.json();
            alert(result.message);
            if (response.ok) {
                closeModal();
                fetchJadwalData();
            }
        } catch (error) {
            if(error.message !== 'Unauthorized') alert('Gagal membuat jadwal.');
        }
    });

    tableBody.addEventListener('click', async (event) => {
        const target = event.target.closest('.delete-btn');
        if (!target) return;
        event.preventDefault();

        const jobId = target.dataset.jobId;
        const runDateStr = target.dataset.runDate;

        if (new Date(runDateStr) < new Date()) {
            alert('Jadwal yang sudah lewat tidak dapat dihapus.');
            return;
        }

        if (confirm(`Apakah Anda yakin ingin menghapus jadwal ini?`)) {
            try {
                const response = await apiFetch(`${ENDPOINT}/${jobId}`, { method: 'DELETE' });
                const result = await response.json();
                alert(result.message);
                if(response.ok) fetchJadwalData();
            } catch (error) {
                if(error.message !== 'Unauthorized') alert('Gagal menghapus jadwal.');
            }
        }
    });

    fetchJadwalData();
});
