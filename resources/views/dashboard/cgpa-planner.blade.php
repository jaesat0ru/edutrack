@extends('layouts.app')

@section('title', 'CGPA Planner - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/cgpa-planner.css') }}">
@endsection

@section('content')

    <h1 class="page-title">CGPA Planner</h1>

    {{-- CGPA Calculator --}}
    <section class="card">
        <h2 class="card__title">CGPA Calculator</h2>
        <hr class="section-divider">

        <table class="cgpa-table">
            <thead>
                <tr>
                    <th>Subject Name</th>
                    <th>Credit Hours</th>
                    <th>Expected Grade</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="cgpaRows">
                {{-- 3 empty placeholder rows to start, per your instructions --}}
                @for ($i = 0; $i < 3; $i++)
                    <tr class="cgpa-row">
                        <td><input type="text" class="cgpa-input cgpa-input--name" placeholder="Enter Subject"></td>
                        <td><input type="number" class="cgpa-input cgpa-input--credit" placeholder="0"></td>
                        <td>
                            <select class="cgpa-input cgpa-input--grade">
                                <option value="" selected>-</option>
                                <option>A</option>
                                <option>A-</option>
                                <option>B+</option>
                                <option>B</option>
                                <option>B-</option>
                                <option>C+</option>
                                <option>C</option>
                                <option>C-</option>
                                <option>D+</option>
                                <option>D</option>
                                <option>F</option>
                            </select>
                        </td>
                        <td class="cgpa-row__actions">
                            <button type="button" class="row-btn row-btn--edit" aria-label="Edit row">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 20h9"></path>
                                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                </svg>
                            </button>
                            <button type="button" class="row-btn row-btn--delete" aria-label="Delete row">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg>
                            </button>
                        </td>
                    </tr>
                @endfor
            </tbody>
        </table>

        <button type="button" id="addSubjectBtn" class="btn-add-subject">+ Add New Subject</button>
    </section>

    {{-- Estimated GPA / CGPA --}}
    <section class="gpa-summary-row">
        <div class="card gpa-summary-card">
            <p class="gpa-summary-label">Estimated GPA:</p>
            {{-- TEMP: always "-" for now. Real calculation comes once credit
                 hours + grades actually get saved and a grade-point formula
                 is agreed on with the team. --}}
            <p class="gpa-summary-value">-</p>
        </div>
        <div class="card gpa-summary-card">
            <p class="gpa-summary-label">Estimated CGPA:</p>
            <p class="gpa-summary-value">-</p>
        </div>
    </section>

    {{-- CGPA Target --}}
    <section class="card">
        <h2 class="card__title">CGPA Target</h2>
        <hr class="section-divider">

        <label for="targetInput" class="target-label">Enter your CGPA goal:</label>
        <div class="target-input-row">
            <input type="number" id="targetInput" step="0.01" min="0" max="4" placeholder="Enter your target" class="target-input">
            <button type="button" id="updateTargetBtn" class="btn-update">Update</button>
        </div>

        <div class="target-grid">

            {{-- Gauge --}}
            <div class="target-box gauge-box">
                <h3 class="target-box__title">Target Progress Gauge</h3>

                <div class="gauge-wrap">
                    <svg viewBox="0 0 200 110" class="gauge-svg">
                        <path d="M20,100 A80,80 0 0 1 180,100" class="gauge-track"></path>
                        <path d="M20,100 A80,80 0 0 1 180,100" class="gauge-fill" id="gaugeFill"></path>
                        <g id="gaugeNeedle" class="gauge-needle">
                            <line x1="100" y1="100" x2="100" y2="28"></line>
                            <circle cx="100" cy="100" r="5"></circle>
                        </g>
                    </svg>
                    <span class="gauge-value gauge-value--current" id="gaugeCurrentLabel">-</span>
                    <span class="gauge-value gauge-value--goal" id="gaugeGoalLabel">-</span>
                </div>

                <div class="gauge-legend">
                    <span><i class="gauge-dot gauge-dot--current"></i>Current</span>
                    <span><i class="gauge-dot gauge-dot--goal"></i>Goal</span>
                </div>
            </div>

            {{-- Green message box --}}
            <div class="target-box message-box" id="targetMessageBox">
                <div class="message-box__icon" aria-hidden="true">!</div>
                <div>
                    <p class="message-box__headline" id="targetHeadline">You are -.-- grade points away from your goal.</p>
                    <p class="message-box__body" id="targetBody">You are -.-- grade points away from your goal. You got this!</p>
                </div>
            </div>

            {{-- Performance prediction --}}
            <div class="target-box performance-box">
                <h3 class="target-box__title">Performance Prediction</h3>

                <p class="not-ready">There's nothing to show yet.</p>
            </div>

        </div>
    </section>

    <script>
        // ---------- Add / Edit / Delete subject rows ----------

        function newRowHTML() {
            return `
                <td><input type="text" class="cgpa-input cgpa-input--name" placeholder="Enter Subject"></td>
                <td><input type="number" class="cgpa-input cgpa-input--credit" placeholder="0"></td>
                <td>
                    <select class="cgpa-input cgpa-input--grade">
                        <option value="" selected>-</option>
                        <option>A</option><option>A-</option><option>B+</option><option>B</option><option>B-</option>
                        <option>C+</option><option>C</option><option>C-</option><option>D+</option><option>D</option><option>F</option>
                    </select>
                </td>
                <td class="cgpa-row__actions">
                    <button type="button" class="row-btn row-btn--edit" aria-label="Edit row">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                        </svg>
                    </button>
                    <button type="button" class="row-btn row-btn--delete" aria-label="Delete row">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </td>
            `;
        }

        document.getElementById('addSubjectBtn').addEventListener('click', function () {
            const tbody = document.getElementById('cgpaRows');
            const row = document.createElement('tr');
            row.className = 'cgpa-row';
            row.innerHTML = newRowHTML();
            tbody.appendChild(row);
        });

        // One listener on the table body handles clicks for every row,
        // including rows added later by the button above.
        document.getElementById('cgpaRows').addEventListener('click', function (e) {
            const editBtn = e.target.closest('.row-btn--edit');
            const deleteBtn = e.target.closest('.row-btn--delete');

            if (editBtn) {
                const row = editBtn.closest('tr');
                row.querySelectorAll('.cgpa-input').forEach(function (input) {
                    input.disabled = !input.disabled;
                });
                editBtn.classList.toggle('row-btn--active');
            }

            if (deleteBtn) {
                deleteBtn.closest('tr').remove();
            }
        });

        // ---------- CGPA Target gauge ----------

        const GAUGE_RADIUS = 80;
        const GAUGE_ARC_LENGTH = Math.PI * GAUGE_RADIUS; // half the circle's circumference
        const gaugeFill = document.getElementById('gaugeFill');
        gaugeFill.style.strokeDasharray = GAUGE_ARC_LENGTH;
        gaugeFill.style.strokeDashoffset = GAUGE_ARC_LENGTH; // starts empty

        document.getElementById('updateTargetBtn').addEventListener('click', function () {
            const target = parseFloat(document.getElementById('targetInput').value);

            if (isNaN(target) || target < 0 || target > 4) {
                alert('Please enter a valid target between 0.00 and 4.00.');
                return;
            }

            const fraction = target / 4; // gauge max is always 4.00

            // Fill the arc up to the goal position
            gaugeFill.style.strokeDashoffset = GAUGE_ARC_LENGTH * (1 - fraction);

            const angle = (fraction - 0.5) * 180; // -90deg (left) to +90deg (right)
            document.getElementById('gaugeNeedle').style.transform = `rotate(${angle}deg)`;

            document.getElementById('gaugeGoalLabel').textContent = target.toFixed(2);


            document.getElementById('targetHeadline').textContent =
                "You are -.-- grade points away from your goal.";
            document.getElementById('targetBody').textContent =
                "You are -.-- grade points away from your goal. You got this!";
        });
    </script>

@endsection