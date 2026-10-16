<script>
    // Open/close the purple popups (same behaviour as the old dashboard popups).
    document.querySelectorAll('[data-open-modal]').forEach(button => {
        button.addEventListener('click', () => {
            document.getElementById(button.dataset.openModal).hidden = false;
        });
    });
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.querySelector('[data-close-modal]')?.addEventListener('click', () => overlay.hidden = true);
        overlay.addEventListener('click', event => {
            if (event.target === overlay) overlay.hidden = true;
        });
    });
    // Choosing someone as team leader also ticks them as a student.
    document.querySelectorAll('.lc-modal-choice input[name="team_leader_id"]').forEach(radio => {
        radio.addEventListener('change', () => {
            const member = radio.closest('.lc-modal-choice').querySelector('[data-member]');
            if (member) member.checked = true;
        });
    });
</script>
