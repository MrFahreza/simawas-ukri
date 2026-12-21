document.addEventListener('DOMContentLoaded', () => {
    const sidebarToggleBtn = document.getElementById('sidebar-toggle');
    const dashboardContainer = document.querySelector('.dashboard-container');

    if (sidebarToggleBtn && dashboardContainer) {
        sidebarToggleBtn.addEventListener('click', () => {
            dashboardContainer.classList.toggle('sidebar-collapsed');
        });
    }

    const logoutLink = document.querySelector('.logout-item a');
    if (logoutLink) {
        logoutLink.addEventListener('click', async (event) => {
            event.preventDefault();

            try {
                await apiFetch('/logout', { method: 'POST' });
            } catch (error) {
                if (error.message === 'Unauthorized') return;
            }

            alert('Anda telah berhasil logout.');
            window.location.href = logoutLink.href;
        });
    }
});
