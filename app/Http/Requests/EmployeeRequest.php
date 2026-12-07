<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EmployeeRequest extends FormRequest
{
    public function rules(): array
    {
        // Project managers can create/edit employees, but they must not be able
        // to read or change salary/payment information.
        $canManageSalary = ! $this->isProjectManager();

        return [
            'personalInfo' => 'nullable|string',
            'paymentInfo' => 'nullable|string',
            'att_id' => 'nullable|string',
            'emergencyNumber' =>  'required|numeric',
            'address' => 'required|string',
            'mobile' => 'required|numeric',
            'salary' => $canManageSalary ? 'required|numeric' : 'nullable|numeric',
            'name' => 'required|string',
            'email' => 'required|email',
            'catId' => 'required|numeric',
            'imageId' => 'nullable|numeric',
            'joinDate' =>  'required',
            'dateOfBirth' =>  'required',
            'status' =>  'required|numeric',
            'incrementMonth' =>  'required',
        ];
    }

    public function authorize(): bool
    {
        return true;
    }

    private function isProjectManager(): bool
    {
        return (bool) optional($this->user('admin'))->isProjectManager();
    }
}
