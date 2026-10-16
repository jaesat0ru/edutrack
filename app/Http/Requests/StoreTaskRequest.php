<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Only the team leader assigns workgroup tasks. The leader is decided per
        // workgroup; the exact workgroup is checked again in the controller.
        $user = $this->user();
        $workgroup = $this->route('workgroup');

        if ($user === null) {
            return false;
        }

        return $user->role === 'team_leader'
            || ($workgroup instanceof \App\Models\Workgroup
                && in_array($user->role, ['team_member', 'team_leader'], true)
                && $workgroup->isLedBy($user));
    }

    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'status' => [
                'required',
                'in:pending,in_progress,completed',
            ],

            'due_date' => [
                'nullable',
                'date',
            ],

            'assigned_to' => [
                'required',
                'exists:users,id',
            ],

            'actual_hours' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999',
            ],

            'completion_percentage' => [
                'nullable',
                'integer',
                'between:0,100',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Task title is required.',
            'title.max' => 'Task title cannot exceed 255 characters.',

            'status.required' => 'Task status is required.',
            'status.in' => 'Invalid task status.',

            'due_date.date' => 'Please enter a valid due date.',

            'assigned_to.required' =>
                'Please select a team member.',

            'assigned_to.exists' =>
                'The selected user does not exist.',
        ];
    }
}