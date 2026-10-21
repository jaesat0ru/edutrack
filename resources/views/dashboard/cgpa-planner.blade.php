@extends('layouts.app')

@section('title', 'CGPA Planner - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/cgpa-planner.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cgpa-results.css') }}">
@endsection

@section('content')

    <h1 class="page-title">CGPA Planner</h1>

    @if (session('status'))<div class="cr-alert cr-alert--success" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="cr-alert cr-alert--error" role="alert">{{ $errors->first() }}</div>@endif

    {{-- Real results the student enters after each semester. The calculator below is only a what-if. --}}
    <section class="card cr-results">
        <h2 class="card__title">My Semester Results</h2>
        <hr class="section-divider">

        <form method="POST" action="{{ route('cgpa-planner.results.store') }}" class="cr-form">
            @csrf
            <label class="cr-field">
                <span>Semester</span>
                <select name="semester" class="target-input" required>
                    <option value="">Choose</option>
                    @for ($sem = 1; $sem <= 8; $sem++)
                        <option value="{{ $sem }}" @selected((int) old('semester') === $sem)>Semester {{ $sem }}</option>
                    @endfor
                </select>
            </label>
            <label class="cr-field">
                <span>CGPA after that semester</span>
                <input type="number" name="cgpa" step="0.01" min="0" max="4" class="target-input" placeholder="e.g. 3.25" value="{{ old('cgpa') }}" required>
            </label>
            <button type="submit" class="btn-update">Save</button>
        </form>
        <p class="cr-hint">Saving a semester again updates it. These results feed your Performance Prediction and the warnings on your dashboard.</p>

        @if ($results->isEmpty())
            <p class="cr-empty">No results yet. Add your CGPA after each semester.</p>
        @else
            <table class="cr-table">
                <thead><tr><th>Semester</th><th>CGPA</th><th>Change</th><th></th></tr></thead>
                <tbody>
                    @foreach ($results as $index => $result)
                        @php
                            $previous = $index > 0 ? $results[$index - 1] : null;
                            $change = $previous ? round((float) $result->cgpa - (float) $previous->cgpa, 2) : null;
                        @endphp
                        <tr>
                            <td>Semester {{ $result->semester }}</td>
                            <td><strong>{{ number_format((float) $result->cgpa, 2) }}</strong></td>
                            <td>
                                @if ($change === null)
                                    <span class="cr-change">—</span>
                                @elseif ($change > 0)
                                    <span class="cr-change cr-change--up">▲ +{{ number_format($change, 2) }}</span>
                                @elseif ($change < 0)
                                    <span class="cr-change cr-change--down">▼ {{ number_format($change, 2) }}</span>
                                @else
                                    <span class="cr-change">0.00</span>
                                @endif
                            </td>
                            <td class="cr-table__actions">
                                <form method="POST" action="{{ route('cgpa-planner.results.destroy', $result) }}" onsubmit="return confirm('Remove your Semester {{ $result->semester }} result?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="cr-delete" aria-label="Remove Semester {{ $result->semester }} result">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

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
                                    <rect x="5" y="11" width="14" height="10" rx="2"></rect>
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
                                </svg>
                            </button>
                            <button type="button" class="row-btn row-btn--delete" aria-label="Remove subject">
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
              <p class="gpa-summary-value" id="estimatedGpa">-</p>
        </div>
        <div class="card gpa-summary-card">
            <p class="gpa-summary-label">Estimated CGPA:</p>
            <p class="gpa-summary-value" id="estimatedCgpa">-</p>
        </div>
    </section>

    {{-- CGPA Target --}}
    <section class="card">
        <h2 class="card__title">CGPA Target</h2>
        <hr class="section-divider">

        <label for="targetInput" class="target-label">Enter your CGPA goal:</label>
        <form method="POST" action="{{ route('cgpa-planner.goal.update') }}" class="target-input-row" id="goalForm"
              data-latest-cgpa="{{ $latestCgpa !== null ? number_format((float) $latestCgpa, 2, '.', '') : '' }}">
            @csrf
            <input type="number" id="targetInput" name="cgpa_goal" step="0.01" min="0" max="4" placeholder="Enter your target" class="target-input"
                   value="{{ old('cgpa_goal', $cgpaGoal !== null ? number_format((float) $cgpaGoal, 2, '.', '') : '') }}" required>
            <button type="submit" id="updateTargetBtn" class="btn-update">Update</button>
        </form>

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

                @if ($prediction)
                    <p class="cr-trend cr-trend--{{ strtolower($prediction['trend']) }}">{{ $prediction['trend'] }}</p>
                    <p class="cr-trend__text">{{ $prediction['text'] }}</p>
                @else
                    <p class="cr-empty">Add at least two semester results to see your trend.</p>
                @endif
            </div>

        </div>
    </section>

    <script>
        const GRADE_POINTS = {
            A: '4.00', 'A-': '3.67', 'B+': '3.33', B: '3.00', 'B-': '2.67',
            'C+': '2.33', C: '2.00', 'C-': '1.67', 'D+': '1.33', D: '1.00', F: '0.00'
        };

        function calculateAverage() {
            let weightedPoints = 0;
            let totalCredits = 0;

            document.querySelectorAll('#cgpaRows .cgpa-row').forEach(function (row) {
                const grade = row.querySelector('.cgpa-input--grade').value;
                const credits = parseFloat(row.querySelector('.cgpa-input--credit').value);
                const points = Number(GRADE_POINTS[grade]);

                if (grade && Number.isFinite(credits) && credits > 0 && Number.isFinite(points)) {
                    weightedPoints += points * credits;
                    totalCredits += credits;
                }
            });

            const average = totalCredits > 0 ? weightedPoints / totalCredits : null;
            const displayValue = average === null ? '-' : average.toFixed(2);
            document.getElementById('estimatedGpa').textContent = displayValue;
            document.getElementById('estimatedCgpa').textContent = displayValue;
            lastAverage = average;
            updateTargetMessage(currentForGoal(average));

            return average;
        }

        // The goal is compared with the latest saved semester CGPA; without one, the calculator estimate.
        let lastAverage = null;
        const goalFormData = document.getElementById('goalForm').dataset.latestCgpa;
        const latestSavedCgpa = goalFormData === '' ? null : parseFloat(goalFormData);

        function currentForGoal(estimate) {
            return latestSavedCgpa !== null ? latestSavedCgpa : estimate;
        }

        function updateTargetMessage(currentCgpa) {
            const targetInput = document.getElementById('targetInput');
            const targetHeadline = document.getElementById('targetHeadline');
            const targetBody = document.getElementById('targetBody');
            const target = parseFloat(targetInput.value);

            if (currentCgpa === null || !Number.isFinite(target)) {
                targetHeadline.textContent = 'Enter grades and a CGPA goal to see your progress.';
                targetBody.textContent = 'Your progress message will update as you complete the planner.';
                return;
            }

            const difference = target - currentCgpa;
            const absoluteDifference = Math.abs(difference).toFixed(2);

            if (difference > 0.005) {
                targetHeadline.textContent = `You are ${absoluteDifference} grade points away from your goal.`;
                targetBody.textContent = 'Keep going. You are making progress toward your target CGPA.';
            } else if (difference < -0.005) {
                targetHeadline.textContent = `You are ${absoluteDifference} grade points above your goal.`;
                targetBody.textContent = 'Excellent work. Your current CGPA is above your target.';
            } else {
                targetHeadline.textContent = 'You have reached your CGPA goal.';
                targetBody.textContent = 'Great work. Your current CGPA matches your target.';
            }
        }

        function bindRowInputs(row) {
            row.querySelectorAll('.cgpa-input--credit, .cgpa-input--grade').forEach(function (input) {
                input.addEventListener('input', calculateAverage);
                input.addEventListener('change', calculateAverage);
            });
        }

        // ---------- Add / Lock / Remove subject rows ----------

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
                    <button type="button" class="row-btn row-btn--edit" aria-label="Lock row" title="Lock row">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="5" y="11" width="14" height="10" rx="2"></rect>
                            <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
                        </svg>
                    </button>
                        <button type="button" class="row-btn row-btn--delete" aria-label="Remove subject" title="Remove subject">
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
            bindRowInputs(row);
        });

        // One listener on the table body handles clicks for every row,
        // including rows added later by the button above.
        document.getElementById('cgpaRows').addEventListener('click', function (e) {
            const editBtn = e.target.closest('.row-btn--edit');
            const deleteBtn = e.target.closest('.row-btn--delete');

            if (editBtn) {
                const row = editBtn.closest('tr');
                const isLocked = editBtn.classList.toggle('row-btn--active');
                row.querySelectorAll('.cgpa-input').forEach(function (input) {
                    input.disabled = isLocked;
                });
                editBtn.setAttribute('aria-label', isLocked ? 'Unlock row' : 'Lock row');
                editBtn.setAttribute('title', isLocked ? 'Unlock row' : 'Lock row');
            }

            if (deleteBtn) {
                deleteBtn.closest('tr').remove();
                calculateAverage();
            }
        });

        document.querySelectorAll('#cgpaRows .cgpa-row').forEach(bindRowInputs);
        calculateAverage();

        // ---------- CGPA Target gauge ----------

        const GAUGE_RADIUS = 80;
        const GAUGE_ARC_LENGTH = Math.PI * GAUGE_RADIUS; // half the circle's circumference
        const gaugeFill = document.getElementById('gaugeFill');
        gaugeFill.style.strokeDasharray = GAUGE_ARC_LENGTH;
        gaugeFill.style.strokeDashoffset = GAUGE_ARC_LENGTH; // starts empty

        // Matches the legend: the purple arc fills to your goal, the dark needle points at
        // your current CGPA (gauge max is 4.00).
        function drawGauge() {
            const target = parseFloat(document.getElementById('targetInput').value);
            const current = currentForGoal(lastAverage);
            const validTarget = Number.isFinite(target) && target >= 0 && target <= 4;

            gaugeFill.style.strokeDashoffset = GAUGE_ARC_LENGTH * (1 - (validTarget ? target / 4 : 0));
            document.getElementById('gaugeGoalLabel').textContent = validTarget ? target.toFixed(2) : '-';

            const angle = ((current === null ? 0 : Math.min(current, 4)) / 4 - 0.5) * 180; // -90deg (left) to +90deg (right)
            document.getElementById('gaugeNeedle').style.transform = `rotate(${angle}deg)`;
            document.getElementById('gaugeCurrentLabel').textContent = current === null ? '-' : current.toFixed(2);

            updateTargetMessage(current);
        }

        // The Update button now saves the goal, so it is still there next time.
        document.getElementById('goalForm').addEventListener('submit', function (event) {
            const target = parseFloat(document.getElementById('targetInput').value);

            if (isNaN(target) || target < 0 || target > 4) {
                event.preventDefault();
                alert('Please enter a valid target between 0.00 and 4.00.');
            }
        });

        document.getElementById('targetInput').addEventListener('input', drawGauge);
        document.getElementById('cgpaRows').addEventListener('input', drawGauge);
        document.getElementById('cgpaRows').addEventListener('change', drawGauge);
        drawGauge();
    </script>

@endsection