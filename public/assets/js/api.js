async function apiFetch(endpoint, options = {}) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const response = await fetch(endpoint, {
        ...options,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            ...options.headers,
        },
    });

    if (response.status === 405 || response.status === 419) {
        alert('Sesi Anda telah berakhir. Silakan login kembali.');
        window.location.href = '/login';
        throw new Error('Unauthorized');
    }

    return response;
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}
