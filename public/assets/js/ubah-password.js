document.addEventListener('DOMContentLoaded', () => {
    const passwordForm = document.getElementById('password-form');

    document.querySelectorAll('.toggle-password').forEach(icon => {
        icon.addEventListener('click', () => {
            const passwordInput = icon.previousElementSibling;
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';

            icon.classList.toggle('fa-eye', !isPassword);
            icon.classList.toggle('fa-eye-slash', isPassword);
        });
    });

    passwordForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const oldPasswordInput = document.getElementById('current-password');
        const newPasswordInput = document.getElementById('new-password');
        const confirmPasswordInput = document.getElementById('confirm-password');
        const submitButton = document.querySelector('.save-btn');

        const oldPassword = oldPasswordInput.value;
        const newPassword = newPasswordInput.value;
        const confirmPassword = confirmPasswordInput.value;

        if (!oldPassword || !newPassword || !confirmPassword) {
            alert('Semua field wajib diisi.');
            return;
        }

        if (newPassword !== confirmPassword) {
            alert('Password baru dan konfirmasi password tidak cocok.');
            return;
        }

        const originalButtonText = submitButton.innerHTML;
        submitButton.innerHTML = 'Menyimpan...';
        submitButton.disabled = true;

        try {
            const body = {
                old_password: oldPassword,
                new_password: newPassword
            };

            const response = await apiFetch('/change-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(body)
            });

            const result = await response.json();

            if (response.ok) {
                alert(result.message || 'Password berhasil diubah.');
                passwordForm.reset();
            } else {
                alert(result.message || 'Terjadi kesalahan. Silakan coba lagi.');
            }

        } catch (error) {
            if (error.message !== 'Unauthorized') {
                console.error('Gagal mengubah password:', error);
                alert('Terjadi kesalahan jaringan atau server. Silakan coba lagi.');
            }
        } finally {
            submitButton.innerHTML = originalButtonText;
            submitButton.disabled = false;
        }
    });
});
