<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\EmployeeCategory;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LeaveReportingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create([
            'name' => 'Test Admin',
            'username' => 'test_admin_' . uniqid(),
            'email' => 'admin_' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => Admin::ROLE_ADMIN,
        ]);
    }

    private function employee(string $name = 'Test Employee'): Employee
    {
        $category = EmployeeCategory::create([
            'title' => 'Test Category ' . uniqid(),
            'status' => 1,
        ]);

        return Employee::create([
            'name' => $name,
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
        ]);
    }

    private function log(Employee $employee, string $type, Carbon $date, int $status = 1): AttendanceLog
    {
        return AttendanceLog::create([
            'employee_id' => $employee->id,
            'type' => $type,
            'date_time' => $date,
            'name' => $employee->att_id,
            'status' => $status,
        ]);
    }

    public function test_leave_page_filters_by_employee_and_type(): void
    {
        $admin = $this->admin();
        $employeeA = $this->employee('Employee A');
        $employeeB = $this->employee('Employee B');
        $date = Carbon::parse('next monday');

        $this->log($employeeA, 'leave', $date);
        $this->log($employeeA, 'sick-leave', $date->copy()->addDay());
        $this->log($employeeB, 'leave', $date->copy()->addDays(2));

        $this->actingAs($admin, 'admin')
            ->get('/admin-home/leaves/all?employee=' . $employeeA->id . '&type=leave')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Backend/Leaves/Index')
                ->has('attendance_logs.data', 1)
                ->where('attendance_logs.data.0.employee_id', $employeeA->id)
                ->where('attendance_logs.data.0.type', 'leave')
                ->where('employee', (string) $employeeA->id)
                ->where('type', 'leave')
            );
    }

    public function test_employee_view_shows_fiscal_year_leave_summary(): void
    {
        $admin = $this->admin();
        $employee = $this->employee();
        $date = Carbon::now()->startOfMonth()->addDays(2)->setTime(10, 0);
        $currentFiscalYear = Carbon::now()->month >= 7 ? Carbon::now()->year : Carbon::now()->year - 1;

        $this->log($employee, 'leave', $date);
        $this->log($employee, 'leave', $date->copy()->addDay());
        $this->log($employee, 'sick-leave', $date->copy()->addDays(2));
        $this->log($employee, 'paid-leave', $date->copy()->addDays(3));
        $this->log($employee, 'work-from-home', $date->copy()->addDays(4));
        $this->log($employee, 'leave', $date->copy()->addDays(5), 0);

        $this->actingAs($admin, 'admin')
            ->get('/admin-home/employee/view/' . $employee->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Backend/Employees/View')
                ->has('leaveSummary.months', 12)
                ->where('selectedFiscalYear', $currentFiscalYear)
                ->has('fiscalYears')
                ->where('leaveSummary.totals.leave', 2)
                ->where('leaveSummary.totals.sick_leave', 1)
                ->where('leaveSummary.totals.paid_leave', 1)
                ->where('leaveSummary.totals.work_from_home', 1)
                ->where('leaveSummary.totals.total', 4)
            );
    }

    public function test_employee_view_can_show_a_selected_fiscal_year(): void
    {
        $admin = $this->admin();
        $employee = $this->employee();
        $currentFiscalYear = Carbon::now()->month >= 7 ? Carbon::now()->year : Carbon::now()->year - 1;
        $previousFiscalYear = $currentFiscalYear - 1;

        $this->log($employee, 'leave', Carbon::create($previousFiscalYear, 8, 15, 10, 0));
        $this->log($employee, 'leave', Carbon::now()->startOfMonth()->addDays(2)->setTime(10, 0));

        $this->actingAs($admin, 'admin')
            ->get('/admin-home/employee/view/' . $employee->id . '?fy=' . $previousFiscalYear)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Backend/Employees/View')
                ->where('selectedFiscalYear', $previousFiscalYear)
                ->where('leaveSummary.label', sprintf('FY %d-%d', $previousFiscalYear, $previousFiscalYear + 1))
                ->where('leaveSummary.totals.leave', 1)
                ->where('leaveSummary.totals.total', 1)
                ->has('leaveSummary.months', 12)
            );
    }
}
