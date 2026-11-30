<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        // ค่าเริ่มต้น: เดือนและปีปัจจุบัน
        $selectedMonth = (int) ($request->input('month') ?: date('n'));
        $selectedYear  = (int) ($request->input('year') ?: date('Y'));

        $thaiMonths = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
        ];
        $headerMonthTitle = ($thaiMonths[$selectedMonth] ?? '') . ' ' . ($selectedYear + 543);

        // ข้อมูล Master สำหรับ Dropdown และ Modal บันทึก/แก้ไข
        $employees = DB::table('emp_employee')
            ->select('emp_id', 'hik_id', 'pname', 'fname', 'lname', 'pos_name', 'dep_name', 'workgroup_name')
            ->orderBy('fname')
            ->get();

        $offdays = DB::table('emp_offday')
            ->orderBy('leave_group')
            ->orderBy('leave_id')
            ->get();

        // Query ตารางบันทึกวันลา/ไปราชการ (เงื่อนไขจับ end_date ในเดือน/ปีนั้น)
        $query = DB::table('emp_employee_offday as o')
            ->join('emp_employee as e', 'o.emp_id', '=', 'e.emp_id')
            ->leftJoin('emp_position as p', 'e.pos_id', '=', 'p.pos_id')
            ->leftJoin('emp_workgroup as w', 'e.workgroup_id', '=', 'w.workgroup_id')
            ->leftJoin('emp_department as d', 'e.dep_id', '=', 'd.dep_id')
            ->whereMonth('o.end_date', $selectedMonth)
            ->whereYear('o.end_date', $selectedYear)
            ->select(
                'o.*',
                'e.pname',
                'e.fname',
                'e.lname',
                DB::raw('COALESCE(p.pos_name, e.pos_name, \'-\') as position_name'),
                DB::raw('COALESCE(w.workgroup_name, e.workgroup_name, \'-\') as workgroup_name'),
                DB::raw('COALESCE(d.dep_name, e.dep_name, \'-\') as department_name')
            );

        // Select-Filter 1: ค้นหาชื่อ-นามสกุล
        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('e.fname', 'ILIKE', $search)
                  ->orWhere('e.lname', 'ILIKE', $search)
                  ->orWhere(DB::raw("CONCAT(e.pname, e.fname, ' ', e.lname)"), 'ILIKE', $search);
            });
        }

        // Select-Filter 2: ประเภทวันหยุด (leave_type: 1 = ลาหยุด, 2 = ไปราชการ)
        if ($request->filled('leave_type')) {
            $leaveType = (int) $request->leave_type;
            $query->where('o.leave_type', $leaveType);

            // เงื่อนไขกลุ่มย่อยตามประเภทที่เลือก
            if ($leaveType === 1) {
                // ลาหยุด -> กลุ่มต้องอยู่ใน 1, 2
                if ($request->filled('leave_group') && in_array((int) $request->leave_group, [1, 2])) {
                    $query->where('o.leave_group', (int) $request->leave_group);
                } else {
                    $query->whereIn('o.leave_group', [1, 2]);
                }
            } elseif ($leaveType === 2) {
                // ไปราชการ -> กลุ่มต้องเป็น 3
                $query->where('o.leave_group', 3);
            }
        }

        $records = $query->orderByDesc('o.end_date')
            ->orderByDesc('o.id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.leaves.index', compact(
            'selectedMonth',
            'selectedYear',
            'thaiMonths',
            'headerMonthTitle',
            'employees',
            'offdays',
            'records'
        ));
    }

    /**
     * บันทึกข้อมูลวันหยุด / ไปราชการใหม่
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'emp_id'     => 'required|integer|exists:emp_employee,emp_id',
            'leave_id'   => 'required|integer|exists:emp_offday,leave_id',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'total_days' => 'required|numeric|min:0.5',
            'reason'     => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'emp_id.required'         => 'กรุณาเลือกบุคลากร',
            'leave_id.required'       => 'กรุณาเลือกประเภทการลา/ไปราชการ',
            'end_date.after_or_equal' => 'วันที่สิ้นสุดต้องไม่น้อยกว่าวันที่เริ่มต้น',
        ]);

        $employee = DB::table('emp_employee')->where('emp_id', $validated['emp_id'])->first();
        $offday   = DB::table('emp_offday')->where('leave_id', $validated['leave_id'])->first();

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leave_attachments', 'public');
        }

        $insertData = [
            'emp_id'      => $employee->emp_id,
            'hik_id'      => $employee->hik_id,
            'leave_id'    => $offday->leave_id,
            'leave_name'  => $offday->leave_name,
            'leave_group' => $offday->leave_group,
            'leave_type'  => $offday->leave_type,
            'start_date'  => $validated['start_date'],
            'end_date'    => $validated['end_date'],
            'total_days'  => $validated['total_days'],
            'reason'      => $validated['reason'],
            'attachment'  => $attachmentPath,
            'status'      => 'APPROVED',
            'created_by'  => Auth::id(),
            'approved_by' => Auth::id(),
            'created_at'  => now(),
            'd_update'    => now(),
        ];

        $newId = DB::table('emp_employee_offday')->insertGetId($insertData, 'id');

        // บันทึก Activity Log
        $this->writeActivityLog($request, $employee->emp_id, 'CREATE_LEAVE_RECORD', [
            'record_id' => $newId,
            'data'      => $insertData,
            'actor_id'  => Auth::id(),
        ]);

        return back()->with('swal_success', 'บันทึกข้อมูลวันลา/ไปราชการเรียบร้อยแล้ว');
    }

    /**
     * แก้ไขข้อมูลวันหยุด / ไปราชการ
     */
    public function update(Request $request, $id)
    {
        $existing = DB::table('emp_employee_offday')->where('id', $id)->first();
        if (!$existing) {
            return back()->with('swal_error', 'ไม่พบข้อมูลรายการที่ต้องการแก้ไข');
        }

        $validated = $request->validate([
            'emp_id'     => 'required|integer|exists:emp_employee,emp_id',
            'leave_id'   => 'required|integer|exists:emp_offday,leave_id',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'total_days' => 'required|numeric|min:0.5',
            'reason'     => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $employee = DB::table('emp_employee')->where('emp_id', $validated['emp_id'])->first();
        $offday   = DB::table('emp_offday')->where('leave_id', $validated['leave_id'])->first();

        $attachmentPath = $existing->attachment;
        if ($request->hasFile('attachment')) {
            if ($existing->attachment && Storage::disk('public')->exists($existing->attachment)) {
                Storage::disk('public')->delete($existing->attachment);
            }
            $attachmentPath = $request->file('attachment')->store('leave_attachments', 'public');
        }

        $updateData = [
            'emp_id'      => $employee->emp_id,
            'hik_id'      => $employee->hik_id,
            'leave_id'    => $offday->leave_id,
            'leave_name'  => $offday->leave_name,
            'leave_group' => $offday->leave_group,
            'leave_type'  => $offday->leave_type,
            'start_date'  => $validated['start_date'],
            'end_date'    => $validated['end_date'],
            'total_days'  => $validated['total_days'],
            'reason'      => $validated['reason'],
            'attachment'  => $attachmentPath,
            'd_update'    => now(),
        ];

        DB::table('emp_employee_offday')->where('id', $id)->update($updateData);

        // บันทึก Activity Log
        $this->writeActivityLog($request, $employee->emp_id, 'UPDATE_LEAVE_RECORD', [
            'record_id' => (int) $id,
            'before'    => (array) $existing,
            'after'     => $updateData,
            'actor_id'  => Auth::id(),
        ]);

        return back()->with('swal_success', 'แก้ไขข้อมูลวันลา/ไปราชการเรียบร้อยแล้ว');
    }

    /**
     * ลบข้อมูลวันหยุด / ไปราชการ และบันทึก Log ลง emp_acctivity_logs
     */
    public function destroy(Request $request, $id)
    {
        $record = DB::table('emp_employee_offday')->where('id', $id)->first();
        if (!$record) {
            return response()->json([
                'status'  => 'error',
                'message' => 'ไม่พบข้อมูลที่ต้องการลบในระบบ'
            ], 404);
        }

        DB::transaction(function () use ($request, $record, $id) {
            // ลบไฟล์แนบ (ถ้ามี)
            if ($record->attachment && Storage::disk('public')->exists($record->attachment)) {
                Storage::disk('public')->delete($record->attachment);
            }

            // ลบรายการออกจากตาราง
            DB::table('emp_employee_offday')->where('id', $id)->delete();

            // บันทึกข้อมูลลงตาราง emp_acctivity_logs
            $this->writeActivityLog($request, $record->emp_id, 'DELETE_LEAVE_RECORD', [
                'deleted_record_id' => (int) $id,
                'deleted_data'      => (array) $record,
                'deleted_by_user'   => [
                    'id'    => Auth::id(),
                    'name'  => Auth::user()->name ?? null,
                    'email' => Auth::user()->email ?? null,
                ],
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'ลบข้อมูลวันลา/ไปราชการ และบันทึกประวัติการทำงานเรียบร้อยแล้ว'
        ]);
    }

    /**
     * Helper บันทึก Log ลงตาราง emp_acctivity_logs
     */
    private function writeActivityLog(Request $request, ?int $empId, string $event, array $actionData): void
    {
        DB::table('emp_acctivity_logs')->insert([
            'emp_id'      => $empId,
            'event'       => $event,
            'action'      => json_encode($actionData, JSON_UNESCAPED_UNICODE),
            'ip'          => $request->ip(),
            'device'      => $request->userAgent(),
            'date_create' => now(),
            'date_update' => now(),
        ]);
    }
}
