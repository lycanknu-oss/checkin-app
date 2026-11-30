<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class PersonnelController extends Controller
{
    /**
     * แสดงหน้ารายการข้อมูลบุคลากร พร้อม 4 Summary Boxes และ Select-Filter
     */
    public function index(Request $request)
    {
        $today = Carbon::today()->toDateString();

        // 1. ข้อมูล Master สำหรับ Dropdown Select-Filter และ Modal แก้ไข
        $workgroups     = DB::table('emp_workgroup')->orderBy('workgroup_name')->get();
        $allDepartments = DB::table('emp_department')->orderBy('dep_name')->get();
        $positions      = DB::table('emp_position')->orderBy('pos_name')->get();

        // กรองรายการแผนก(งาน) ตามกลุ่มงานที่เลือก
        $departments = $allDepartments->when($request->filled('workgroup_id'), function ($col) use ($request) {
            return $col->where('workgroup_id', $request->workgroup_id);
        });

        // 2. สร้าง Base Query ของบุคลากร (อ้างอิงสถานะการลงทะเบียนจากคอลัมน์ e.hik_id โดยตรง)
        $baseFilteredQuery = DB::table('emp_employee as e')
            ->leftJoin('emp_workgroup as w', 'e.workgroup_id', '=', 'w.workgroup_id')
            ->leftJoin('emp_department as d', 'e.dep_id', '=', 'd.dep_id')
            ->leftJoin('emp_position as p', 'e.pos_id', '=', 'p.pos_id');

        // เงื่อนไขค้นหาคำ (ชื่อ, นามสกุล, เลขบัตร, hik_id, emp_id)
        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $baseFilteredQuery->where(function ($q) use ($search) {
                $q->where('e.fname', 'ILIKE', $search)
                  ->orWhere('e.lname', 'ILIKE', $search)
                  ->orWhere('e.cid', 'ILIKE', $search)
                  ->orWhere('e.hik_id', 'ILIKE', $search)
                  ->orWhere(DB::raw('CAST(e.emp_id AS TEXT)'), 'ILIKE', $search);
            });
        }

        // เงื่อนไขกลุ่มงาน
        if ($request->filled('workgroup_id')) {
            $baseFilteredQuery->where('e.workgroup_id', $request->workgroup_id);
        }

        // เงื่อนไขงาน (แผนก) - ตรวจสอบว่าอยู่ในกลุ่มงานที่เลือกด้วย
        if ($request->filled('dep_id')) {
            $validDepIds = $departments->pluck('dep_id')->toArray();
            if (in_array($request->dep_id, $validDepIds)) {
                $baseFilteredQuery->where('e.dep_id', $request->dep_id);
            }
        }

        // เงื่อนไขสถานะเครื่องสแกนลายนิ้วมือ
        if ($request->filled('status')) {
            if ($request->status === 'registered') {
                $baseFilteredQuery->whereNotNull('e.hik_id')->where('e.hik_id', '!=', '');
            } elseif ($request->status === 'not_found') {
                $baseFilteredQuery->where(function ($q) {
                    $q->whereNull('e.hik_id')->orWhere('e.hik_id', '');
                });
            }
        }

        // 3. คำนวณ 4 Summary Boxes จาก $baseFilteredQuery (แปรผันตามผลลัพธ์ของ Select-Filter)
        $totalEmployees = (clone $baseFilteredQuery)->count('e.emp_id');

        $registeredCount = (clone $baseFilteredQuery)
            ->whereNotNull('e.hik_id')
            ->where('e.hik_id', '!=', '')
            ->count('e.emp_id');

        $todayWorkingCount = (clone $baseFilteredQuery)
            ->join('emp_log_access as l', 'e.hik_id', '=', 'l.hik_id')
            ->where('l.access_date', $today)
            ->distinct('e.emp_id')
            ->count('e.emp_id');

        $lastSyncTime = (clone $baseFilteredQuery)
            ->join('emp_log_access as l', 'e.hik_id', '=', 'l.hik_id')
            ->max('l.access_datetime');

        // 4. ดึงรายการบุคลากรสำหรับแสดงในตารางพร้อม Pagination
        $employees = (clone $baseFilteredQuery)
            ->select(
                'e.*',
                DB::raw('COALESCE(p.pos_name, e.pos_name, \'-\') as position_name'),
                DB::raw('COALESCE(w.workgroup_name, e.workgroup_name, \'-\') as workgroup_name'),
                DB::raw('COALESCE(d.dep_name, e.dep_name, \'-\') as department_name')
            )
            ->orderBy('e.emp_id', 'asc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.personnel.index', compact(
            'totalEmployees',
            'registeredCount',
            'todayWorkingCount',
            'lastSyncTime',
            'workgroups',
            'departments',
            'allDepartments',
            'positions',
            'employees'
        ));
    }

    /**
     * กดปุ่มรีเฟรช / จับคู่รหัสเครื่องสแกนนิ้ว ผ่าน PostgreSQL Stored Function
     */
    public function syncHikUsers(Request $request)
    {
        $updatedCount = $this->syncEmployeeHikIds();

        $this->writeActivityLog($request, null, 'SYNC_EMPLOYEE_HIK_IDS', [
            'updated_count' => $updatedCount,
            'actor_id'      => Auth::id(),
        ]);

        return redirect()->route('admin.personnel.index')
            ->with('swal_success', "อัปเดตการจับคู่รหัสเครื่องสแกนนิ้วเรียบร้อยแล้ว (อัปเดตทั้งหมด {$updatedCount} รายการ)");
    }

    /**
     * AJAX: ดึงประวัติการลงเวลาปฏิบัติงาน (emp_log_access)
     * - เปิดครั้งแรก: แสดงย้อนหลัง 1 เดือน
     * - เลือกเดือน/ปี: แสดงตามเดือนและปีที่เลือก
     */
    public function getAttendance(Request $request, $emp_id)
    {
        $employee = DB::table('emp_employee')->where('emp_id', $emp_id)->first();
        if (!$employee || empty($employee->hik_id)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'ไม่พบรหัสเครื่องสแกนนิ้วของบุคลากรนี้'
            ], 404);
        }

        $query = DB::table('emp_log_access')->where('hik_id', $employee->hik_id);

        if ($request->filled('month') && $request->filled('year')) {
            $query->whereMonth('access_date', $request->month)
                  ->whereYear('access_date', $request->year);
        } else {
            $oneMonthAgo = Carbon::now()->subMonth()->toDateString();
            $query->where('access_date', '>=', $oneMonthAgo);
        }

        $logs = $query->orderByDesc('access_datetime')
            ->get()
            ->map(function ($item) {
                return [
                    'access_date_thai'  => Carbon::parse($item->access_date)->addYears(543)->format('d/m/Y'),
                    'access_time'       => substr($item->access_time, 0, 8),
                    'device_name'       => $item->device_name ?? '-',
                    'auth_type'         => $item->auth_type ?? '-',
                    'direction'         => $item->direction ?? '-',
                    'attendance_status' => $item->attendance_status ?? '-',
                ];
            });

        return response()->json([
            'status'    => 'success',
            'full_name' => trim(($employee->pname ?? '') . $employee->fname . ' ' . $employee->lname),
            'hik_id'    => $employee->hik_id,
            'logs'      => $logs
        ]);
    }

    /**
     * แสดงหน้าฟอร์มเพิ่มข้อมูลบุคลากรใหม่
     */
    public function create()
    {
        $workgroups  = DB::table('emp_workgroup')->orderBy('workgroup_name')->get();
        $departments = DB::table('emp_department')->orderBy('dep_name')->get();
        $positions   = DB::table('emp_position')->orderBy('pos_name')->get();

        return view('admin.personnel.create', compact(
            'workgroups',
            'departments',
            'positions'
        ));
    }

    /**
     * บันทึกข้อมูลบุคลากรใหม่จาก Modal ในหน้า index
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'hik_id'       => 'nullable|string|max:50|unique:emp_employee,hik_id',
            'cid'          => 'nullable|string|max:13',
            'pname'        => 'nullable|string|max:50',
            'fname'        => 'required|string|max:100',
            'fname_old'    => 'nullable|string|max:100',
            'lname'        => 'required|string|max:100',
            'lname_old'    => 'nullable|string|max:100',
            'pos_id'       => 'nullable|integer',
            'dep_id'       => 'nullable|integer',
            'workgroup_id' => 'nullable|integer',
            'access_key'   => 'nullable|string|max:100',
        ], [
            'hik_id.unique'  => 'รหัสเครื่องสแกน (Hik ID) นี้ถูกใช้งานกับบุคลากรท่านอื่นแล้ว',
            'fname.required' => 'กรุณากรอกชื่อ',
            'lname.required' => 'กรุณากรอกนามสกุล',
        ]);

        $posName = $request->pos_id ? DB::table('emp_position')->where('pos_id', $request->pos_id)->value('pos_name') : null;
        $depName = $request->dep_id ? DB::table('emp_department')->where('dep_id', $request->dep_id)->value('dep_name') : null;
        $wgName  = $request->workgroup_id ? DB::table('emp_workgroup')->where('workgroup_id', $request->workgroup_id)->value('workgroup_name') : null;

        $insertData = [
            'hik_id'         => $validated['hik_id'],
            'cid'            => $validated['cid'],
            'pname'          => $validated['pname'],
            'fname'          => $validated['fname'],
            'fname_old'      => $validated['fname_old'],
            'lname'          => $validated['lname'],
            'lname_old'      => $validated['lname_old'],
            'pos_id'         => $validated['pos_id'],
            'pos_name'       => $posName,
            'dep_id'         => $validated['dep_id'],
            'dep_name'       => $depName,
            'workgroup_id'   => $validated['workgroup_id'],
            'workgroup_name' => $wgName,
            'access_key'     => $validated['access_key'],
            'd_update'       => now(),
        ];

        $newEmpId = DB::table('emp_employee')->insertGetId($insertData, 'emp_id');

        // หากเว้นว่าง hik_id ให้ลองจับคู่ผ่าน PostgreSQL Function อัตโนมัติ
        if (empty($validated['hik_id'])) {
            $this->syncEmployeeHikIds();
        }

        // บันทึก Activity Log
        $this->writeActivityLog($request, (int) $newEmpId, 'CREATE_EMPLOYEE', [
            'data'     => $insertData,
            'actor_id' => Auth::id(),
        ]);

        return redirect()->route('admin.personnel.index')
            ->with('swal_success', 'เพิ่มข้อมูลบุคลากรใหม่เรียบร้อยแล้ว');
    }

    /**
     * แก้ไขข้อมูลบุคลากรทุกฟิลด์ของตาราง emp_employee
     */
    public function update(Request $request, $emp_id)
    {
        $existing = DB::table('emp_employee')->where('emp_id', $emp_id)->first();
        if (!$existing) {
            return back()->with('swal_error', 'ไม่พบข้อมูลบุคลากรที่ต้องการแก้ไข');
        }

        $validated = $request->validate([
            'hik_id'       => 'nullable|string|max:50|unique:emp_employee,hik_id,' . $emp_id . ',emp_id',
            'cid'          => 'nullable|string|max:13',
            'pname'        => 'nullable|string|max:50',
            'fname'        => 'required|string|max:100',
            'fname_old'    => 'nullable|string|max:100',
            'lname'        => 'required|string|max:100',
            'lname_old'    => 'nullable|string|max:100',
            'pos_id'       => 'nullable|integer',
            'dep_id'       => 'nullable|integer',
            'workgroup_id' => 'nullable|integer',
            'access_key'   => 'nullable|string|max:100',
        ], [
            'hik_id.unique'  => 'รหัสเครื่องสแกน (Hik ID) นี้ถูกใช้งานกับบุคลากรท่านอื่นแล้ว',
            'fname.required' => 'กรุณากรอกชื่อ',
            'lname.required' => 'กรุณากรอกนามสกุล',
        ]);

        // ดึงชื่อตำแหน่ง งาน และกลุ่มงาน เพื่ออัปเดตคอลัมน์ *_name ให้สัมพันธ์กับ *_id
        $posName = $request->pos_id ? DB::table('emp_position')->where('pos_id', $request->pos_id)->value('pos_name') : null;
        $depName = $request->dep_id ? DB::table('emp_department')->where('dep_id', $request->dep_id)->value('dep_name') : null;
        $wgName  = $request->workgroup_id ? DB::table('emp_workgroup')->where('workgroup_id', $request->workgroup_id)->value('workgroup_name') : null;

        $updateData = [
            'hik_id'         => $validated['hik_id'],
            'cid'            => $validated['cid'],
            'pname'          => $validated['pname'],
            'fname'          => $validated['fname'],
            'fname_old'      => $validated['fname_old'],
            'lname'          => $validated['lname'],
            'lname_old'      => $validated['lname_old'],
            'pos_id'         => $validated['pos_id'],
            'pos_name'       => $posName,
            'dep_id'         => $validated['dep_id'],
            'dep_name'       => $depName,
            'workgroup_id'   => $validated['workgroup_id'],
            'workgroup_name' => $wgName,
            'access_key'     => $validated['access_key'],
            'd_update'       => now(),
        ];

        DB::table('emp_employee')
            ->where('emp_id', $emp_id)
            ->update($updateData);

        // หาก hik_id ยังว่างอยู่ ให้ลองจับคู่ผ่าน Stored Function ให้อัตโนมัติหลังแก้ไขชื่อ/ชื่อเดิม
        if (empty($validated['hik_id'])) {
            $this->syncEmployeeHikIds();
        }

        // บันทึก Activity Log
        $this->writeActivityLog($request, (int) $emp_id, 'UPDATE_EMPLOYEE', [
            'before'   => (array) $existing,
            'after'    => $updateData,
            'actor_id' => Auth::id(),
        ]);

        return back()->with('swal_success', 'แก้ไขข้อมูลบุคลากรเรียบร้อยแล้ว');
    }

    /**
     * ย้ายข้อมูลบุคลากรจาก emp_employee ไปยัง emp_termination_employment พร้อมระบุเงื่อนไข
     */
    public function terminate(Request $request, $emp_id)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ], [
            'reason.required' => 'กรุณาระบุเงื่อนไขหรือสาเหตุการย้าย/จำหน่ายข้อมูล',
        ]);

        $employee = DB::table('emp_employee')->where('emp_id', $emp_id)->first();
        if (!$employee) {
            return response()->json([
                'status'  => 'error',
                'message' => 'ไม่พบข้อมูลบุคลากรในระบบ'
            ], 404);
        }

        DB::transaction(function () use ($employee, $request, $emp_id) {
            $data          = (array) $employee;
            $targetColumns = Schema::getColumnListing('emp_termination_employment');

            // คัดเฉพาะคอลัมน์ที่ตรงกับโครงสร้างตาราง emp_termination_employment (ยกเว้น id ที่เป็น Auto-increment)
            unset($data['id']);
            $insertData = array_intersect_key($data, array_flip($targetColumns));

            if (in_array('termination_reason', $targetColumns)) {
                $insertData['termination_reason'] = $request->reason;
            }
            if (in_array('terminated_at', $targetColumns)) {
                $insertData['terminated_at'] = now();
            }
            if (in_array('terminated_by', $targetColumns)) {
                $insertData['terminated_by'] = Auth::id();
            }
            if (in_array('d_update', $targetColumns)) {
                $insertData['d_update'] = now();
            }

            // 1. บันทึกลงตาราง emp_termination_employment
            DB::table('emp_termination_employment')->insert($insertData);

            // 2. ลบออกจากตาราง emp_employee
            DB::table('emp_employee')->where('emp_id', $emp_id)->delete();

            // 3. บันทึก Activity Log
            $this->writeActivityLog($request, (int) $emp_id, 'TERMINATE_EMPLOYEE', [
                'reason'        => $request->reason,
                'employee_data' => (array) $employee,
                'actor_id'      => Auth::id(),
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'ย้ายข้อมูลบุคลากรไปยังทะเบียนพ้นสภาพเรียบร้อยแล้ว'
        ]);
    }

    /**
     * เรียกใช้ PostgreSQL Stored Function: public.sync_employee_hik_ids()
     */
    private function syncEmployeeHikIds(): int
    {
        $result = DB::selectOne('SELECT "public"."sync_employee_hik_ids"() AS updated_count');

        return (int) ($result->updated_count ?? 0);
    }

    /**
     * บันทึกประวัติการใช้งานลงตาราง emp_acctivity_logs
     */
    private function writeActivityLog(Request $request, ?int $empId, string $event, array $actionData): void
    {
        if (!Schema::hasTable('emp_acctivity_logs')) {
            return;
        }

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
