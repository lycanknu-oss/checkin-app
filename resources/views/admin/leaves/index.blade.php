@extends('admin.layouts.app')

@section('title', 'บันทึกวันลา/ไปราชการ - ระบบจัดการสำหรับเจ้าหน้าที่')
@section('page_title', 'ข้อมูลวันหยุด / ไปราชการ')

@section('content')
<div class="space-y-6">

    <!-- ==================== 1. HEADER & ACTION BAR ==================== -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">

        <!-- แถวบน: หัวข้อแสดงเดือน + Filter เลือกเดือน/ปี + ปุ่ม Action -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
            <div class="flex flex-wrap items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-moph-700 flex items-center justify-center">
                    <i data-lucide="calendar-days" class="w-6 h-6"></i>
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-slate-800">
                        แสดงข้อมูลวันหยุดของเดือน <span class="text-moph-700">{{ $headerMonthTitle }}</span>
                    </h2>
                    <p class="text-xs text-slate-500">แสดงรายการที่มีวันที่สิ้นสุด (end_date) ภายในเดือนและปีที่เลือก</p>
                </div>
            </div>

            <!-- Filter เลือกเดือน/ปี และปุ่ม Action -->
            <div class="flex flex-wrap items-center gap-2">
                <!-- Form เลือกเดือน/ปี -->
                <form method="GET" action="{{ route('admin.leaves.index') }}" id="monthYearForm" class="flex items-center gap-2">
                    <input type="hidden" name="search" value="{{ request('search') }}">
                    <input type="hidden" name="leave_type" value="{{ request('leave_type') }}">
                    <input type="hidden" name="leave_group" value="{{ request('leave_group') }}">

                    <select name="month" onchange="this.form.submit()"
                            class="px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl font-medium text-slate-700 focus:bg-white focus:outline-none focus:border-moph-600">
                        @foreach($thaiMonths as $mNum => $mName)
                            <option value="{{ $mNum }}" {{ $selectedMonth === $mNum ? 'selected' : '' }}>
                                เดือน{{ $mName }}
                            </option>
                        @endforeach
                    </select>

                    <select name="year" onchange="this.form.submit()"
                            class="px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl font-medium text-slate-700 focus:bg-white focus:outline-none focus:border-moph-600">
                        @for($y = date('Y') + 1; $y >= date('Y') - 4; $y--)
                            <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>
                                พ.ศ. {{ $y + 543 }}
                            </option>
                        @endfor
                    </select>
                </form>

                <!-- ปุ่มบันทึกวันหยุด/ไปราชการ -->
                <button type="button" onclick="openCreateLeaveModal()"
                        class="inline-flex items-center gap-1.5 bg-moph-600 hover:bg-moph-700 text-white text-xs sm:text-sm font-medium px-3.5 py-2 rounded-xl shadow-sm transition">
                    <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                    <span>บันทึกวันหยุด/ไปราชการ</span>
                </button>

                <!-- ปุ่มแสดงรายงาน -->
                <a href="{{ route('admin.leaves.report', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 bg-sky-600 hover:bg-sky-700 text-white text-xs sm:text-sm font-medium px-3.5 py-2 rounded-xl shadow-sm transition">
                    <i data-lucide="file-bar-chart-2" class="w-4 h-4"></i>
                    <span>แสดงรายงาน</span>
                </a>
            </div>
        </div>

        <!-- ==================== 2. SELECT-FILTER BAR ==================== -->
        <form method="GET" action="{{ route('admin.leaves.index') }}" id="leaveFilterForm" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <input type="hidden" name="month" value="{{ $selectedMonth }}">
            <input type="hidden" name="year" value="{{ $selectedYear }}">

            <!-- 1. ค้นหาชื่อ-นามสกุล -->
            <div class="lg:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">ค้นหาชื่อ-นามสกุล</label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="พิมพ์ชื่อ หรือ นามสกุลบุคลากร แล้วกด Enter..."
                           class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-moph-600/20 focus:border-moph-600 transition">
                </div>
            </div>

            <!-- 2. ประเภทวันหยุด (leave_type: 1 = ลาหยุด, 2 = ไปราชการ) -->
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">ประเภทวันหยุด</label>
                <select name="leave_type" id="filterLeaveType" onchange="handleLeaveTypeChange(this)"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-moph-600/20 focus:border-moph-600 transition">
                    <option value="">-- ทั้งหมด --</option>
                    <option value="1" {{ request('leave_type') == '1' ? 'selected' : '' }}>ลาหยุด</option>
                    <option value="2" {{ request('leave_type') == '2' ? 'selected' : '' }}>ไปราชการ</option>
                </select>
            </div>

            <!-- 3. กลุ่มวันหยุด (Dynamic ตาม leave_type: 1,2 หรือ 3) -->
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">กลุ่มรายการ</label>
                <select name="leave_group" id="filterLeaveGroup" onchange="this.form.submit()"
                        {{ !request()->filled('leave_type') ? 'disabled' : '' }}
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-moph-600/20 focus:border-moph-600 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    @if(request('leave_type') == '1')
                        <option value="">-- ทั้งหมด (กลุ่ม 1 และ 2) --</option>
                        <option value="1" {{ request('leave_group') == '1' ? 'selected' : '' }}>กลุ่ม 1 : การลา (ป่วย/กิจ/พักผ่อน ฯลฯ)</option>
                        <option value="2" {{ request('leave_group') == '2' ? 'selected' : '' }}>กลุ่ม 2 : Day off / On call / วันหยุดราชการ</option>
                    @elseif(request('leave_type') == '2')
                        <option value="3" selected>กลุ่ม 3 : ไปราชการ / ประชุม / อบรม</option>
                    @else
                        <option value="">-- เลือกประเภทวันหยุดก่อน --</option>
                    @endif
                </select>
            </div>
        </form>
    </div>

    <!-- ==================== 3. DATA TABLE ==================== -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-heading text-xs font-semibold">
                        <th class="py-3.5 px-4 text-center w-14">#</th>
                        <th class="py-3.5 px-4">ชื่อ-นามสกุล</th>
                        <th class="py-3.5 px-4">ตำแหน่ง</th>
                        <th class="py-3.5 px-4">กลุ่มงาน</th>
                        <th class="py-3.5 px-4">งาน</th>
                        <th class="py-3.5 px-4">ประเภท / รายการ</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">ลาหยุดวันที่</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">ลาหยุดถึงวันที่</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">รวม (วัน)</th>
                        <th class="py-3.5 px-4 text-center w-36">ตัวเลือก</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
                    @forelse($records as $index => $row)
                        @php
                            $fullName = ($row->pname ?? '') . $row->fname . ' ' . $row->lname;
                            $startThai = \Carbon\Carbon::parse($row->start_date)->addYears(543)->format('d/m/Y');
                            $endThai   = \Carbon\Carbon::parse($row->end_date)->addYears(543)->format('d/m/Y');
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 text-center text-slate-500">
                                {{ $records->firstItem() + $index }}
                            </td>

                            <td class="py-3.5 px-4 font-medium text-slate-900 whitespace-nowrap">
                                {{ $fullName }}
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $row->position_name }}
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $row->workgroup_name }}
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $row->department_name }}
                            </td>

                            <!-- แสดง Badge ประเภทและชื่อรายการ -->
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium
                                    {{ $row->leave_type == 1 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-sky-50 text-sky-700 border border-sky-200' }}">
                                    {{ $row->leave_name }}
                                </span>
                                @if($row->attachment)
                                    <a href="{{ asset('storage/' . $row->attachment) }}" target="_blank" title="ดูไฟล์แนบ"
                                       class="inline-flex items-center text-slate-400 hover:text-moph-600 ml-1">
                                        <i data-lucide="paperclip" class="w-3.5 h-3.5"></i>
                                    </a>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap text-slate-700">
                                {{ $startThai }}
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap text-slate-700">
                                {{ $endThai }}
                            </td>

                            <td class="py-3.5 px-4 text-center font-semibold text-moph-700">
                                {{ rtrim(rtrim(number_format($row->total_days, 2), '0'), '.') }}
                            </td>

                            <!-- ตัวเลือก: แก้ไข, ลบ -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        onclick='openEditLeaveModal(@json($row))'
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 transition">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                        <span>แก้ไข</span>
                                    </button>

                                    <button type="button"
                                        onclick="confirmDeleteLeave({{ $row->id }}, '{{ addslashes($fullName) }}', '{{ addslashes($row->leave_name) }}')"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 transition">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        <span>ลบ</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-10 px-4 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <i data-lucide="calendar-x" class="w-8 h-8 text-slate-300"></i>
                                    <p class="text-sm font-medium text-slate-500">ไม่พบข้อมูลวันหยุด / ไปราชการ ในเดือน {{ $headerMonthTitle }}</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($records->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                {{ $records->links() }}
            </div>
        @endif
    </div>
</div>

<!-- ==================== MODAL: บันทึก & แก้ไขวันหยุด/ไปราชการ ==================== -->
<div id="leaveFormModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-moph-900 text-white flex items-center justify-between">
            <div>
                <h3 id="leaveModalTitle" class="font-heading font-bold text-base">บันทึกวันหยุด / ไปราชการ</h3>
                <p class="text-xs text-emerald-300 mt-0.5">กรอกรายละเอียดการลา วันหยุด หรือการไปราชการของบุคลากร</p>
            </div>
            <button type="button" onclick="closeLeaveModal()" class="p-1.5 rounded-lg text-emerald-200 hover:bg-moph-800 hover:text-white transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Form -->
        <form id="leaveModalForm" method="POST" action="{{ route('admin.leaves.store') }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-6 space-y-4 text-xs sm:text-sm">
            @csrf
            <input type="hidden" name="_method" id="leaveFormMethod" value="POST">

            <!-- 1. ค้นหาและเลือกชื่อ-นามสกุลบุคลากร (Custom Searchable Dropdown) -->
            <div class="relative" id="empComboboxWrapper">
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    เลือกบุคลากร <span class="text-rose-500">*</span>
                </label>

                <!-- Hidden Input สำหรับส่งค่า emp_id จริงเข้า Form (รองรับ HTML5 required validation) -->
                <input type="text" name="emp_id" id="modalEmpId" required class="sr-only" tabindex="-1">

                <!-- กล่องแสดงชื่อที่เลือก / ปุ่มเปิด Dropdown -->
                <div id="empComboboxTrigger" onclick="toggleEmpDropdown()"
                    class="w-full px-3.5 py-2.5 bg-slate-50 hover:bg-white border border-slate-300 rounded-xl flex items-center justify-between cursor-pointer transition focus-within:ring-2 focus-within:ring-moph-600/20 focus-within:border-moph-600">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-7 h-7 rounded-lg bg-emerald-100 text-moph-700 flex items-center justify-center flex-shrink-0">
                            <i data-lucide="user" class="w-4 h-4"></i>
                        </div>
                        <div class="truncate">
                            <span id="empSelectedText" class="text-slate-400 text-xs sm:text-sm">-- คลิกเพื่อค้นหาและเลือกบุคลากร --</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 flex-shrink-0">
                        <button type="button" id="empClearBtn" onclick="clearSelectedEmployee(event)" title="ล้างการเลือก"
                                class="hidden p-1 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                        <i data-lucide="chevrons-up-down" class="w-4 h-4 text-slate-400"></i>
                    </div>
                </div>

                <!-- เมนู Dropdown รายชื่อบุคลากร -->
                <div id="empDropdownMenu"
                    class="hidden absolute left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-2xl shadow-xl z-50 overflow-hidden">

                    <!-- ช่องพิมพ์ค้นหาภายใน Dropdown -->
                    <div class="p-2.5 bg-slate-50 border-b border-slate-100">
                        <div class="relative">
                            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                            <input type="text" id="modalEmpSearch" onkeyup="filterEmployeeList()"
                                placeholder="พิมพ์ชื่อ, นามสกุล หรือแผนก..."
                                autocomplete="off"
                                class="w-full pl-9 pr-3 py-1.5 text-xs sm:text-sm bg-white border border-slate-200 rounded-xl focus:border-moph-600 focus:outline-none">
                        </div>
                    </div>

                    <!-- รายการบุคลากร (Scrollable) -->
                    <ul id="empOptionList" class="max-h-56 overflow-y-auto divide-y divide-slate-50 p-1.5 space-y-0.5">
                        @foreach($employees as $emp)
                            @php
                                $fullName = ($emp->pname ?? '') . $emp->fname . ' ' . $emp->lname;
                                $subInfo  = ($emp->pos_name ?? '-') . ' • ' . ($emp->dep_name ?? '-');
                                $searchKey = mb_strtolower($fullName . ' ' . ($emp->dep_name ?? '') . ' ' . ($emp->workgroup_name ?? ''));
                            @endphp
                            <li class="emp-option-item px-3 py-2 rounded-xl cursor-pointer hover:bg-emerald-50/80 transition flex items-center justify-between gap-2 group"
                                data-id="{{ $emp->emp_id }}"
                                data-name="{{ $fullName }}"
                                data-sub="{{ $emp->dep_name ?? '-' }}"
                                data-search="{{ $searchKey }}"
                                onclick="selectEmployeeItem(this)">
                                <div class="min-w-0">
                                    <div class="font-medium text-xs sm:text-sm text-slate-800 group-hover:text-moph-700 truncate">
                                        {{ $fullName }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 truncate">
                                        {{ $subInfo }}
                                    </div>
                                </div>
                                <i data-lucide="check" class="emp-check-icon w-4 h-4 text-moph-600 hidden flex-shrink-0"></i>
                            </li>
                        @endforeach
                    </ul>

                    <!-- กรณีค้นหาไม่พบ -->
                    <div id="empNoResult" class="hidden py-6 px-4 text-center text-xs text-slate-400">
                        ไม่พบรายชื่อบุคลากรที่ตรงกับคำค้นหา
                    </div>
                </div>
            </div>

            <!-- 2. เลือกประเภทการลา -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">เลือกประเภทการลา / วันหยุด / ไปราชการ <span class="text-rose-500">*</span></label>
                <select name="leave_id" id="modalLeaveId" required
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                    <option value="">-- กรุณาเลือกประเภท --</option>
                    <optgroup label="กลุ่มที่ 1 : ประเภทการลา (ลาหยุด)">
                        @foreach($offdays->where('leave_group', 1) as $od)
                            <option value="{{ $od->leave_id }}">{{ $od->leave_name }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="กลุ่มที่ 2 : วันหยุด / เวร (ลาหยุด)">
                        @foreach($offdays->where('leave_group', 2) as $od)
                            <option value="{{ $od->leave_id }}">{{ $od->leave_name }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="กลุ่มที่ 3 : ไปราชการ / ประชุม / อบรม">
                        @foreach($offdays->where('leave_group', 3) as $od)
                            <option value="{{ $od->leave_id }}">{{ $od->leave_name }}</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>

            <!-- 3. เลือกวันที่ลา, วันที่สิ้นสุด, จำนวนวันรวม -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">วันที่ลา / เริ่มต้น <span class="text-rose-500">*</span></label>
                    <input type="date" name="start_date" id="modalStartDate" required onchange="calculateTotalDays()"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">วันที่สิ้นสุด <span class="text-rose-500">*</span></label>
                    <input type="date" name="end_date" id="modalEndDate" required onchange="calculateTotalDays()"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">จำนวนวันรวม <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.5" min="0.5" name="total_days" id="modalTotalDays" required value="1"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl font-semibold text-moph-700 focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
            </div>

            <!-- 4. สาเหตุการลา / รายละเอียด -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">สาเหตุการลา / รายละเอียดการไปราชการ</label>
                <textarea name="reason" id="modalReason" rows="2" placeholder="ระบุรายละเอียดเพิ่มเติม (ถ้ามี)..."
                          class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none"></textarea>
            </div>

            <!-- 5. ไฟล์แนบ -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">ไฟล์แนบ (PDF, JPG, PNG ไม่เกิน 5MB)</label>
                <input type="file" name="attachment" id="modalAttachment" accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full px-3 py-1.5 bg-slate-50 border border-slate-300 rounded-xl text-xs file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-moph-600 file:text-white hover:file:bg-moph-700">
                <p id="currentAttachmentInfo" class="text-[11px] text-sky-600 mt-1 hidden"></p>
            </div>

            <!-- Footer Buttons -->
            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeLeaveModal()"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                    ยกเลิก
                </button>
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl text-xs sm:text-sm font-medium bg-moph-600 hover:bg-moph-700 text-white shadow-sm transition">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span id="leaveModalSubmitText">บันทึกข้อมูล</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // 1. จัดการ Select-Filter ประเภทวันหยุด (1 = ลาหยุด -> group 1,2 | 2 = ไปราชการ -> group 3)
    function handleLeaveTypeChange(selectEl) {
        const groupSelect = document.getElementById('filterLeaveGroup');
        if (selectEl.value === '2') {
            // ไปราชการ -> กำหนด group = 3 อัตโนมัติแล้ว Submit
            groupSelect.disabled = false;
            groupSelect.innerHTML = '<option value="3" selected>กลุ่ม 3</option>';
        } else if (selectEl.value === '1') {
            // ลาหยุด -> รีเซ็ต group ให้แสดงทั้งหมดในกลุ่ม 1, 2 ก่อน
            groupSelect.disabled = false;
            groupSelect.innerHTML = '<option value="" selected>ทั้งหมด</option>';
        } else {
            groupSelect.value = '';
            groupSelect.disabled = true;
        }
        document.getElementById('leaveFilterForm').submit();
    }

    // เปิด/ปิด Dropdown รายชื่อบุคลากร
    function toggleEmpDropdown() {
        const menu = document.getElementById('empDropdownMenu');
        const isHidden = menu.classList.contains('hidden');
        if (isHidden) {
            menu.classList.remove('hidden');
            const searchInput = document.getElementById('modalEmpSearch');
            searchInput.focus();
        } else {
            menu.classList.add('hidden');
        }
    }

    // ปิด Dropdown เมื่อคลิกพื้นที่ด้านนอก
    document.addEventListener('click', function (e) {
        const wrapper = document.getElementById('empComboboxWrapper');
        const menu = document.getElementById('empDropdownMenu');
        if (wrapper && menu && !wrapper.contains(e.target)) {
            menu.classList.add('hidden');
        }
    });

    // กรองรายชื่อบุคลากรตามคำค้นหา
    function filterEmployeeList() {
        const keyword = document.getElementById('modalEmpSearch').value.toLowerCase().trim();
        const items = document.querySelectorAll('.emp-option-item');
        let visibleCount = 0;

        items.forEach(item => {
            const text = item.getAttribute('data-search') || '';
            if (text.includes(keyword)) {
                item.classList.remove('hidden');
                visibleCount++;
            } else {
                item.classList.add('hidden');
            }
        });

        document.getElementById('empNoResult').classList.toggle('hidden', visibleCount > 0);
    }

    // เลือกรายชื่อบุคลากรจากรายการ
    function selectEmployeeItem(el) {
        const empId = el.getAttribute('data-id');
        const empName = el.getAttribute('data-name');
        const empSub = el.getAttribute('data-sub');

        setSelectedEmployee(empId, empName, empSub);
        document.getElementById('empDropdownMenu').classList.add('hidden');
    }

    // กำหนดค่าบุคลากรที่เลือกให้แสดงบน UI และไฮไลต์รายการ
    function setSelectedEmployee(empId, empName, empSub) {
        document.getElementById('modalEmpId').value = empId;

        const textEl = document.getElementById('empSelectedText');
        textEl.innerHTML = `<span class="font-semibold text-slate-800">${empName}</span> <span class="text-xs text-slate-500">(${empSub})</span>`;
        textEl.classList.remove('text-slate-400');

        document.getElementById('empClearBtn').classList.remove('hidden');

        // ไฮไลต์รายการที่ถูกเลือกใน Dropdown
        document.querySelectorAll('.emp-option-item').forEach(item => {
            const isMatch = item.getAttribute('data-id') == empId;
            item.classList.toggle('bg-emerald-50', isMatch);
            item.querySelector('.emp-check-icon').classList.toggle('hidden', !isMatch);
        });
    }

    // ล้างค่าการเลือกบุคลากร
    function clearSelectedEmployee(event) {
        if (event) event.stopPropagation();
        document.getElementById('modalEmpId').value = '';

        const textEl = document.getElementById('empSelectedText');
        textEl.textContent = '-- คลิกเพื่อค้นหาและเลือกบุคลากร --';
        textEl.classList.add('text-slate-400');

        document.getElementById('empClearBtn').classList.add('hidden');
        document.getElementById('modalEmpSearch').value = '';
        filterEmployeeList();

        document.querySelectorAll('.emp-option-item').forEach(item => {
            item.classList.remove('bg-emerald-50');
            item.querySelector('.emp-check-icon').classList.add('hidden');
        });
    }

    // เปิด Modal สำหรับ "บันทึกใหม่"
    function openCreateLeaveModal() {
        document.getElementById('leaveModalTitle').textContent = 'บันทึกวันหยุด / ไปราชการ';
        document.getElementById('leaveModalSubmitText').textContent = 'บันทึกข้อมูล';
        document.getElementById('leaveModalForm').action = "{{ route('admin.leaves.store') }}";
        document.getElementById('leaveFormMethod').value = 'POST';

        clearSelectedEmployee();
        document.getElementById('empDropdownMenu').classList.add('hidden');
        document.getElementById('modalLeaveId').value = '';
        document.getElementById('modalStartDate').value = '';
        document.getElementById('modalEndDate').value = '';
        document.getElementById('modalTotalDays').value = '1';
        document.getElementById('modalReason').value = '';
        document.getElementById('modalAttachment').value = '';
        document.getElementById('currentAttachmentInfo').classList.add('hidden');

        document.getElementById('leaveFormModal').classList.remove('hidden');
    }

    // เปิด Modal สำหรับ "แก้ไข"
    function openEditLeaveModal(row) {
        document.getElementById('leaveModalTitle').textContent = 'แก้ไขข้อมูลวันหยุด / ไปราชการ';
        document.getElementById('leaveModalSubmitText').textContent = 'บันทึกการแก้ไข';
        document.getElementById('leaveModalForm').action = `/admin/leaves/${row.id}`;
        document.getElementById('leaveFormMethod').value = 'PUT';

        document.getElementById('modalEmpSearch').value = '';
        filterEmployeeList();
        document.getElementById('empDropdownMenu').classList.add('hidden');

        const fullName = `${row.pname || ''}${row.fname} ${row.lname}`;
        setSelectedEmployee(row.emp_id, fullName, row.department_name || '-');

        document.getElementById('modalLeaveId').value = row.leave_id;
        document.getElementById('modalStartDate').value = row.start_date;
        document.getElementById('modalEndDate').value = row.end_date;
        document.getElementById('modalTotalDays').value = parseFloat(row.total_days);
        document.getElementById('modalReason').value = row.reason || '';
        document.getElementById('modalAttachment').value = '';

        const attInfo = document.getElementById('currentAttachmentInfo');
        if (row.attachment) {
            attInfo.textContent = `* มีไฟล์แนบเดิมอยู่แล้ว (หากอัปโหลดใหม่จะทับไฟล์เดิม)`;
            attInfo.classList.remove('hidden');
        } else {
            attInfo.classList.add('hidden');
        }

        document.getElementById('leaveFormModal').classList.remove('hidden');
    }

    function closeLeaveModal() {
        document.getElementById('leaveFormModal').classList.add('hidden');
    }

    // 6. ลบรายการ: ถามยืนยัน 1 ครั้ง -> ลบทันที + บันทึก emp_acctivity_logs + แจ้งเตือน SweetAlert
    function confirmDeleteLeave(id, fullName, leaveName) {
        Swal.fire({
            title: 'ยืนยันการลบข้อมูล?',
            html: `ต้องการลบรายการ <b>${leaveName}</b> ของ <b>${fullName}</b> ใช่หรือไม่?<br><span class="text-xs text-slate-500">ระบบจะบันทึกประวัติการลบลงใน Activity Logs</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'ยืนยันการลบ',
            cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/admin/leaves/${id}`,
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        _method: 'DELETE'
                    },
                    success: function (res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'ลบข้อมูลสำเร็จ',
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
                            text: xhr.responseJSON?.message || 'ไม่สามารถลบข้อมูลได้'
                        });
                    }
                });
            }
        });
    }
</script>
@endpush
