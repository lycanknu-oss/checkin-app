@extends('admin.layouts.app')

@section('title', 'ข้อมูลบุคลากร - ระบบจัดการสำหรับเจ้าหน้าที่')
@section('page_title', 'ข้อมูลบุคลากร')

@section('content')
<div class="space-y-6">

    <!-- ==================== 1. SUMMARY BOXES (4 กล่องสรุปข้อมูล) ==================== -->
    @php
        $isFiltered = request()->filled('search') || request()->filled('workgroup_id') || request()->filled('dep_id') || request()->filled('status');
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Box 1 -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-1.5">
                        <p class="text-xs font-medium text-slate-500">จำนวนบุคลากรทั้งหมด</p>
                        @if($isFiltered)
                            <span class="px-1.5 py-0.5 text-[10px] rounded bg-blue-50 text-blue-600 font-medium">ตามตัวกรอง</span>
                        @endif
                    </div>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($totalEmployees) }} <span class="text-xs font-normal text-slate-400">คน</span></h3>
                </div>
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="users" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- Box 2 -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-1.5">
                        <p class="text-xs font-medium text-slate-500">จำนวนบุคลากรลงทะเบียนแล้ว</p>
                    </div>
                    <h3 class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($registeredCount) }} <span class="text-xs font-normal text-slate-400">คน</span></h3>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="fingerprint" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- Box 3 -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">จำนวนบุคลากรที่มาทำงานวันนี้</p>
                    <h3 class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($todayWorkingCount) }} <span class="text-xs font-normal text-slate-400">คน</span></h3>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="user-check" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- Box 4 -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">อัพเดทข้อมูลสแกนล่าสุด</p>
                    <h3 class="text-base font-bold text-slate-800 mt-1.5">
                        @if($lastSyncTime)
                            {{ \Carbon\Carbon::parse($lastSyncTime)->addYears(543)->format('d/m/Y H:i') }} น.
                        @else
                            <span class="text-slate-400 font-normal">ไม่มีข้อมูล</span>
                        @endif
                    </h3>
                </div>
                <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i data-lucide="clock" class="w-5 h-5"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== 2. ACTION BUTTONS & SELECT FILTERS ==================== -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-800">ทะเบียนรายชื่อบุคลากร</h2>
                <p class="text-xs text-slate-500">ตรวจสอบสถานะการลงทะเบียนเครื่องสแกนลายนิ้วมือและจัดการข้อมูลบุคลากร</p>
            </div>

            <!-- Button Actions -->
            <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="openCreateEmployeeModal()"
                        class="inline-flex items-center gap-1.5 bg-moph-600 hover:bg-moph-700 text-white text-xs sm:text-sm font-medium px-3.5 py-2 rounded-xl shadow-sm transition">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    <span>เพิ่มข้อมูลบุคลากร</span>
                </button>
                <a href="{{ route('admin.personnel.report', request()->query()) }}"
                class="inline-flex items-center gap-1.5 bg-sky-600 hover:bg-sky-700 text-white text-xs sm:text-sm font-medium px-3.5 py-2 rounded-xl shadow-sm transition">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    <span>รายงานข้อมูลบุคลากร</span>
                </a>

                <!-- ปุ่มรีเฟรช + รัน Function Update hik_id -->
                <form method="POST" action="{{ route('admin.personnel.sync_hik') }}" class="inline">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-medium px-3.5 py-2 rounded-xl transition">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        <span>รีเฟรช / จับคู่สแกนนิ้ว</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Select Filters & Search -->
        <form method="GET" action="{{ route('admin.personnel.index') }}" id="filterForm" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">ค้นหาบุคลากร</label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                    <input type="text" name="search" id="filterSearch" value="{{ request('search') }}"
                           placeholder="พิมพ์ชื่อ, นามสกุล, ID หรือเลขบัตรประชาชน..."
                           class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-moph-600/20 focus:border-moph-600 transition">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">กลุ่มงาน</label>
                <select name="workgroup_id" id="filterWorkgroup" onchange="handleWorkgroupChange(this)"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-moph-600/20 focus:border-moph-600 transition">
                    <option value="">-- ทั้งหมด --</option>
                    @foreach($workgroups as $wg)
                        <option value="{{ $wg->workgroup_id }}" {{ request('workgroup_id') == $wg->workgroup_id ? 'selected' : '' }}>
                            {{ $wg->workgroup_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">งาน (แผนก)</label>
                <select name="dep_id" id="filterDepartment" onchange="this.form.submit()"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-moph-600/20 focus:border-moph-600 transition">
                    <option value="">-- ทั้งหมด --</option>
                    @foreach($departments as $dep)
                        <option value="{{ $dep->dep_id }}" {{ request('dep_id') == $dep->dep_id ? 'selected' : '' }}>
                            {{ $dep->dep_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">สถานะเครื่องสแกน</label>
                <select name="status" id="filterStatus" onchange="this.form.submit()"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-moph-600/20 focus:border-moph-600 transition">
                    <option value="">-- ทั้งหมด --</option>
                    <option value="registered" {{ request('status') === 'registered' ? 'selected' : '' }}>ลงทะเบียน</option>
                    <option value="not_found" {{ request('status') === 'not_found' ? 'selected' : '' }}>ไม่พบข้อมูล</option>
                </select>
            </div>
        </form>
    </div>

    <!-- ==================== 3. DATA TABLE (ตารางข้อมูลบุคลากร) ==================== -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-heading text-xs font-semibold">
                        <th class="py-3.5 px-4 text-center w-14">ลำดับ</th>
                        <th class="py-3.5 px-4 w-20">ID</th>
                        <th class="py-3.5 px-4">คำนำหน้า-ชื่อ-นามสกุล</th>
                        <th class="py-3.5 px-4">ตำแหน่ง</th>
                        <th class="py-3.5 px-4">กลุ่มงาน</th>
                        <th class="py-3.5 px-4">งาน</th>
                        <th class="py-3.5 px-4 text-center">เครื่องสแกนลายนิ้วมือ</th>
                        <th class="py-3.5 px-4 text-center w-48">ตัวเลือก</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
                    @forelse($employees as $index => $emp)
                        @php
                            $hasHikUser = !empty($emp->hik_id);
                            $fullName = ($emp->pname ?? '') . $emp->fname . ' ' . $emp->lname;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 text-center text-slate-500">
                                {{ $employees->firstItem() + $index }}
                            </td>

                            <td class="py-3.5 px-4 font-mono text-xs font-semibold text-slate-600">
                                #{{ $emp->emp_id }}
                            </td>

                            <td class="py-3.5 px-4 font-medium text-slate-900">
                                {{ $fullName }}
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $emp->position_name }}
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $emp->workgroup_name }}
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $emp->department_name }}
                            </td>

                            <!-- เครื่องสแกนลายนิ้วมือ -->
                            <td class="py-3.5 px-4 text-center">
                                @if($hasHikUser)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200"
                                          title="Hik ID: {{ $emp->hik_id }}">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        ลงทะเบียนแล้ว
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        ไม่พบข้อมูล
                                    </span>
                                @endif
                            </td>

                            <!-- คอลัมน์ตัวเลือก: แสดง, แก้ไข, ลบ -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- ปุ่มแสดง: disable หากไม่พบ ID จาก hikusers -->
                                    <button type="button"
                                        {{ !$hasHikUser ? 'disabled' : '' }}
                                        onclick="openAttendanceModal({{ $emp->emp_id }})"
                                        title="{{ $hasHikUser ? 'แสดงประวัติการทำงาน' : 'ไม่พบข้อมูลในเครื่องสแกนนิ้ว' }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium transition
                                        {{ $hasHikUser
                                            ? 'bg-sky-50 text-sky-700 hover:bg-sky-100 border border-sky-200 cursor-pointer'
                                            : 'bg-slate-100 text-slate-400 border border-slate-200 opacity-50 cursor-not-allowed' }}">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        <span>แสดง</span>
                                    </button>

                                    <!-- ปุ่มแก้ไข: เปิด Modal แก้ไขข้อมูลตามฟิลด์ของตาราง employee -->
                                    <button type="button"
                                        onclick='openEditModal(@json($emp))'
                                        title="แก้ไขข้อมูลบุคลากร"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 transition">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                        <span>แก้ไข</span>
                                    </button>

                                    <!-- ปุ่มลบ: ย้ายข้อมูลไป emp_termination_employment พร้อมกรอกเงื่อนไข -->
                                    <button type="button"
                                        onclick="confirmTerminateEmployee({{ $emp->emp_id }}, '{{ addslashes($fullName) }}')"
                                        title="ลบ/จำหน่ายข้อมูลบุคลากร"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 transition">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        <span>ลบ</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 px-4 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <i data-lucide="inbox" class="w-8 h-8 text-slate-300"></i>
                                    <p class="text-sm font-medium text-slate-500">ไม่พบข้อมูลบุคลากรตามเงื่อนไขที่ค้นหา</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                {{ $employees->links() }}
            </div>
        @endif
    </div>
</div>

<!-- ==================== MODAL 1: แสดงข้อมูลการทำงาน ==================== -->
<div id="attendanceModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-moph-900 text-white flex items-center justify-between">
            <div>
                <h3 class="font-heading font-bold text-base">ประวัติการลงเวลาปฏิบัติงาน</h3>
                <p id="attModalSubtitle" class="text-xs text-emerald-300 mt-0.5">กำลังโหลดข้อมูล...</p>
            </div>
            <button type="button" onclick="closeModal('attendanceModal')" class="p-1.5 rounded-lg text-emerald-200 hover:bg-moph-800 hover:text-white transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Select-Filter: เดือน และ ปี -->
        <div class="px-6 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-slate-600 font-medium" id="attRangeLabel">
                ช่วงข้อมูล: ย้อนหลัง 1 เดือนล่าสุด
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" id="attCurrentEmpId">
                @php
                    $thaiMonths = [
                        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
                        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
                        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
                    ];
                    $currentYear = date('Y');
                @endphp
                <select id="attFilterMonth" onchange="fetchAttendanceByMonthYear()"
                        class="px-3 py-1.5 text-xs sm:text-sm bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-moph-600/20 focus:border-moph-600">
                    <option value="">-- เลือกเดือน (ย้อนหลัง 1 เดือน) --</option>
                    @foreach($thaiMonths as $mNum => $mName)
                        <option value="{{ $mNum }}">{{ $mName }}</option>
                    @endforeach
                </select>

                <select id="attFilterYear" onchange="fetchAttendanceByMonthYear()"
                        class="px-3 py-1.5 text-xs sm:text-sm bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-moph-600/20 focus:border-moph-600">
                    @for($y = $currentYear; $y >= $currentYear - 3; $y--)
                        <option value="{{ $y }}">พ.ศ. {{ $y + 543 }}</option>
                    @endfor
                </select>
            </div>
        </div>

        <!-- Modal Body: ตารางแสดงข้อมูลการทำงาน -->
        <div class="p-6 overflow-y-auto flex-1">
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                            <th class="py-3 px-4 text-center w-12">#</th>
                            <th class="py-3 px-4 text-left">วันที่ปฏิบัติงาน</th>
                            <th class="py-3 px-4 text-center">เวร</th>
                            <th class="py-3 px-4 text-center">เวลาเข้างาน</th>
                            <th class="py-3 px-4 text-center">สถานะเข้างาน</th>
                            <th class="py-3 px-4 text-center">เวลาออกงาน</th>
                            <th class="py-3 px-4 text-left">เครื่องสแกน</th>
                        </tr>
                    </thead>
                    <tbody id="attTableBody" class="divide-y divide-slate-100 text-slate-700">
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">กำลังโหลดข้อมูล...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
            <button type="button" onclick="closeModal('attendanceModal')"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-medium bg-slate-200 hover:bg-slate-300 text-slate-700 transition">
                ปิดหน้าต่าง
            </button>
        </div>
    </div>
</div>

<!-- ==================== MODAL 2: แก้ไขข้อมูลบุคลากร (ทุกฟิลด์ของ emp_employee) ==================== -->
<div id="editEmployeeModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-moph-900 text-white flex items-center justify-between">
            <div>
                <h3 class="font-heading font-bold text-base">แก้ไขข้อมูลบุคลากร</h3>
                <p id="editModalSubtitle" class="text-xs text-emerald-300 mt-0.5">รหัสบุคลากร #</p>
            </div>
            <button type="button" onclick="closeModal('editEmployeeModal')" class="p-1.5 rounded-lg text-emerald-200 hover:bg-moph-800 hover:text-white transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Form แก้ไข -->
        <form id="editEmployeeForm" method="POST" action="" class="flex-1 overflow-y-auto p-6 space-y-4 text-xs sm:text-sm">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">รหัสบุคลากร (emp_id)</label>
                    <input type="text" id="edit_emp_id" readonly
                           class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl text-slate-500 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">รหัสเครื่องสแกน (hik_id)</label>
                    <input type="text" name="hik_id" id="edit_hik_id"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">เลขบัตรประชาชน (cid)</label>
                    <input type="text" name="cid" id="edit_cid" maxlength="13"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">คำนำหน้า (pname)</label>
                    <input type="text" name="pname" id="edit_pname"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
                <div class="sm:col-span-3 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">ชื่อ (fname) <span class="text-rose-500">*</span></label>
                        <input type="text" name="fname" id="edit_fname" required
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">นามสกุล (lname) <span class="text-rose-500">*</span></label>
                        <input type="text" name="lname" id="edit_lname" required
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">ชื่อเดิม (fname_old)</label>
                    <input type="text" name="fname_old" id="edit_fname_old"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">นามสกุลเดิม (lname_old)</label>
                    <input type="text" name="lname_old" id="edit_lname_old"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">ตำแหน่ง (pos_id)</label>
                    <select name="pos_id" id="edit_pos_id"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                        <option value="">-- เลือกตำแหน่ง --</option>
                        @foreach($positions as $pos)
                            <option value="{{ $pos->pos_id }}">{{ $pos->pos_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">กลุ่มงาน (workgroup_id)</label>
                    <select name="workgroup_id" id="edit_workgroup_id"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                        <option value="">-- เลือกกลุ่มงาน --</option>
                        @foreach($workgroups as $wg)
                            <option value="{{ $wg->workgroup_id }}">{{ $wg->workgroup_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">งาน / แผนก (dep_id)</label>
                    <select name="dep_id" id="edit_dep_id"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                        <option value="">-- เลือกงาน --</option>
                        @foreach($allDepartments as $dep)
                            <option value="{{ $dep->dep_id }}">{{ $dep->dep_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Access Key (access_key)</label>
                <input type="text" name="access_key" id="edit_access_key"
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeModal('editEmployeeModal')"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                    ยกเลิก
                </button>
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl text-xs sm:text-sm font-medium bg-moph-600 hover:bg-moph-700 text-white shadow-sm transition">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>บันทึกการแก้ไข</span>
                </button>
            </div>
        </form>
    </div>
</div>
<!-- ==================== MODAL: เพิ่มข้อมูลบุคลากรใหม่ ==================== -->
<div id="createEmployeeModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-moph-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <i data-lucide="user-plus" class="w-5 h-5 text-emerald-300"></i>
                <div>
                    <h3 class="font-heading font-bold text-base">เพิ่มข้อมูลบุคลากรใหม่</h3>
                    <p class="text-xs text-emerald-300">หากเว้นว่าง Hik_ID ระบบจะจับคู่จากชื่อ-นามสกุลให้อัตโนมัติ</p>
                </div>
            </div>
            <button type="button" onclick="closeCreateEmployeeModal()" class="p-1.5 rounded-lg text-emerald-200 hover:bg-moph-800 hover:text-white transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Form -->
        <form method="POST" action="{{ route('admin.personnel.store') }}" class="flex-1 overflow-y-auto p-6 space-y-4 text-xs sm:text-sm">
            @csrf

            <!-- แถวที่ 1: รหัสสแกนนิ้ว & เลขบัตรประชาชน -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">รหัสเครื่องสแกน (Hik ID)</label>
                    <input type="text" name="hik_id" value="{{ old('hik_id') }}" placeholder="เว้นว่างได้ ระบบจับคู่อัตโนมัติ"
                           class="w-full px-3.5 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">เลขประจำตัวประชาชน (CID)</label>
                    <input type="text" name="cid" value="{{ old('cid') }}" maxlength="13" placeholder="เลข 13 หลัก"
                           class="w-full px-3.5 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
            </div>

            <!-- แถวที่ 2: คำนำหน้า, ชื่อ, นามสกุล -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">คำนำหน้า</label>
                    <input type="text" name="pname" value="{{ old('pname') }}" placeholder="เช่น นาย, นาง, น.ส."
                           class="w-full px-3.5 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">ชื่อ <span class="text-rose-500">*</span></label>
                    <input type="text" name="fname" value="{{ old('fname') }}" required
                           class="w-full px-3.5 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">นามสกุล <span class="text-rose-500">*</span></label>
                    <input type="text" name="lname" value="{{ old('lname') }}" required
                           class="w-full px-3.5 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
            </div>

            <!-- แถวที่ 3: ชื่อเดิม - นามสกุลเดิม -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">ชื่อเดิม (ถ้ามี)</label>
                    <input type="text" name="fname_old" value="{{ old('fname_old') }}"
                           class="w-full px-3.5 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">นามสกุลเดิม (ถ้ามี)</label>
                    <input type="text" name="lname_old" value="{{ old('lname_old') }}"
                           class="w-full px-3.5 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
            </div>

            <!-- แถวที่ 4: ตำแหน่ง, กลุ่มงาน, งาน -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">ตำแหน่ง</label>
                    <select name="pos_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                        <option value="">-- เลือกตำแหน่ง --</option>
                        @foreach($positions as $pos)
                            <option value="{{ $pos->pos_id }}">{{ $pos->pos_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">กลุ่มงาน</label>
                    <select name="workgroup_id" id="modalCreateWorkgroup" onchange="filterModalCreateDepartments()"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                        <option value="">-- เลือกกลุ่มงาน --</option>
                        @foreach($workgroups as $wg)
                            <option value="{{ $wg->workgroup_id }}">{{ $wg->workgroup_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">งาน (แผนก)</label>
                    <select name="dep_id" id="modalCreateDep"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                        <option value="">-- เลือกงาน --</option>
                        @foreach($allDepartments as $dep)
                            <option value="{{ $dep->dep_id }}" data-wg="{{ $dep->workgroup_id }}">{{ $dep->dep_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- แถวที่ 5: Access Key -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Access Key</label>
                <input type="text" name="access_key" value="{{ old('access_key') }}"
                       class="w-full px-3.5 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
            </div>

            <!-- Footer Buttons -->
            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeCreateEmployeeModal()"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                    ยกเลิก
                </button>
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl text-xs sm:text-sm font-medium bg-moph-600 hover:bg-moph-700 text-white shadow-sm transition">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>บันทึกข้อมูลบุคลากร</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openCreateEmployeeModal() {
        document.getElementById('createEmployeeModal').classList.remove('hidden');
    }

    function closeCreateEmployeeModal() {
        document.getElementById('createEmployeeModal').classList.add('hidden');
    }

    function filterModalCreateDepartments() {
        const wgId = document.getElementById('modalCreateWorkgroup').value;
        const depSelect = document.getElementById('modalCreateDep');
        const options = depSelect.querySelectorAll('option[data-wg]');

        depSelect.value = '';
        options.forEach(opt => {
            if (!wgId || opt.getAttribute('data-wg') === wgId) {
                opt.classList.remove('hidden');
            } else {
                opt.classList.add('hidden');
            }
        });
    }

    // เปิด Modal อัตโนมัติหาก Validate ไม่ผ่าน (เช่น hik_id ซ้ำ)
    @if ($errors->any())
        document.addEventListener('DOMContentLoaded', function () {
            openCreateEmployeeModal();
        });
    @endif
</script>
<script>
    // 1. ฟังก์ชันจัดการ Select-Filter กลุ่มงาน
    function handleWorkgroupChange(selectEl) {
        const form = document.getElementById('filterForm');
        const searchInput = document.getElementById('filterSearch');
        const depSelect = document.getElementById('filterDepartment');
        const statusSelect = document.getElementById('filterStatus');

        if (selectEl.value === '') {
            searchInput.value = '';
            depSelect.value = '';
            statusSelect.value = '';
            window.location.href = "{{ route('admin.personnel.index') }}";
        } else {
            depSelect.value = '';
            form.submit();
        }
    }

    // 2. ฟังก์ชันปิด Modal ทั่วไป
    function closeModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }

    // 3. ปุ่มแสดง: เปิด Modal ประวัติการทำงาน (เริ่มต้นย้อนหลัง 1 เดือน)
    function openAttendanceModal(empId) {
        document.getElementById('attCurrentEmpId').value = empId;
        document.getElementById('attFilterMonth').value = '';
        document.getElementById('attRangeLabel').textContent = 'ช่วงข้อมูล: ย้อนหลัง 1 เดือนล่าสุด';
        document.getElementById('attendanceModal').classList.remove('hidden');
        loadAttendanceData(empId, '', '');
    }

    // เมื่อ onchange เดือน หรือ ปี ใน Modal
    function fetchAttendanceByMonthYear() {
        const empId = document.getElementById('attCurrentEmpId').value;
        const monthSelect = document.getElementById('attFilterMonth');
        const yearSelect = document.getElementById('attFilterYear');

        const month = monthSelect.value;
        const year = yearSelect.value;

        if (month === '') {
            document.getElementById('attRangeLabel').textContent = 'ช่วงข้อมูล: ย้อนหลัง 1 เดือนล่าสุด';
            loadAttendanceData(empId, '', '');
        } else {
            const monthText = monthSelect.options[monthSelect.selectedIndex].text;
            const yearText = yearSelect.options[yearSelect.selectedIndex].text;
            document.getElementById('attRangeLabel').textContent = `ช่วงข้อมูล: เดือน${monthText} ${yearText}`;
            loadAttendanceData(empId, month, year);
        }
    }

    const PERSONNEL_BASE_URL = "{{ url('/admin/personnel') }}";

    function loadAttendanceData(empId, month, year) {
        const tbody = document.getElementById('attTableBody');
        tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-slate-400">กำลังดึงข้อมูลประวัติการสแกนนิ้ว...</td></tr>';

        $.get(`${PERSONNEL_BASE_URL}/${empId}/attendance`, { month: month, year: year })
            .done(function (res) {
                document.getElementById('attModalSubtitle').textContent = `${res.full_name} (Hik ID: ${res.hik_id})`;

                if (res.logs.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-slate-400">ไม่พบประวัติการลงเวลาปฏิบัติงานในช่วงเวลาที่เลือก</td></tr>';
                    return;
                }

                let rows = '';
                res.logs.forEach((log, idx) => {
                    // สี Badge สถานะเข้างาน
                    let statusBadge = '';
                    if (log.status_type === 'normal') {
                        statusBadge = `<span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">${log.status_label}</span>`;
                    } else if (log.status_type === 'late') {
                        statusBadge = `<span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">${log.status_label}</span>`;
                    } else {
                        statusBadge = `<span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200">${log.status_label}</span>`;
                    }

                    // สี Badge เวร
                    let shiftBadge = 'bg-sky-50 text-sky-700 border-sky-200';
                    if (log.shift_name === 'บ่าย') shiftBadge = 'bg-orange-50 text-orange-700 border-orange-200';
                    if (log.shift_name === 'ดึก') shiftBadge = 'bg-indigo-50 text-indigo-700 border-indigo-200';

                    const checkoutHtml = log.checkout_time !== '-'
                        ? `<span class="font-mono text-slate-700 font-semibold">${log.checkout_time}</span>`
                        : `<span class="text-xs text-slate-400 italic">ไม่พบสแกนออก</span>`;

                    rows += `
                        <tr class="hover:bg-slate-50 border-b border-slate-100">
                            <td class="py-2.5 px-4 text-center text-slate-500">${idx + 1}</td>
                            <td class="py-2.5 px-4 font-medium text-slate-800">${log.access_date_thai}</td>
                            <td class="py-2.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-md text-xs font-medium border ${shiftBadge}">${log.shift_name}</span>
                            </td>
                            <td class="py-2.5 px-4 text-center font-mono text-moph-700 font-semibold">${log.checkin_time}</td>
                            <td class="py-2.5 px-4 text-center">${statusBadge}</td>
                            <td class="py-2.5 px-4 text-center">${checkoutHtml}</td>
                            <td class="py-2.5 px-4 text-slate-600 text-xs">${log.device_name}</td>
                        </tr>
                    `;
                });
                tbody.innerHTML = rows;
            })
            .fail(function (xhr) {
                const msg = xhr.responseJSON?.message || 'เกิดข้อผิดพลาดในการโหลดข้อมูล';
                tbody.innerHTML = `<tr><td colspan="7" class="py-8 text-center text-rose-500">${msg}</td></tr>`;
            });
    }

    // 4. ปุ่มแก้ไข: เปิด Modal พร้อมใส่ค่าทุกฟิลด์ของตาราง emp_employee
    function openEditModal(emp) {
        document.getElementById('editEmployeeForm').action = `/admin/personnel/${emp.emp_id}`;
        document.getElementById('editModalSubtitle').textContent = `รหัสบุคลากร #${emp.emp_id} : ${(emp.pname || '')}${emp.fname} ${emp.lname}`;

        document.getElementById('edit_emp_id').value = emp.emp_id || '';
        document.getElementById('edit_hik_id').value = emp.hik_id || '';
        document.getElementById('edit_cid').value = emp.cid || '';
        document.getElementById('edit_pname').value = emp.pname || '';
        document.getElementById('edit_fname').value = emp.fname || '';
        document.getElementById('edit_fname_old').value = emp.fname_old || '';
        document.getElementById('edit_lname').value = emp.lname || '';
        document.getElementById('edit_lname_old').value = emp.lname_old || '';
        document.getElementById('edit_pos_id').value = emp.pos_id || '';
        document.getElementById('edit_workgroup_id').value = emp.workgroup_id || '';
        document.getElementById('edit_dep_id').value = emp.dep_id || '';
        document.getElementById('edit_access_key').value = emp.access_key || '';

        document.getElementById('editEmployeeModal').classList.remove('hidden');
    }

    // 5. ปุ่มลบ: ถามยืนยัน 1 ครั้งพร้อม Input ระบุเงื่อนไข และย้ายไป emp_termination_employment
    function confirmTerminateEmployee(empId, fullName) {
        Swal.fire({
            title: 'ยืนยันการย้าย/จำหน่ายบุคลากร?',
            html: `<p class="text-sm text-slate-600 mb-3">คุณต้องการย้ายข้อมูลของ <b>${fullName}</b> ไปยังทะเบียนพ้นสภาพ (<code>emp_termination_employment</code>) ใช่หรือไม่?</p>`,
            input: 'text',
            inputLabel: 'ระบุเงื่อนไข / สาเหตุการพ้นสภาพ (จำเป็น)',
            inputPlaceholder: 'เช่น ลาออก, ย้ายหน่วยงาน, เกษียณอายุราชการ...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'ยืนยันการย้ายข้อมูล',
            cancelButtonText: 'ยกเลิก',
            inputValidator: (value) => {
                if (!value || value.trim() === '') {
                    return 'กรุณาระบุเงื่อนไขหรือสาเหตุก่อนกดยืนยัน!';
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/admin/personnel/${empId}/terminate`,
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        reason: result.value.trim()
                    },
                    success: function (res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'ดำเนินการสำเร็จ',
                            text: res.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            window.location.reload();
                        });
                    },
                    error: function (xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'เกิดข้อผิดพลาด',
                            text: xhr.responseJSON?.message || 'ไม่สามารถย้ายข้อมูลได้'
                        });
                    }
                });
            }
        });
    }
</script>
@endpush
