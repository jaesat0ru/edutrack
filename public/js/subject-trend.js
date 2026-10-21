// Subject Progress Trend: one line per workgroup, from the lecturer.subjects.trend data.
(function () {
    'use strict';

    var card = document.querySelector('[data-trend-url]');
    if (!card) return;

    var message = card.querySelector('[data-trend-message]');
    var chart = card.querySelector('[data-trend-chart]');
    var legend = card.querySelector('[data-trend-legend]');
    var palette = ['#5938d9', '#e8952e', '#1f9e86', '#3c72be', '#d9481f', '#907ce3', '#65d34d'];
    var svgNs = 'http://www.w3.org/2000/svg';
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    function showMessage(text) {
        message.textContent = text;
        message.hidden = false;
        chart.hidden = true;
        legend.hidden = true;
    }

    function el(name, attrs, text) {
        var node = document.createElementNS(svgNs, name);
        Object.keys(attrs).forEach(function (key) { node.setAttribute(key, attrs[key]); });
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function shortDate(iso) {
        var parts = iso.split('-');
        return parseInt(parts[2], 10) + ' ' + months[parseInt(parts[1], 10) - 1];
    }

    function draw(groups) {
        var dates = [];
        groups.forEach(function (group) {
            group.series.forEach(function (point) {
                if (dates.indexOf(point.date) === -1) dates.push(point.date);
            });
        });
        dates.sort();

        var width = 720, height = 260, left = 44, right = 16, top = 14, bottom = 34;
        var plotW = width - left - right, plotH = height - top - bottom;
        var x = function (date) {
            var i = dates.indexOf(date);
            return left + (dates.length === 1 ? plotW / 2 : plotW * i / (dates.length - 1));
        };
        var y = function (value) { return top + plotH * (1 - Math.max(0, Math.min(100, value)) / 100); };

        var svg = el('svg', { viewBox: '0 0 ' + width + ' ' + height, role: 'img', 'aria-label': 'Approved progress of each group over time', class: 'la-trend__svg' });

        [0, 25, 50, 75, 100].forEach(function (tick) {
            svg.appendChild(el('line', { x1: left, x2: width - right, y1: y(tick), y2: y(tick), class: 'la-trend__grid' }));
            svg.appendChild(el('text', { x: left - 8, y: y(tick) + 4, 'text-anchor': 'end', class: 'la-trend__axis' }, tick + '%'));
        });

        // Show at most about 8 date labels so they never overlap.
        var step = Math.max(1, Math.ceil(dates.length / 8));
        dates.forEach(function (date, i) {
            if (i % step !== 0 && i !== dates.length - 1) return;
            svg.appendChild(el('text', { x: x(date), y: height - 10, 'text-anchor': 'middle', class: 'la-trend__axis' }, shortDate(date)));
        });

        legend.textContent = '';
        groups.forEach(function (group, index) {
            var color = palette[index % palette.length];
            var points = group.series.map(function (point) { return x(point.date) + ',' + y(point.completion_percentage); });

            if (points.length > 1) {
                svg.appendChild(el('polyline', { points: points.join(' '), fill: 'none', stroke: color, 'stroke-width': 3, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }));
            }
            group.series.forEach(function (point) {
                var dot = el('circle', { cx: x(point.date), cy: y(point.completion_percentage), r: 4.5, fill: color });
                dot.appendChild(el('title', {}, group.name + ': ' + point.completion_percentage + '% on ' + shortDate(point.date)));
                svg.appendChild(dot);
            });

            var item = document.createElement('li');
            var swatch = document.createElement('i');
            swatch.style.background = color;
            item.appendChild(swatch);
            item.appendChild(document.createTextNode(group.name + ' · ' + (group.latest_completion_percentage === null ? 'no data' : group.latest_completion_percentage + '%')));
            legend.appendChild(item);
        });

        chart.textContent = '';
        chart.appendChild(svg);
        message.hidden = true;
        chart.hidden = false;
        legend.hidden = false;
    }

    fetch(card.dataset.trendUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                return { ok: response.ok, data: data };
            });
        })
        .then(function (result) {
            var data = result.data || {};
            if (!result.ok) {
                showMessage(data.status === 'error' ? data.message : 'No progress data yet. Progress appears when team leaders approve work.');
                return;
            }
            var groups = (data.workgroups || []).filter(function (group) { return group.series && group.series.length; });
            if (data.status !== 'success' || !groups.length) {
                showMessage('No progress data yet. Progress appears when team leaders approve work.');
                return;
            }
            draw(groups);
        })
        .catch(function () { showMessage('Could not load the progress trend. Please refresh to try again.'); });
})();
