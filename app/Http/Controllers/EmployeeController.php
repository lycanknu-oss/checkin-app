<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $workgroupId = $request->input('workgroup_id');
        $depId = $request->input('dep_id');

        // ค้นหาคอลัมน์วันที่/เวลาใน emp_log_access อัตโนมัติ (สำหรับดึงเวลาสแกนล่าสุด)
        $logColumns = Schema::getColumnListing('emp_log_access');
        $possibleDateCols = [
            'auth_datetime', 'access_datetime', 'checktime', 'auth_date',
            'access_date', 'log_datetime', 'log_date', 'event_time',
            'swipe_time', 'created_at', 'd_update'
        ];
        $dateColumn = null;
        foreach ($possibleDateCols as $col) {
            if (in_array($col, $logColumns)) {
                $dateColumn = $col;
                break;
            }
        }
        if (!$dateColumn) {
            $colInfo = DB::selectOne("
                SELECT column_name
                FROM information_schema.columns
                WHERE table_schema = 'public'
                  AND table_name = 'emp_log_access'
                  AND data_type IN ('timestamp without time zone', 'timestamp with time zone', 'date')
                LIMIT 1
            ");
            $dateColumn = $colInfo->column_name ?? null;
        }

        // 1. ดึงรายชื่อกลุ่มงานทั้งหมดสำหรับ Dropdown
        $workgroups = DB::table('emp_workgroup')
            ->where('workgroup_id', '>', 0)
            ->orderBy('workgroup_id')
            ->get();

        // 2. ดึงรายชื่องาน (กรองตามกลุ่มงานถ้ามีการเลือก)
        $departmentsQuery = DB::table('emp_department')
            ->where('dep_id', '>', 0)
            ->orderBy('dep_id');

        if (!empty($workgroupId)) {
            $departmentsQuery->where('workgroup_id', $workgroupId);
        }
        $departments = $departmentsQuery->get();

        // 3. กำหนดข้อความแสดงบน Box Row 1
        $selectedWorkgroupName = 'ทั้งหมด';
        if (!empty($workgroupId)) {
            $wg = $workgroups->firstWhere('workgroup_id', $workgroupId);
            $selectedWorkgroupName = $wg ? $wg->workgroup_name : 'ทั้งหมด';
        }

        $selectedDepName = 'ทั้งหมด';
        if (!empty($depId)) {
            $dp = DB::table('emp_department')->where('dep_id', $depId)->first();
            $selectedDepName = $dp ? $dp->dep_name : 'ทั้งหมด';
        }

        // 4. Query หลักดึงข้อมูลบุคลากร + เช็กการลงทะเบียนจาก emp_hikusers (ด้วยชื่อ-นามสกุล) + เวลาสแกนล่าสุดจาก emp_log_access
        $latestLogSubquery = $dateColumn
            ? "(SELECT hik_id, MAX(\"{$dateColumn}\") as last_scan FROM emp_log_access GROUP BY hik_id) as l"
            : "(SELECT NULL::varchar as hik_id, NULL::timestamp as last_scan WHERE false) as l";

        $employeesQuery = DB::table('emp_employee as e')
            ->leftJoin('emp_workgroup as w', 'e.workgroup_id', '=', 'w.workgroup_id')
            ->leftJoin('emp_department as d', 'e.dep_id', '=', 'd.dep_id')
            ->leftJoin('emp_position as p', 'e.pos_id', '=', 'p.pos_id')
            // เงื่อนไขค้นหาจาก emp_hikusers ด้วย ชื่อ และ นามสกุล (TRIM ป้องกันช่องว่างเกิน)
            ->leftJoin('emp_hikusers as h', function ($join) {
                $join->on(DB::raw('TRIM(e.fname)'), '=', DB::raw('TRIM(h.fname)'))
                     ->on(DB::raw('TRIM(e.lname)'), '=', DB::raw('TRIM(h.lname)'));
            })
            // ดึงวัน/เวลาล่าสุดที่ลงทะเบียน/สแกนจาก emp_log_access (อ้างอิง hik_id)
            ->leftJoin(DB::raw($latestLogSubquery), function ($join) {
                $join->on(DB::raw('COALESCE(NULLIF(e.hik_id, \'\'), h.hik_id)'), '=', 'l.hik_id');
            })
            ->select(
                'e.emp_id',
                DB::raw('COALESCE(NULLIF(e.hik_id, \'\'), h.hik_id) as display_hik_id'),
                'e.pname',
                'e.fname',
                'e.lname',
                DB::raw('COALESCE(NULLIF(e.pos_name, \'\'), p.pos_name) as position_name'),
                DB::raw('COALESCE(w.workgroup_name, e.workgroup_name) as workgroup_name'),
                DB::raw('COALESCE(d.dep_name, e.dep_name) as dep_name'),
                DB::raw('CASE WHEN h.hik_id IS NOT NULL THEN 1 ELSE 0 END as is_registered'),
                'l.last_scan'
            );

        // กรองข้อมูลตามตัวเลือก Row 2
        if (!empty($workgroupId)) {
            $employeesQuery->where('e.workgroup_id', $workgroupId);
        }
        if (!empty($depId)) {
            $employeesQuery->where('e.dep_id', $depId);
        }

        $employees = $employeesQuery
            ->orderBy('e.workgroup_id')
            ->orderBy('e.dep_id')
            ->orderBy('e.emp_id')
            ->get();

        // 5. คำนวณจำนวนสำหรับ Box Row 1
        $totalCount = $employees->count();
        $registeredCount = $employees->where('is_registered', 1)->count();

        return view('employees.index', compact(
            'workgroups',
            'departments',
            'workgroupId',
            'depId',
            'selectedWorkgroupName',
            'selectedDepName',
            'totalCount',
            'registeredCount',
            'employees'
        ));
    }

    // API สำหรับโหลดรายชื่องานเมื่อเลือกกลุ่มงาน (jQuery AJAX)
    public function getDepartmentsByWorkgroup(Request $request)
    {
        $workgroupId = $request->input('workgroup_id');

        $query = DB::table('emp_department')
            ->where('dep_id', '>', 0)
            ->orderBy('dep_id');

        if (!empty($workgroupId)) {
            $query->where('workgroup_id', $workgroupId);
        }

        return response()->json($query->get(['dep_id', 'dep_name', 'workgroup_id']));
    }
}
