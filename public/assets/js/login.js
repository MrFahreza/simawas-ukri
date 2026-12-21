document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('login-form');
    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const username = document.getElementById('username').value;
        const password = document.getElementById('password').value;
        const loginButton = document.querySelector('.login-button');

        loginButton.disabled = true;
        loginButton.textContent = 'LOADING...';

        try {
            const response = await apiFetch('/login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ username, password }),
            });

            const data = await response.json();

            if (response.ok) {
                alert(data.message);
                window.location.href = '/dashboard';
            } else {
                alert(`Login Gagal: ${data.message || 'Terjadi kesalahan'}`);
            }
        } catch (error) {
            if (error.message !== 'Unauthorized') {
                console.error('Error saat login:', error);
                alert('Tidak dapat terhubung ke server. Periksa koneksi Anda.');
            }
        } finally {
            loginButton.disabled = false;
            loginButton.textContent = 'LOGIN';
        }
    });

    const togglePasswordIcon = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    if (togglePasswordIcon) {
        togglePasswordIcon.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            togglePasswordIcon.classList.toggle('fa-eye-slash', isPassword);
            togglePasswordIcon.classList.toggle('fa-eye', !isPassword);
        });
    }
});
