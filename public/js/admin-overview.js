// Admin dashboard calendar.
// - Clicking a day lists the task deadlines on that day.
// - The month arrows swap only the calendar, so the page does not reload or jump.
//   (Without JavaScript the arrows still work as normal links.)
(() => {
    function line(tag, className, text) {
        const el = document.createElement(tag);
        if (className) el.className = className;
        el.textContent = text;
        return el;
    }

    function showDay(calendar, button) {
        const deadlines = JSON.parse(calendar.dataset.deadlines || '{}');
        const hasAny = Object.keys(deadlines).length > 0;
        const items = deadlines[button.dataset.day] || [];
        const box = calendar.querySelector('[data-ao-due]');

        calendar.querySelectorAll('.ao-day--selected').forEach(day => day.classList.remove('ao-day--selected'));
        button.classList.add('ao-day--selected');

        const title = line('p', 'ao-due__title', `Due ${button.dataset.day} ${calendar.dataset.monthLabel} `);
        if (items.length > 0) {
            title.append(line('span', 'ao-due__count', `${items.length} ${items.length === 1 ? 'task' : 'tasks'}`));
        }

        const list = line('div', 'ao-due__list', '');
        if (items.length === 0) {
            list.append(line('p', 'ao-due__none', hasAny ? 'Nothing is due on this day.' : 'No task deadlines this month.'));
        }
        items.forEach(item => {
            const row = line('p', 'ao-due__item' + (item.done ? ' ao-due__item--done' : ''), '');
            row.append(line('strong', '', item.title), line('small', '', item.group + (item.done ? ' · Done' : '')));
            list.append(row);
        });

        box.replaceChildren(title, list);
    }

    async function changeMonth(calendar, link) {
        calendar.setAttribute('aria-busy', 'true');
        const url = link.href.split('#')[0];

        try {
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error(response.statusText);

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fresh = page.querySelector('[data-ao-calendar]');
            if (!fresh) throw new Error('Calendar not found');

            calendar.replaceWith(fresh);
            history.replaceState(null, '', url);
        } catch (error) {
            window.location.href = link.href; // fall back to a normal page load
        }
    }

    document.addEventListener('click', event => {
        const calendar = event.target.closest('[data-ao-calendar]');
        if (!calendar) return;

        const day = event.target.closest('.ao-day');
        if (day) {
            showDay(calendar, day);
            return;
        }

        const nav = event.target.closest('.ao-cal-nav');
        if (nav) {
            event.preventDefault();
            changeMonth(calendar, nav);
        }
    });
})();
