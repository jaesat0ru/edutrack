<!DOCTYPE html>
<html>
<head>
    <title>Create Task</title>
</head>
<body>

    <h1>Create Task</h1>

    <p>Workgroup: {{ $workgroup->name }}</p>

    <form method="POST" action="{{ route('workgroups.tasks.store', $workgroup) }}">
        @csrf

        <div>
            <label>Title</label>
            <input type="text" name="title" value="{{ old('title') }}">

            @error('title')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <br>

        <div>
            <label>Description</label>
            <textarea name="description">{{ old('description') }}</textarea>

            @error('description')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <br>

        <div>
            <label>Status</label>
            <select name="status">
                <option value="pending">Pending</option>
                <option value="in_progress">In Progress</option>
                <option value="completed">Completed</option>
            </select>

            @error('status')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <br>

        <div>
            <label>Due Date</label>
            <input type="datetime-local" name="due_date" value="{{ old('due_date') }}">

            @error('due_date')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <br>

        <div>
            <label>Assigned To</label>

            <select name="assigned_to">
                <option value="">Select team member</option>

                @foreach ($workgroup->members as $member)
                    <option value="{{ $member->id }}"
                        {{ old('assigned_to') == $member->id ? 'selected' : '' }}>
                        {{ $member->name }}
                    </option>
                @endforeach
            </select>

            @error('assigned_to')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <br>

        <button type="submit">Create Task</button>
    </form>

</body>
</html>