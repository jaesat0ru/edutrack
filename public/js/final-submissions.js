// "Check similarity" buttons for the final files submitted by team leaders.
document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('[data-final-check]');
    const message = document.querySelector('#final-message');
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    buttons.forEach(button => {
        button.addEventListener('click', async () => {
            button.disabled = true;
            const label = button.textContent;
            button.textContent = 'Checking...';
            message.textContent = '';

            try {
                const response = await fetch(window.location.origin + '/plagiarism/check', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({ report_id: Number(button.dataset.finalCheck) }),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    message.textContent = data.check?.details?.error || data.message || 'The check could not be completed.';
                    button.disabled = false;
                    button.textContent = label;
                    return;
                }

                window.location.reload();
            } catch (error) {
                message.textContent = 'Could not reach the server. Try again.';
                button.disabled = false;
                button.textContent = label;
            }
        });
    });
});
