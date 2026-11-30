@extends('admin.layouts.app')

@section('title', 'แผงควบคุมสำหรับเจ้าหน้าที่ - รพ.พิบูลมังสาหาร')
@section('page_title', 'แผงควบคุมภาพรวมระบบ (Admin Dashboard)')

@section('content')

    <!-- ==================== ROW 1: KPI CARDS สำหรับผู้ดูแลระบบ ==================== -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <!-- บุคลากรในระบบ HR -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 border-l-4 border-l-blue-600 flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500">บุคลากรทั้งหมด (emp_employee)</p>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <h2 class="text-2xl font-bold text-slate-800">{{ number_format($totalEmployees) }}</h2>
                    <span class="text-xs text-slate-500">คน</span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <i data-lucide="users" class="w-5 h-5"></i>
            </div>
        </div>

        <!-- ผู้ใช้งานในเครื่องสแกน -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 border-l-4 border-l-indigo-600 flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500">ข้อมูลเครื่องสแกน (emp_hikusers)</p>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <h2 class="text-2xl font-bold text-slate-800">{{ number_format($totalHikUsers) }}</h2>
                    <span class="text-xs text-slate-500">รายการ</span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <i data-lucide="fingerprint" class="w-5 h-5"></i>
            </div>
        </div>

        <!-- รายการที่ยังไม่มี hik_id -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 border-l-4 border-l-rose-500 flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500">ยังไม่จับคู่รหัสสแกน (hik_id ว่าง)</p>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <h2 class="text-2xl font-bold text-rose-600">{{ number_format($unmatchedEmployees) }}</h2>
                    <span class="text-xs text-slate-500">คน</span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <i data-lucide="user-x" class="w-5 h-5"></i>
            </div>
        </div>

        <!-- สแกนเข้างานวันนี้ -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 border-l-4 border-l-emerald-600 flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500">ลงเวลาปฏิบัติงานวันนี้</p>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <h2 class="text-2xl font-bold text-emerald-700">{{ number_format($todayScanCount) }}</h2>
                    <span class="text-xs text-slate-500">คน</span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i data-lucide="check-circle-2" class="w-5 h-5"></i>
            </div>
        </div>
    </div>

    <!-- ==================== ROW 2: ตารางตรวจสอบข้อมูล 2 คอลัมน์ ==================== -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- คอลัมน์ซ้าย: บุคลากรที่ยังไม่จับคู่รหัสเครื่องสแกน -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-rose-500"></i>
                        บุคลากรที่ยังไม่มีรหัสเครื่องสแกน (hik_id)
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">แสดง 10 รายการแรกที่ต้องตรวจสอบการลงทะเบียนใน HikCentral</p>
                </div>
                <a href="{{ route('employees.index') }}" class="text-xs font-semibold text-moph-600 hover:underline">
                    ดูทั้งหมด &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                            <th class="py-3 px-4">ชื่อ-นามสกุล</th>
                            <th class="py-3 px-4">ตำแหน่ง</th>
                            <th class="py-3 px-4">งาน / แผนก</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($pendingEmployees as $emp)
                            <tr class="hover:bg-rose-50/40">
                                <td class="py-2.5 px-4 font-medium text-slate-800 whitespace-nowrap">
                                    {{ ($emp->pname ?? '') . $emp->fname . ' ' . $emp->lname }}
                                </td>
                                <td class="py-2.5 px-4 text-xs text-slate-600">{{ $emp->pos_name ?: '-' }}</td>
                                <td class="py-2.5 px-4 text-xs text-slate-600">{{ $emp->dep_name ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-8 text-center text-emerald-600 text-sm font-medium">
                                    บุคลากรทุกคนจับคู่รหัสเครื่องสแกนครบถ้วนแล้ว
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- คอลัมน์ขวา: รายการสแกนเข้า-ออกล่าสุด -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        <i data-lucide="clock" class="w-4 h-4 text-emerald-600"></i>
                        บันทึกการสแกนเข้า-ออกล่าสุด (10 รายการ)
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">ข้อมูลล่าสุดจากตาราง emp_log_access</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                            <th class="py-3 px-4 w-20">ID</th>
                            <th class="py-3 px-4">ชื่อ-นามสกุล</th>
                            <th class="py-3 px-4 text-right">วัน/เวลาสแกน</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentLogs as $log)
                            <tr class="hover:bg-emerald-50/40">
                                <td class="py-2.5 px-4 font-mono text-xs font-semibold text-slate-700">{{ $log->hik_id }}</td>
                                <td class="py-2.5 px-4">
                                    <div class="font-medium text-slate-800">{{ $log->full_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $log->dep_name }}</div>
                                </td>
                                <td class="py-2.5 px-4 text-right font-mono text-xs text-emerald-700 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($log->scan_time)->format('d/m/Y H:i:s') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-8 text-center text-slate-400 text-sm">
                                    ยังไม่มีข้อมูลการสแกนในตาราง emp_log_access
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

@endsection
