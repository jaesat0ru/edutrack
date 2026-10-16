// Drag and drop for the EduTrack board. Cards the user cannot move are not draggable.
document.addEventListener('DOMContentLoaded', () => {
    const board = document.querySelector('[data-board]');

    if (!board) return;

    const token = board.dataset.csrf;
    let dragged = null;

    function toast(message) {
        const note = document.createElement('div');
        note.className = 'eu-board-toast';
        note.setAttribute('role', 'status');
        note.textContent = message;
        document.body.appendChild(note);
        setTimeout(() => note.remove(), 4000);
    }

    function refresh() {
        board.querySelectorAll('.eu-board__col').forEach(col => {
            const count = col.querySelectorAll('[data-task]').length;
            col.querySelector('[data-count]').textContent = String(count);
            col.querySelector('[data-empty]').hidden = count > 0;
        });
    }

    board.addEventListener('dragstart', event => {
        const card = event.target.closest('[data-task]');

        if (!card || card.getAttribute('draggable') !== 'true') return;

        dragged = card;
        card.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', card.dataset.statusUrl);
    });

    board.addEventListener('dragend', () => {
        dragged?.classList.remove('is-dragging');
        board.querySelectorAll('.is-over').forEach(col => col.classList.remove('is-over'));
        dragged = null;
    });

    board.addEventListener('dragover', event => {
        const col = event.target.closest('.eu-board__col');

        if (!col || !dragged) return;

        event.preventDefault();
        board.querySelectorAll('.is-over').forEach(other => other.classList.remove('is-over'));
        col.classList.add('is-over');
    });

    board.addEventListener('drop', async event => {
        const col = event.target.closest('.eu-board__col');

        if (!col || !dragged) return;

        event.preventDefault();
        col.classList.remove('is-over');

        const card = dragged;
        const from = card.parentElement;
        const status = col.dataset.status;

        if (from.closest('.eu-board__col') === col) return;

        try {
            const response = await fetch(card.dataset.statusUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({ status }),
            });

            if (!response.ok) {
                const data = await response.json().catch(() => ({}));
                toast(data.message || 'This task cannot be moved there.');
                return;
            }

            col.querySelector('[data-list]').appendChild(card);
            refresh();
        } catch (error) {
            toast('Could not reach the server. Try again.');
        }
    });
});
