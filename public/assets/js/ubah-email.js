document.addEventListener('DOMContentLoaded', () => {
    const emailForm = document.getElementById('email-form');
    const passwordInput = document.getElementById('current-password');
    const toggleIcon = document.getElementById('toggle-password');

    if (toggleIcon) {
        toggleIcon.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            toggleIcon.classList.toggle('fa-eye', !isPassword);
            toggleIcon.classList.toggle('fa-eye-slash', isPassword);
        });
    }

    const isValidEmail = (email) => {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    };

    emailForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const newEmailInput = document.getElementById('admin-email');
        const submitButton = document.querySelector('.save-btn');

        const newEmail = newEmailInput.value;
        const password = passwordInput.value;

        if (!newEmail || !password) {
            alert('Semua field wajib diisi.');
            return;
        }

        if (!isValidEmail(newEmail)) {
            alert('Format email tidak valid. Mohon masukkan alamat email yang benar.');
            return;
        }

        const originalButtonText = submitButton.innerHTML;
        submitButton.innerHTML = 'Menyimpan...';
        submitButton.disabled = true;

        try {
            const body = {
                new_email: newEmail,
                password: password
            };

            const response = await apiFetch('/change-email', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(body)
            });

            const result = await response.json();
            alert(result.message);

            if (response.ok) {
                emailForm.reset();
            }

        } catch (error) {
            if (error.message !== 'Unauthorized') {
                console.error('Gagal mengubah email:', error);
                alert('Terjadi kesalahan saat mengubah email. Silakan coba lagi.');
            }
        } finally {
            submitButton.innerHTML = originalButtonText;
            submitButton.disabled = false;
        }
    });
});
