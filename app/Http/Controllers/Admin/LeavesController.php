<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\Employee;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class LeavesController extends Controller
{
    public function index(){
        $attendance_logs = AttendanceLog::with('employee')->whereIn('type',['leave','sick-leave','paid-leave','work-from-home'])->orderBy('id','desc')->paginate(10);
        $employees = Employee::where('status',1)->get()->map(function ($item){
            return ['label' => $item->name,'value' => $item->id];
        });
        return Inertia::render('Backend/Leaves/Index',[
            'attendance_logs' => $attendance_logs,
            'employees' => $employees,
        ]);
    }

    public function requestLeave(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'type' => ['required', Rule::in(['leave', 'sick-leave', 'paid-leave', 'work-from-home'])],
            'date_time' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:date_time',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $start = Carbon::parse($validated['date_time']);
        $days = !empty($validated['end_date'])
            ? CarbonPeriod::create($start, Carbon::parse($validated['end_date']))
            : [$start];

        $created = 0;
        $skipped = 0;

        foreach ($days as $day) {
            if ($day->isFriday()) {
                $skipped++;
                continue;
            }

            $exists = AttendanceLog::whereDate('date_time', $day->toDateString())
                ->where('employee_id', $employee->id)
                ->where('type', $validated['type'])
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            AttendanceLog::create([
                'employee_id' => $employee->id,
                'type' => $validated['type'],
                'date_time' => $day,
                'name' => $employee->att_id ?? '',
                'status' => 0,
            ]);

            $created++;
        }

        if ($created === 0) {
            return back()->with([
                'flashMsg' => [
                    'msg' => 'No leave request was created. A request may already exist, or the selected days are Fridays.',
                    'type' => 'warning',
                ],
            ]);
        }

        $message = sprintf(
            '%d leave request%s created on behalf of %s%s.',
            $created,
            $created === 1 ? '' : 's',
            $employee->name,
            $skipped > 0 ? sprintf(' (%d day%s skipped)', $skipped, $skipped === 1 ? '' : 's') : ''
        );

        return back()->with([
            'flashMsg' => ['msg' => $message, 'type' => 'success'],
        ]);
    }
}
