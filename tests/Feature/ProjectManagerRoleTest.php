<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Employee;
use App\Models\EmployeeCategory;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProjectManagerRoleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $role): Admin
    {
        return Admin::create([
            'name' => 'Test ' . $role,
            'username' => 'test_' . str_replace('-', '_', $role) . '_' . uniqid(),
            'email' => 'test_' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    private function employee(): Employee
    {
        $category = EmployeeCategory::create([
            'title' => 'Test Category ' . uniqid(),
            'status' => 1,
        ]);

        return Employee::create([
            'name' => 'Test Employee',
            'email' => 'employee_' . uniqid() . '@example.com',
            'catId' => $category->id,
            'status' => 1,
            'mobile' => '01700000000',
            'salary' => 50000,
            'dateOfBirth' => '1990-01-01',
            'joinDate' => '2020-01-01',
            'incrementMonth' => '2020-01-01',
            'address' => 'Test address',
            'att_id' => 'TEST' . uniqid(),
            'emergencyNumber' => '01800000000',
            'zktecho_user_id' => 0,
            'paymentInfo' => 'bank account 123',
            'personalInfo' => 'NID 123',
        ]);
    }

    public function test_project_manager_can_access_attendance_pages_but_not_employee_management(): void
    {
        $pm = $this->admin(Admin::ROLE_PROJECT_MANAGER);

        $this->actingAs($pm, 'admin')->get('/admin-home/employee/new')->assertForbidden();
        $this->actingAs($pm, 'admin')->post('/admin-home/employee/new', [])->assertForbidden();
        $this->actingAs($pm, 'admin')->get('/admin-home/employee/all')->assertForbidden();
        $this->actingAs($pm, 'admin')->get('/admin-home/employee/attendance/all')->assertOk();
        $this->actingAs($pm, 'admin')->get('/admin-home/employee/attendancelogs/all')->assertOk();
        $this->actingAs($pm, 'admin')->get('/admin-home/employee/attendancelogs/request')->assertOk();
        $this->actingAs($pm, 'admin')->get('/admin-home/employee/attendancelogs/check')->assertOk();
        $this->actingAs($pm, 'admin')->get('/admin-home/leaves/all')->assertOk();
    }

    public function test_project_manager_can_request_leave_on_behalf_of_employee(): void
    {
        $pm = $this->admin(Admin::ROLE_PROJECT_MANAGER);
        $employee = $this->employee();
        $date = Carbon::parse('next monday');

        $this->actingAs($pm, 'admin')->post('/admin-home/leaves/request', [
            'employee_id' => $employee->id,
            'type' => 'leave',
            'date_time' => $date->toDateString(),
            'end_date' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendance_logs', [
            'employee_id' => $employee->id,
            'type' => 'leave',
            'status' => 0,
        ]);
    }

    public function test_project_manager_is_blocked_from_sensitive_sections(): void
    {
        $pm = $this->admin(Admin::ROLE_PROJECT_MANAGER);

        $this->actingAs($pm, 'admin')->get('/admin-home/finance/dashboard')->assertForbidden();
        $this->actingAs($pm, 'admin')->get('/admin-home/employee/salary-slip/all')->assertForbidden();
        $this->actingAs($pm, 'admin')->get('/admin-home/employee/advance-salary/all')->assertForbidden();
        $this->actingAs($pm, 'admin')->get('/admin-home/employee/category/all')->assertForbidden();
        $this->actingAs($pm, 'admin')->get('/admin-home/users/all')->assertForbidden();
        $this->actingAs($pm, 'admin')->get('/admin-home/notice/all')->assertForbidden();
        $this->actingAs($pm, 'admin')->get('/admin-home/general/settings')->assertForbidden();
        $this->actingAs($pm, 'admin')->get('/admin-home/ai-applications/all')->assertForbidden();
    }

    public function test_admin_still_has_full_access(): void
    {
        $admin = $this->admin(Admin::ROLE_ADMIN);

        $this->actingAs($admin, 'admin')->get('/admin-home/finance/dashboard')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin-home/employee/all')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin-home/employee/salary-slip/all')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin-home/users/all')->assertOk();
    }

    public function test_project_manager_cannot_change_salary_on_update(): void
    {
        $pm = $this->admin(Admin::ROLE_PROJECT_MANAGER);
        $employee = $this->employee();
        $originalSalary = $employee->salary;
        $originalPayment = $employee->paymentInfo;

        $this->actingAs($pm, 'admin')->post('/admin-home/employee/update', [
            'id' => $employee->id,
            'name' => $employee->name,
            'email' => $employee->email,
            'catId' => $employee->catId,
            'status' => $employee->status,
            'mobile' => $employee->mobile,
            'salary' => 999999,
            'dateOfBirth' => $employee->dateOfBirth?->toDateString() ?? '1990-01-01',
            'joinDate' => $employee->joinDate?->toDateString() ?? '2020-01-01',
            'incrementMonth' => $employee->incrementMonth?->toDateString() ?? '2020-01-01',
            'address' => $employee->address,
            'att_id' => $employee->att_id,
            'emergencyNumber' => $employee->emergencyNumber,
            'paymentInfo' => 'hacked account',
            'personalInfo' => $employee->personalInfo,
        ])->assertRedirect();

        $employee->refresh();

        $this->assertSame((string) $originalSalary, (string) $employee->salary);
        $this->assertSame($originalPayment, $employee->paymentInfo);
    }

    public function test_project_manager_cannot_create_employee(): void
    {
        $pm = $this->admin(Admin::ROLE_PROJECT_MANAGER);
        $source = $this->employee();
        $name = 'PM Created ' . uniqid();

        $this->actingAs($pm, 'admin')->post('/admin-home/employee/new', [
            'name' => $name,
            'email' => 'pm_created_' . uniqid() . '@example.com',
            'catId' => $source->catId,
            'status' => 1,
            'mobile' => '01700000000',
            'salary' => 999999,
            'dateOfBirth' => '1990-01-01',
            'joinDate' => '2020-01-01',
            'incrementMonth' => '2020-01-01',
            'address' => 'Test address',
            'att_id' => 'TEST' . uniqid(),
            'emergencyNumber' => '01800000000',
            'paymentInfo' => 'secret bank info',
            'personalInfo' => 'NID',
        ])->assertForbidden();

        $this->assertDatabaseMissing('employees', ['name' => $name]);
    }
}
