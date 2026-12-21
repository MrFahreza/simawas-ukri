document.addEventListener('DOMContentLoaded', () => {
    const resetForm = document.getElementById('reset-form');

    resetForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const usernameInput = document.getElementById('username');
        const submitButton = document.querySelector('.reset-button');
        const username = usernameInput.value;

        if (!username) {
            alert('Username wajib diisi.');
            return;
        }

        const originalButtonText = submitButton.textContent;
        submitButton.textContent = 'MENGIRIM...';
        submitButton.disabled = true;

        try {
            const response = await apiFetch('/forgot-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ username: username })
            });

            const result = await response.json();
            alert(result.message);

            if (response.ok) {
                resetForm.reset();
            }

        } catch (error) {
            console.error('Error saat reset password:', error);
            alert('Terjadi kesalahan. Silakan coba lagi.');
        } finally {
            submitButton.textContent = originalButtonText;
            submitButton.disabled = false;
        }
    });
});
