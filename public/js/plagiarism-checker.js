document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('#plagiarism-form');
    const fileInput = document.querySelector('#pdf-file');
    const dropzone = document.querySelector('#dropzone');
    const chooseFileButton = document.querySelector('#choose-file');
    const fileName = document.querySelector('#file-name');
    const workgroupInput = document.querySelector('#selected-workgroup');
    const generateButton = document.querySelector('#generate-button');
    const message = document.querySelector('#form-message');
    const resultsList = document.querySelector('#results-list');
    const gauge = document.querySelector('#gauge');
    const gaugeNeedle = document.querySelector('#gauge-needle');
    const gaugeValue = document.querySelector('#gauge-value');
    const groupItems = [...document.querySelectorAll('.group-item')];
    const searchInput = document.querySelector('#group-search');
    const subjectFilter = document.querySelector('#subject-filter');

    const maxFileSize = 5 * 1024 * 1024;
    const scanOverlay = document.querySelector('#scan-overlay');
    const scanSteps = [...document.querySelectorAll('[data-scan-step]')];
    let scanTimer = null;

    // The server does the whole check in one request, so the steps only show progress while waiting.
    function startScan() {
        if (!scanOverlay) return;
        let step = 0;
        const mark = () => scanSteps.forEach((item, index) => {
            item.classList.toggle('scan-steps__item--done', index < step);
            item.classList.toggle('scan-steps__item--active', index === step);
        });
        mark();
        scanOverlay.hidden = false;
        scanTimer = setInterval(() => {
            if (step < scanSteps.length - 1) {
                step += 1;
                mark();
            }
        }, 900);
    }

    function stopScan() {
        clearInterval(scanTimer);
        if (scanOverlay) scanOverlay.hidden = true;
    }

    function showMessage(text, success = false) {
        message.textContent = text;
        message.classList.toggle('form-message--success', success);
    }

    function useFile(file) {
        if (!file) return;
        if (!file.name.toLowerCase().endsWith('.pdf') || file.type && file.type !== 'application/pdf') {
            fileInput.value = '';
            fileName.textContent = 'PDF files only';
            showMessage('Choose a PDF file.');
            return;
        }
        if (file.size > maxFileSize) {
            fileInput.value = '';
            fileName.textContent = 'PDF only · Up to 5 MB';
            showMessage('The PDF must not be larger than 5 MB.');
            return;
        }
        fileName.textContent = file.name;
        showMessage('');
    }

    function updateGauge(rawScore) {
        if (rawScore === null || rawScore === undefined || rawScore === '') {
            gauge.dataset.score = '';
            gauge.setAttribute('aria-label', 'No similarity score available');
            gaugeNeedle.hidden = true;
            gaugeValue.setAttribute('x', '120');
            gaugeValue.setAttribute('y', '82');
            gaugeValue.textContent = 'N/A';
            return;
        }

        const score = Math.max(0, Math.min(100, Number(rawScore) || 0));
        gauge.dataset.score = String(score);
        gauge.setAttribute('aria-label', `Latest similarity score ${Math.round(score)} percent`);
        gaugeNeedle.hidden = false;
        gaugeNeedle.setAttribute('transform', `rotate(${score * 1.8 - 90} 120 122)`);
        const scoreAngle = (180 - score * 1.8) * Math.PI / 180;
        gaugeValue.setAttribute('x', String(120 + Math.cos(scoreAngle) * 82));
        gaugeValue.setAttribute('y', String(115 - Math.sin(scoreAngle) * 82));
        gaugeValue.textContent = `${Math.round(score)}%`;
    }

    function addResult(check, groupName, reportTitle) {
        document.querySelector('#empty-results')?.remove();
        const row = document.createElement('article');
        row.className = 'result-row';

        const date = document.createElement('time');
        date.className = 'result-date';
        const now = new Date();
        date.dateTime = now.toISOString();
        const dateText = document.createElement('span');
        dateText.textContent = now.toLocaleDateString(undefined, { month: 'short', day: '2-digit', year: 'numeric' });
        const timeText = document.createElement('small');
        timeText.textContent = now.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
        date.append(dateText, timeText);

        const copy = document.createElement('div');
        copy.className = 'result-copy';
        const title = document.createElement('strong');
        const score = Number(check.similarity_score) || 0;
        const match = check.details?.matches?.[0]?.workgroup;
        const isOriginal = check.details?.outcome === 'original';
        title.textContent = isOriginal
            ? check.details.message || 'No comparable submissions were available. The submission was marked as original.'
            : check.status === 'completed'
                ? `${Math.round(score)}% similarity detected${match ? ` with ${match}` : ''}`
                : check.details?.error || `Check ${check.status}.`;
        const subtitle = document.createElement('span');
        subtitle.textContent = `${reportTitle} · ${groupName}`;
        copy.append(title, subtitle);

        const badge = document.createElement('span');
        badge.className = `result-score${check.status === 'completed' ? '' : ' result-score--failed'}`;
        badge.textContent = isOriginal ? 'Original' : (check.status === 'completed' ? `${Math.round(score)}%` : check.status);
        row.append(date, copy, badge);
        resultsList.prepend(row);
        while (resultsList.querySelectorAll('.result-row').length > 5) {
            resultsList.lastElementChild.remove();
        }
    }

    function filterGroups() {
        const search = searchInput.value.trim().toLowerCase();
        const subject = subjectFilter.value;
        groupItems.forEach((item) => {
            const matchesSearch = item.dataset.searchText.includes(search);
            const matchesSubject = !subject || item.dataset.subjectCode === subject;
            item.hidden = !matchesSearch || !matchesSubject;
        });
    }

    chooseFileButton.addEventListener('click', () => fileInput.click());
    dropzone.addEventListener('click', (event) => {
        if (event.target !== chooseFileButton) fileInput.click();
    });
    dropzone.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            fileInput.click();
        }
    });
    fileInput.addEventListener('change', () => useFile(fileInput.files[0]));
    ['dragenter', 'dragover'].forEach((eventName) => dropzone.addEventListener(eventName, (event) => {
        event.preventDefault();
        dropzone.classList.add('dropzone--over');
    }));
    ['dragleave', 'drop'].forEach((eventName) => dropzone.addEventListener(eventName, (event) => {
        event.preventDefault();
        dropzone.classList.remove('dropzone--over');
    }));
    dropzone.addEventListener('drop', (event) => {
        const file = event.dataTransfer.files[0];
        if (!file) return;
        const transfer = new DataTransfer();
        transfer.items.add(file);
        fileInput.files = transfer.files;
        useFile(file);
    });

    groupItems.forEach((item) => item.addEventListener('click', () => {
        groupItems.forEach((group) => {
            const selected = group === item;
            group.classList.toggle('group-item--selected', selected);
            group.setAttribute('aria-pressed', String(selected));
        });
        workgroupInput.value = item.dataset.workgroupId;
        // Show which group the uploaded PDF will belong to.
        const selectedName = document.querySelector('#selected-group-name');
        if (selectedName) selectedName.textContent = item.querySelector('strong').textContent;
    }));
    searchInput.addEventListener('input', filterGroups);
    subjectFilter.addEventListener('change', filterGroups);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!workgroupInput.value) {
            showMessage('Select a workgroup before generating a report.');
            return;
        }
        if (!fileInput.files[0]) {
            showMessage('Choose a PDF file to continue.');
            return;
        }

        generateButton.disabled = true;
        generateButton.setAttribute('aria-busy', 'true');
        showMessage('Uploading PDF and checking similarity…');
        startScan();

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                credentials: 'same-origin',
            });
            const responseText = await response.text();
            const jsonStart = responseText.indexOf('{');
            let payload = null;

            if (jsonStart !== -1) {
                try {
                    payload = JSON.parse(responseText.slice(jsonStart));
                } catch {
                    payload = null;
                }
            }

            if (responseText.includes('unable to create a temporary file')) {
                throw new Error('PHP could not create a temporary upload file. Configure upload_tmp_dir to a writable folder and restart the PHP server.');
            }
            if (!payload) {
                throw new Error('The server returned an invalid response. Check the PHP/Laravel server log for details.');
            }
            if (!response.ok) {
                const validationError = Object.values(payload.errors || {}).flat()[0];
                const serviceError = payload.check?.details?.error || payload.message;
                throw new Error(validationError || serviceError || 'The PDF could not be checked. Please try again.');
            }

            const check = payload.check;
            updateGauge(check.details?.outcome === 'original' ? null : check.similarity_score);
            const selectedGroup = groupItems.find((item) => item.dataset.workgroupId === workgroupInput.value);
            addResult(check, selectedGroup?.querySelector('strong').textContent || 'Selected workgroup', fileInput.files[0].name);
            showMessage(check.details?.outcome === 'original'
                ? 'No comparison data was available. The submission was marked as original.'
                : 'Similarity report generated successfully.', true);
            // Let the "Compare groups in a class" table show the new PDF without a page reload.
            document.dispatchEvent(new CustomEvent('plagiarism:checked', { detail: { workgroupId: workgroupInput.value } }));
            fileInput.value = '';
            fileName.textContent = 'PDF only · Up to 5 MB';
        } catch (error) {
            showMessage(error.message || 'The PDF could not be checked. Please try again.');
        } finally {
            stopScan();
            generateButton.disabled = false;
            generateButton.removeAttribute('aria-busy');
        }
    });

    updateGauge(gauge.dataset.score);
});
