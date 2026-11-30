<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $targetDate = $request->input('date', Carbon::today()->toDateString());

        // ค้นหาชื่อคอลัมน์วันที่/เวลาสแกนในตาราง emp_log_access อัตโนมัติ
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

        // หากยังไม่พบชื่อในรายการด้านบน ให้หาคอลัมน์ชนิด date หรือ timestamp ตัวแรกในตาราง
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

        // 1. สถิติ Row 1 (KPI Cards)
        $totalEmployees = DB::table('emp_employee')->count();

        $registeredEmployees = DB::table('emp_employee as e')
            ->join('emp_hikusers as h', 'e.hik_id', '=', 'h.hik_id')
            ->count();

        // นับบุคลากรที่มาลงเวลางานวันนี้ (หากพบคอลัมน์วันที่ใน emp_log_access)
        $checkedInToday = 0;
        if ($dateColumn) {
            $checkedInToday = DB::table('emp_log_access as l')
                ->join('emp_employee as e', 'l.hik_id', '=', 'e.hik_id')
                ->whereDate("l.{$dateColumn}", $targetDate)
                ->distinct('l.hik_id')
                ->count('l.hik_id');
        }

        $attendanceRate = $totalEmployees > 0
            ? round(($checkedInToday / $totalEmployees) * 100, 2)
            : 0;

        // Subquery ดึงรหัส hik_id ที่มาลงเวลาในวันที่เลือก
        $logSubquery = $dateColumn
            ? "(SELECT DISTINCT hik_id FROM emp_log_access WHERE DATE(\"{$dateColumn}\") = '{$targetDate}') as l"
            : "(SELECT NULL::varchar as hik_id WHERE false) as l";

        // 2. ข้อมูล Row 2 (Col-10): กราฟเปรียบเทียบรายกลุ่มงาน
        $workgroupStats = DB::table('emp_workgroup as w')
            ->leftJoin('emp_employee as e', 'w.workgroup_id', '=', 'e.workgroup_id')
            ->leftJoin(DB::raw($logSubquery), 'e.hik_id', '=', 'l.hik_id')
            ->where('w.workgroup_id', '>', 0)
            ->select(
                'w.workgroup_id',
                'w.workgroup_name',
                DB::raw('COUNT(DISTINCT e.emp_id) as total_emp'),
                DB::raw('COUNT(DISTINCT l.hik_id) as present_emp')
            )
            ->groupBy('w.workgroup_id', 'w.workgroup_name')
            ->orderBy('w.workgroup_id')
            ->get();

        // 3. ข้อมูล Row 3 (Table): สรุปรายกลุ่มงาน และ งาน (Department)
        $departmentStats = DB::table('emp_department as d')
            ->leftJoin('emp_workgroup as w', 'd.workgroup_id', '=', 'w.workgroup_id')
            ->leftJoin('emp_employee as e', 'd.dep_id', '=', 'e.dep_id')
            ->leftJoin(DB::raw($logSubquery), 'e.hik_id', '=', 'l.hik_id')
            ->where('d.dep_id', '>', 0)
            ->select(
                'd.dep_id',
                'w.workgroup_name',
                'd.dep_name',
                DB::raw('COUNT(DISTINCT e.emp_id) as total_emp'),
                DB::raw('COUNT(DISTINCT l.hik_id) as present_emp')
            )
            ->groupBy('d.dep_id', 'w.workgroup_name', 'd.dep_name', 'w.workgroup_id')
            ->orderBy('w.workgroup_id')
            ->orderBy('d.dep_id')
            ->get()
            ->map(function ($item) {
                $item->rate = $item->total_emp > 0
                    ? round(($item->present_emp / $item->total_emp) * 100, 1)
                    : 0;
                return $item;
            });

        return view('dashboard', compact(
            'targetDate',
            'totalEmployees',
            'registeredEmployees',
            'checkedInToday',
            'attendanceRate',
            'workgroupStats',
            'departmentStats'
        ));
    }

    public function search(Request $request)
    {
        $q = trim($request->input('q', ''));
        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $results = DB::table('emp_employee')
            ->where('fname', 'ILIKE', "%{$q}%")
            ->orWhere('lname', 'ILIKE', "%{$q}%")
            ->orWhere('hik_id', 'ILIKE', "%{$q}%")
            ->orWhere('dep_name', 'ILIKE', "%{$q}%")
            ->select('emp_id', 'hik_id', 'pname', 'fname', 'lname', 'pos_name', 'dep_name', 'workgroup_name')
            ->limit(10)
            ->get();

        return response()->json($results);
    }
}
