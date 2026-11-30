@extends('layouts.app')

@section('title', 'ฐานข้อมูลบุคลากร - ระบบลงเวลาปฏิบัติงาน รพ.พิบูลมังสาหาร')

@push('styles')
    <!-- DataTables CSS (ปรับแต่งให้เข้ากับ TailwindCSS) -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <style>
        .dataTables_wrapper .dataTables_length select {
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            padding: 0.25rem 1.75rem 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            padding: 0.35rem 0.75rem;
            font-size: 0.875rem;
            margin-left: 0.5rem;
        }
        .dataTables_wrapper .dataTables_filter input:focus {
            outline: none;
            border-color: #059669;
            box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.2);
        }
        table.dataTable thead th {
            border-bottom: 1px solid #e2e8f0 !important;
        }
        table.dataTable.no-footer {
            border-bottom: 1px solid #e2e8f0 !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #059669 !important;
            color: white !important;
            border: 1px solid #059669 !important;
            border-radius: 0.375rem;
        }
    </style>
@endpush

@section('content')

    <!-- ==================== ROW 1: 4 BOXES สรุปข้อมูลตามเงื่อนไขที่เลือก ==================== -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <!-- Box 1: กลุ่มงาน -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 border-l-4 border-l-teal-600 flex items-center justify-between">
            <div class="min-w-0 pr-2">
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">กลุ่มงาน</p>
                <h2 class="text-base sm:text-lg font-bold text-slate-800 mt-1 truncate" title="{{ $selectedWorkgroupName }}">
                    {{ $selectedWorkgroupName }}
                </h2>
            </div>
            <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                <i data-lucide="building-2" class="w-5 h-5"></i>
            </div>
        </div>

        <!-- Box 2: งาน -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 border-l-4 border-l-cyan-600 flex items-center justify-between">
            <div class="min-w-0 pr-2">
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">งาน / แผนก</p>
                <h2 class="text-base sm:text-lg font-bold text-slate-800 mt-1 truncate" title="{{ $selectedDepName }}">
                    {{ $selectedDepName }}
                </h2>
            </div>
            <div class="w-11 h-11 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center shrink-0">
                <i data-lucide="briefcase" class="w-5 h-5"></i>
            </div>
        </div>

        <!-- Box 3: จำนวนบุคลากร (คน) -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 border-l-4 border-l-blue-600 flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">จำนวนบุคลากร</p>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-800">{{ number_format($totalCount) }}</h2>
                    <span class="text-sm text-slate-500">คน</span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <i data-lucide="users" class="w-5 h-5"></i>
            </div>
        </div>

        <!-- Box 4: จำนวนบุคลากรลงทะเบียน (คน) -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 border-l-4 border-l-emerald-600 flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">จำนวนบุคลากรลงทะเบียน</p>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <h2 class="text-2xl sm:text-3xl font-bold text-emerald-700">{{ number_format($registeredCount) }}</h2>
                    <span class="text-sm text-slate-500">คน</span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i data-lucide="fingerprint" class="w-5 h-5"></i>
            </div>
        </div>
    </div>

    <!-- ==================== ROW 2: FILTER SELECT (เลือกแล้วแสดงข้อมูลทันที) ==================== -->
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 mb-6">
        <form id="filterForm" method="GET" action="{{ route('employees.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <!-- Select 1: กลุ่มงาน -->
            <div class="md:col-span-5">
                <label for="workgroup_id" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    <span class="flex items-center gap-1.5"><i data-lucide="layers" class="w-4 h-4 text-moph-600"></i> เลือกกลุ่มงาน</span>
                </label>
                <select name="workgroup_id" id="workgroup_id"
                        class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-moph-600 focus:border-moph-600 focus:outline-none transition">
                    <option value="">-- ทั้งหมด (ทุกกลุ่มงาน) --</option>
                    @foreach($workgroups as $wg)
                        <option value="{{ $wg->workgroup_id }}" {{ (string)$workgroupId === (string)$wg->workgroup_id ? 'selected' : '' }}>
                            {{ $wg->workgroup_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Select 2: งาน -->
            <div class="md:col-span-5">
                <label for="dep_id" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    <span class="flex items-center gap-1.5"><i data-lucide="folder-tree" class="w-4 h-4 text-moph-600"></i> เลือกงาน / แผนก</span>
                </label>
                <select name="dep_id" id="dep_id"
                        class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-moph-600 focus:border-moph-600 focus:outline-none transition">
                    <option value="">-- ทั้งหมด (ทุกงาน) --</option>
                    @foreach($departments as $dep)
                        <option value="{{ $dep->dep_id }}" {{ (string)$depId === (string)$dep->dep_id ? 'selected' : '' }}>
                            {{ $dep->dep_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- ปุ่มล้างตัวกรอง -->
            <div class="md:col-span-2 flex justify-end">
                <a href="{{ route('employees.index') }}"
                   class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-sm font-medium transition">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i> ล้างตัวกรอง
                </a>
            </div>
        </form>
    </div>

    <!-- ==================== ROW 3: DATA-TABLE รายชื่อบุคลากร ==================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-4 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-lg font-bold text-slate-800">รายชื่อบุคลากรและสถานะการลงทะเบียนเครื่องสแกน</h3>
                <p class="text-xs text-slate-500">ตรวจสอบรหัสพนักงาน (hik_id) สถานะในฐานข้อมูล HikCentral และเวลาสแกนล่าสุด</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table id="employeeDataTable" class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 text-slate-700 text-xs uppercase tracking-wider">
                        <th class="py-3 px-3 text-center w-14">ลำดับ</th>
                        <th class="py-3 px-3 text-center w-24">ID</th>
                        <th class="py-3 px-3">คำนำหน้า-ชื่อ-นามสกุล</th>
                        <th class="py-3 px-3">ตำแหน่ง</th>
                        <th class="py-3 px-3">กลุ่มงาน</th>
                        <th class="py-3 px-3">งาน</th>
                        <th class="py-3 px-3 text-center">เครื่องสแกนลายนิ้วมือ</th>
                        <th class="py-3 px-3 text-center">อัพเดทล่าสุด</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($employees as $index => $emp)
                        <tr class="hover:bg-emerald-50/40 transition">
                            <!-- 1. ลำดับ -->
                            <td class="py-3 px-3 text-center font-medium text-slate-500">{{ $index + 1 }}</td>

                            <!-- 2. ID (hik_id) -->
                            <td class="py-3 px-3 text-center font-mono font-semibold text-slate-700">
                                {{ $emp->display_hik_id ?: '-' }}
                            </td>

                            <!-- 3. คำนำหน้า+ชื่อ+นามสกุล -->
                            <td class="py-3 px-3 font-medium text-slate-800 whitespace-nowrap">
                                {{ ($emp->pname ?? '') . ($emp->fname ?? '') . ' ' . ($emp->lname ?? '') }}
                            </td>

                            <!-- 4. ตำแหน่ง -->
                            <td class="py-3 px-3 text-slate-600">{{ $emp->position_name ?: '-' }}</td>

                            <!-- 5. กลุ่มงาน -->
                            <td class="py-3 px-3 text-slate-600">{{ $emp->workgroup_name ?: '-' }}</td>

                            <!-- 6. งาน -->
                            <td class="py-3 px-3 text-slate-700">{{ $emp->dep_name ?: '-' }}</td>

                            <!-- 7. เครื่องสแกนลายนิ้วมือ (เช็กจาก emp_hikusers ด้วยชื่อ+นามสกุล) -->
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                @if($emp->is_registered)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600"></i> ลงทะเบียนแล้ว
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800 border border-rose-200">
                                        <i data-lucide="x-circle" class="w-3.5 h-3.5 text-rose-600"></i> ไม่พบข้อมูล
                                    </span>
                                @endif
                            </td>

                            <!-- 8. อัพเดทล่าสุด (ดึงจาก emp_log_access วัน/เวลาล่าสุด) -->
                            <td class="py-3 px-3 text-center text-xs text-slate-600 whitespace-nowrap font-mono">
                                @if($emp->last_scan)
                                    {{ \Carbon\Carbon::parse($emp->last_scan)->format('d/m/Y H:i:s') }}
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

@endsection

@push('scripts')
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function () {
            // 1. ตั้งค่า DataTable ภาษาไทย
            $('#employeeDataTable').DataTable({
                pageLength: 25,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "ทั้งหมด"]],
                language: {
                    search: "ค้นหาในตาราง:",
                    lengthMenu: "แสดง _MENU_ รายการ",
                    info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                    infoEmpty: "ไม่พบข้อมูล",
                    infoFiltered: "(กรองจากทั้งหมด _MAX_ รายการ)",
                    zeroRecords: "ไม่พบข้อมูลบุคลากรที่ตรงกับการค้นหา",
                    paginate: {
                        first: "หน้าแรก",
                        last: "หน้าสุดท้าย",
                        next: "ถัดไป",
                        previous: "ก่อนหน้า"
                    }
                },
                drawCallback: function () {
                    // วาดไอคอน Lucide ใหม่ทุกครั้งที่มีการเปลี่ยนหน้าใน DataTable
                    lucide.createIcons();
                }
            });

            // 2. Trigger เมื่อเลือก "กลุ่มงาน" -> โหลดรายชื่อ "งาน" ใหม่และส่งฟอร์มแสดงข้อมูลทันที
            $('#workgroup_id').on('change', function () {
                // รีเซ็ตค่า dep_id เมื่อเปลี่ยนกลุ่มงานใหม่
                $('#dep_id').val('');
                $('#filterForm').submit();
            });

            // 3. Trigger เมื่อเลือก "งาน" -> ส่งฟอร์มแสดงข้อมูลทันที
            $('#dep_id').on('change', function () {
                $('#filterForm').submit();
            });
        });
    </script>
@endpush
