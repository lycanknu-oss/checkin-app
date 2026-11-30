<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class AdminController extends Controller
{
    public function dashboard()
    {
        $today = Carbon::today()->toDateString();

        // 1. สถิติสำหรับเจ้าหน้าที่
        $totalEmployees = DB::table('emp_employee')->count();
        $totalHikUsers = DB::table('emp_hikusers')->count();

        // นับบุคลากรที่ยังไม่มี hik_id หรือยังไม่ได้จับคู่กับเครื่องสแกน
        $unmatchedEmployees = DB::table('emp_employee')
            ->whereNull('hik_id')
            ->orWhere('hik_id', '')
            ->count();

        // ดึงรายการบุคลากรที่ยังไม่มี hik_id (10 รายการแรก) เพื่อให้เจ้าหน้าที่ตรวจสอบ
        $pendingEmployees = DB::table('emp_employee')
            ->whereNull('hik_id')
            ->orWhere('hik_id', '')
            ->select('emp_id', 'pname', 'fname', 'lname', 'pos_name', 'dep_name', 'workgroup_name')
            ->orderBy('emp_id')
            ->limit(10)
            ->get();

        // 2. ค้นหาคอลัมน์วันที่/เวลาสแกนใน emp_log_access อัตโนมัติเพื่อดึง Log ล่าสุด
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

        $todayScanCount = 0;
        $recentLogs = collect();

        if ($dateColumn) {
            $todayScanCount = DB::table('emp_log_access')
                ->whereDate($dateColumn, $today)
                ->distinct('hik_id')
                ->count('hik_id');

            $recentLogs = DB::table('emp_log_access as l')
                ->leftJoin('emp_employee as e', 'l.hik_id', '=', 'e.hik_id')
                ->leftJoin('emp_hikusers as h', 'l.hik_id', '=', 'h.hik_id')
                ->select(
                    'l.hik_id',
                    DB::raw("l.\"{$dateColumn}\" as scan_time"),
                    DB::raw("COALESCE(CONCAT(e.pname, e.fname, ' ', e.lname), CONCAT(h.fname, ' ', h.lname), 'ไม่พบชื่อในระบบ') as full_name"),
                    DB::raw("COALESCE(e.dep_name, h.dep_name, '-') as dep_name")
                )
                ->orderByDesc("l.{$dateColumn}")
                ->limit(10)
                ->get();
        }

        return view('admin.dashboard', compact(
            'totalEmployees',
            'totalHikUsers',
            'unmatchedEmployees',
            'todayScanCount',
            'pendingEmployees',
            'recentLogs'
        ));
    }
}
