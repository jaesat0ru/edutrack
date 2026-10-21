// Plagiarism checker: compare two groups of a class, or every pair in the class.
// Results are built with textContent only, so text from a PDF can never run as HTML.
document.addEventListener('DOMContentLoaded', () => {
    const section = document.querySelector('#compare');
    const classSelect = document.querySelector('#pc-class');
    const results = document.querySelector('#pc-results');
    const message = document.querySelector('#pc-message');
    if (!section || !classSelect || !results) return;

    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    };

    const currentClass = () => section.querySelector(`.pc-class[data-class-id="${classSelect.value}"]`);

    const riskPill = (risk, score) => el('span', `pc-pill pc-pill--${risk.toLowerCase()}`, `${Math.round(score)}% · ${risk}`);

    function say(text, success = false) {
        message.textContent = text;
        message.classList.toggle('form-message--success', success);
    }

    async function getJson(url) {
        const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'The comparison could not be completed. Please try again.');
        }
        return data;
    }

    function busy(button, on, label) {
        button.disabled = on;
        if (on) {
            button.dataset.label = button.textContent;
            button.textContent = label;
        } else if (button.dataset.label) {
            button.textContent = button.dataset.label;
        }
    }

    function showPair(data) {
        const card = el('div', 'pc-result');
        const head = el('div', 'pc-result__head');
        head.append(el('h3', '', `${data.left.name} vs ${data.right.name}`), riskPill(data.risk, data.score));
        card.append(head);

        const shares = el('div', 'pc-shares');
        [[data.left, data.left_share], [data.right, data.right_share]].forEach(([group, share]) => {
            const box = el('div', 'pc-share');
            box.append(el('strong', '', `${Math.round(share)}%`), el('span', '', `of ${group.name}'s PDF ("${group.file}") is in matching passages`));
            shares.append(box);
        });
        card.append(shares);

        card.append(el('h4', 'pc-result__sub', data.passages.length
            ? `Matching passages (${data.passages.length}${data.passages.length === 20 ? ', longest first' : ''})`
            : 'Matching passages'));

        if (data.passages.length === 0) {
            card.append(el('p', 'pc-empty', 'No passage of 8 or more words appears in both PDFs.'));
        } else {
            const list = el('ol', 'pc-passages');
            data.passages.forEach(text => list.append(el('li', '', text)));
            card.append(list);
        }

        card.append(el('p', 'pc-hint', 'A high score with long matching passages is worth a closer look. Short common phrases (titles, headings) are normal.'));
        results.replaceChildren(card);
    }

    function showClass(data, groupsInClass) {
        const card = el('div', 'pc-result');
        card.append(el('h3', '', 'Every pair in this class'));

        if (data.pairs.length === 0) {
            card.append(el('p', 'pc-empty', 'At least two groups need a PDF before they can be compared.'));
        } else {
            const table = el('table', 'pc-table');
            const head = el('thead');
            const headRow = el('tr');
            ['Groups', 'Similarity', ''].forEach(text => headRow.append(el('th', '', text)));
            head.append(headRow);
            const body = el('tbody');

            data.pairs.forEach(pair => {
                const row = el('tr');
                row.append(el('td', '', `${pair.left.name} ↔ ${pair.right.name}`));
                const scoreCell = el('td');
                scoreCell.append(riskPill(pair.risk, pair.score));
                row.append(scoreCell);
                const actionCell = el('td', 'pc-table__action');
                const button = el('button', 'pc-btn pc-btn--small pc-btn--ghost', 'See matches');
                button.type = 'button';
                button.addEventListener('click', () => comparePair(pair.left.id, pair.right.id, button));
                actionCell.append(button);
                row.append(actionCell);
                body.append(row);
            });

            table.append(head, body);
            card.append(table);
        }

        if (data.missing.length > 0) {
            card.append(el('p', 'pc-hint', `Not compared (no PDF yet): ${data.missing.join(', ')}.`));
        }

        results.replaceChildren(card);
    }

    async function comparePair(left, right, button) {
        if (String(left) === String(right)) {
            say('Choose two different groups.');
            return;
        }
        busy(button, true, 'Comparing…');
        say('');
        try {
            const url = new URL(section.dataset.compareUrl, window.location.origin);
            url.searchParams.set('left', left);
            url.searchParams.set('right', right);
            showPair(await getJson(url));
        } catch (error) {
            say(error.message);
        } finally {
            busy(button, false);
        }
    }

    // The last class chosen is remembered in this browser, so a refresh stays on it.
    const storageKey = 'edutrack.plagiarismClass';
    const hasClass = id => [...classSelect.options].some(option => option.value === String(id));

    function openClass(id) {
        if (!hasClass(id)) return;
        classSelect.value = String(id);
        section.querySelectorAll('.pc-class').forEach(block => { block.hidden = block.dataset.classId !== classSelect.value; });
        results.replaceChildren();
        say('');
        try { localStorage.setItem(storageKey, classSelect.value); } catch (error) { /* storage blocked: nothing to remember */ }
    }

    classSelect.addEventListener('change', () => openClass(classSelect.value));

    // A link with ?class= (from the class page) wins; otherwise reopen the remembered class.
    if (!new URLSearchParams(window.location.search).has('class')) {
        let remembered = null;
        try { remembered = localStorage.getItem(storageKey); } catch (error) { /* storage blocked */ }
        if (remembered && remembered !== classSelect.value) openClass(remembered);
    } else {
        openClass(classSelect.value);
    }

    // After "Check PDF", reload just the class tables so "PDF used" shows the new file.
    // The Group A / Group B choices are kept when those groups are still listed.
    async function refreshTables() {
        const url = new URL(window.location.href);
        url.searchParams.set('class', classSelect.value);
        url.hash = '';

        try {
            const response = await fetch(url, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
            if (!response.ok) return;
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');

            section.querySelectorAll('.pc-class').forEach(block => {
                const fresh = page.querySelector(`.pc-class[data-class-id="${block.dataset.classId}"]`);
                if (!fresh) return;

                const picked = {};
                block.querySelectorAll('[data-pick]').forEach(select => { picked[select.dataset.pick] = select.value; });
                block.innerHTML = fresh.innerHTML;
                block.querySelectorAll('[data-pick]').forEach(select => {
                    const value = picked[select.dataset.pick];
                    if (value && [...select.options].some(option => option.value === value)) select.value = value;
                });
            });
        } catch (error) {
            // Not refreshed: the table updates on the next page load instead.
        }
    }

    document.addEventListener('plagiarism:checked', refreshTables);

    // Choosing a group in the sidebar also switches to that group's class.
    document.querySelectorAll('.group-item[data-class-id]').forEach(item => {
        item.addEventListener('click', () => {
            if (item.dataset.classId && item.dataset.classId !== classSelect.value) openClass(item.dataset.classId);
        });
    });

    section.addEventListener('click', async event => {
        const block = currentClass();
        if (!block) return;

        const pairButton = event.target.closest('[data-compare-pair]');
        if (pairButton) {
            comparePair(block.querySelector('[data-pick="left"]').value, block.querySelector('[data-pick="right"]').value, pairButton);
            return;
        }

        const classButton = event.target.closest('[data-compare-class]');
        if (classButton) {
            busy(classButton, true, 'Checking…');
            say('');
            try {
                showClass(await getJson(section.dataset.classUrl.replace('__ID__', classSelect.value)));
            } catch (error) {
                say(error.message);
            } finally {
                busy(classButton, false);
            }
        }
    });
});
