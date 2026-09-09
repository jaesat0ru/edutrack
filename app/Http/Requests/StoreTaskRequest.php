<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized
     * to create a task.
     */
    public function authorize(): bool
    {
        return in_array($this->user()?->role, [
            'team_leader',
            'lecturer',
        ]);
    }

    /**
     * Get the validation rules.
     */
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
        ];
    }

    /**
     * Custom validation messages.
     */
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