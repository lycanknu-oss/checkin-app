<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AttendanceReportController extends Controller
{
    public function index(Request $request)
    {
        // 1. รับค่า Filter เดือน / ปี / กลุ่มงาน / งาน / คำค้นหา
        $selectedMonth = (int) ($request->input('month') ?: date('n'));
        $selectedYear  = (int) ($request->input('year') ?: date('Y'));

        $thaiMonths = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
        ];

        $startOfMonth = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
        $endOfMonth   = $startOfMonth->copy()->endOfMonth();
        $daysInMonth  = $startOfMonth->daysInMonth;
        $todayStr     = Carbon::today()->toDateString();

        // 2. ข้อมูลสำหรับ Select-Filter
        $workgroups = DB::table('emp_workgroup')->orderBy('workgroup_name')->get();
        $departments = DB::table('emp_department')
            ->when($request->filled('workgroup_id'), function ($q) use ($request) {
                $q->where('workgroup_id', $request->workgroup_id);
            })
            ->orderBy('dep_name')
            ->get();

        // 3. ดึงรายชื่อบุคลากรทั้งหมดตาม Filter
        $empQuery = DB::table('emp_employee as e')
            ->leftJoin('emp_workgroup as w', 'e.workgroup_id', '=', 'w.workgroup_id')
            ->leftJoin('emp_department as d', 'e.dep_id', '=', 'd.dep_id')
            ->leftJoin('emp_position as p', 'e.pos_id', '=', 'p.pos_id')
            ->leftJoin(DB::raw('(
                SELECT DISTINCT ON (TRIM(fname), TRIM(lname))
                    hik_id, TRIM(fname) as h_fname, TRIM(lname) as h_lname
                FROM emp_hikusers
                ORDER BY TRIM(fname), TRIM(lname), d_update DESC NULLS LAST
            ) as h'), function ($join) {
                $join->on(DB::raw('TRIM(e.fname)'), '=', 'h.h_fname')
                     ->on(DB::raw('TRIM(e.lname)'), '=', 'h.h_lname');
            })
            ->select(
                'e.emp_id',
                'e.pname',
                'e.fname',
                'e.lname',
                DB::raw('COALESCE(h.hik_id, e.hik_id) as resolved_hik_id'),
                DB::raw('COALESCE(p.pos_name, e.pos_name, \'-\') as position_name'),
                DB::raw('COALESCE(w.workgroup_name, e.workgroup_name, \'-\') as workgroup_name'),
                DB::raw('COALESCE(d.dep_name, e.dep_name, \'-\') as department_name')
            );

        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $empQuery->where(function ($q) use ($search) {
                $q->where('e.fname', 'ILIKE', $search)
                  ->orWhere('e.lname', 'ILIKE', $search)
                  ->orWhere(DB::raw("CONCAT(e.pname, e.fname, ' ', e.lname)"), 'ILIKE', $search);
            });
        }

        if ($request->filled('workgroup_id')) {
            $empQuery->where('e.workgroup_id', $request->workgroup_id);
        }

        if ($request->filled('dep_id')) {
            $validDepIds = $departments->pluck('dep_id')->toArray();
            if (in_array($request->dep_id, $validDepIds)) {
                $empQuery->where('e.dep_id', $request->dep_id);
            }
        }

        $employees = $empQuery->orderBy('e.emp_id', 'asc')->get();

        // 4. ดึง Log การสแกนนิ้วทั้งเดือนของบุคลากรกลุ่มที่กรอง (PostgreSQL Aggregation)
        $hikIds = $employees->pluck('resolved_hik_id')->filter()->unique()->values()->toArray();
        $empIds = $employees->pluck('emp_id')->toArray();

        $dailyLogsMap = [];
        if (!empty($hikIds)) {
            $rawLogs = DB::table('emp_log_access')
                ->whereIn('hik_id', $hikIds)
                ->whereBetween('access_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->select(
                    'hik_id',
                    'access_date',
                    // เวลามาทำงาน: รายการแรกของวันนั้น แต่ไม่น้อยกว่า 05:00:00
                    DB::raw("MIN(CASE WHEN access_time >= '05:00:00' THEN access_time END) as check_in"),
                    // เวลาเลิกงาน: ช่วงเวลาแรกหลัง 16:00:00 (ตั้งแต่ 16:00:00 เป็นต้นไป)
                    DB::raw("MIN(CASE WHEN access_time >= '16:00:00' THEN access_time END) as check_out")
                )
                ->groupBy('hik_id', 'access_date')
                ->get();

            foreach ($rawLogs as $log) {
                $dailyLogsMap[$log->hik_id][$log->access_date] = [
                    'in'  => $log->check_in ? substr($log->check_in, 0, 5) : null,
                    'out' => $log->check_out ? substr($log->check_out, 0, 5) : null,
                ];
            }
        }

        // 5. ดึงข้อมูลวันลา / ไปราชการ ที่คาบเกี่ยวในเดือนนี้
        $leavesMap = [];
        if (!empty($empIds)) {
            $rawLeaves = DB::table('emp_employee_offday')
                ->whereIn('emp_id', $empIds)
                ->where('status', 'APPROVED')
                ->where('start_date', '<=', $endOfMonth->toDateString())
                ->where('end_date', '>=', $startOfMonth->toDateString())
                ->get();

            foreach ($rawLeaves as $lv) {
                $lvStart = Carbon::parse($lv->start_date)->max($startOfMonth);
                $lvEnd   = Carbon::parse($lv->end_date)->min($endOfMonth);
                for ($d = $lvStart->copy(); $d->lte($lvEnd); $d->addDay()) {
                    $leavesMap[$lv->emp_id][$d->toDateString()] = [
                        'leave_name' => $lv->leave_name,
                        'leave_type' => $lv->leave_type, // 1 = ลาหยุด, 2 = ไปราชการ
                    ];
                }
            }
        }

        // 6. สร้าง Matrix รายวัน (1..31) และคำนวณตัวเลข Summary Boxes (อ้างอิงวันอ้างอิงล่าสุดในเดือนนั้น)
        // หากเป็นเดือนปัจจุบัน ใช้วันที่ปัจจุบันเป็นตัวนับ Summary Box, หากเป็นเดือนย้อนหลัง ใช้วันทำการล่าสุดของเดือนนั้น
        $summaryRefDate = ($selectedYear == date('Y') && $selectedMonth == date('n'))
            ? $todayStr
            : $endOfMonth->toDateString();

        $summary = [
            'working_total' => 0, // มาทำงานทั้งหมด (ตรงเวลา + สาย)
            'on_time'       => 0, // มาตรงเวลา (เขียว <= 08:00)
            'late'          => 0, // มาสาย (เหลือง 08:01 - 08:45)
            'absent'        => 0, // ขาดงาน (แดง > 08:45 หรือไม่มีสแกนในวันทำการ)
            'on_leave'      => 0, // ลา / ไปราชการ
        ];

        $reportRows = [];
        foreach ($employees as $emp) {
            $daysData = [];

            for ($day = 1; $day <= 31; $day++) {
                if ($day > $daysInMonth) {
                    $daysData[$day] = ['type' => 'invalid_day'];
                    continue;
                }

                $dateObj   = Carbon::create($selectedYear, $selectedMonth, $day);
                $dateStr   = $dateObj->toDateString();
                $isWeekend = $dateObj->isWeekend();
                $isFuture  = $dateStr > $todayStr;

                $scan  = $emp->resolved_hik_id ? ($dailyLogsMap[$emp->resolved_hik_id][$dateStr] ?? null) : null;
                $leave = $leavesMap[$emp->emp_id][$dateStr] ?? null;

                $inTime  = $scan['in'] ?? null;
                $outTime = $scan['out'] ?? null;
                $status  = 'none';

                if ($inTime) {
                    // มีเวลาสแกนเข้างานหลัง 05:00 น.
                    if ($inTime <= '08:00') {
                        $status = 'green';   // เขียว: มาก่อนหรือเท่ากับ 08.00 น.
                    } elseif ($inTime <= '08:45') {
                        $status = 'yellow';  // เหลือง: มาเกิน 08.00 น. แต่ไม่เกิน 08.45 น.
                    } else {
                        $status = 'red';     // แดง: มาเกิน 08.45 น.
                    }
                } elseif ($leave) {
                    $status = 'leave';       // ลา / ไปราชการ
                } elseif (!$isWeekend && !$isFuture) {
                    $status = 'red';         // แดง: วันทำการที่ผ่านมาแล้วแต่ไม่พบเวลาสแกน (ขาดงาน)
                } elseif ($isWeekend) {
                    $status = 'weekend';     // เสาร์ - อาทิตย์
                }

                $daysData[$day] = [
                    'type'       => 'valid_day',
                    'date_str'   => $dateStr,
                    'is_weekend' => $isWeekend,
                    'in'         => $inTime,
                    'out'        => $outTime,
                    'status'     => $status,
                    'leave_name' => $leave['leave_name'] ?? null,
                ];

                // นับสถิติลงใน 5 Summary Boxes ณ วันที่อ้างอิง ($summaryRefDate)
                if ($dateStr === $summaryRefDate) {
                    if ($status === 'green') {
                        $summary['on_time']++;
                        $summary['working_total']++;
                    } elseif ($status === 'yellow') {
                        $summary['late']++;
                        $summary['working_total']++;
                    } elseif ($status === 'leave') {
                        $summary['on_leave']++;
                    } elseif ($status === 'red') {
                        $summary['absent']++;
                    }
                }
            }

            $reportRows[] = [
                'emp'  => $emp,
                'days' => $daysData,
            ];
        }

        return view('admin.reports.attendance', compact(
            'selectedMonth',
            'selectedYear',
            'thaiMonths',
            'daysInMonth',
            'summaryRefDate',
            'workgroups',
            'departments',
            'summary',
            'reportRows'
        ));
    }
}
