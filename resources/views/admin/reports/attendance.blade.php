@extends('admin.layouts.app')

@section('title', 'รายงานการปฏิบัติงาน - ระบบจัดการสำหรับเจ้าหน้าที่')
@section('page_title', 'รายงานเวลาปฏิบัติงานรายเดือน')

@section('content')
<div class="space-y-6">

    <!-- ==================== 1. SUMMARY BOXES (5 กล่องสรุปข้อมูล) ==================== -->
    <div>
        <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-medium text-slate-500">
                สรุปสถานะการปฏิบัติงานประจำวันที่ <strong class="text-slate-700">{{ \Carbon\Carbon::parse($summaryRefDate)->addYears(543)->format('d/m/Y') }}</strong> (แปรผันตามตัวกรอง)
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <!-- Box 1: จำนวนคนมาทำงานทั้งหมด -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-slate-500">มาทำงานทั้งหมด</p>
                        <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($summary['working_total']) }} <span class="text-xs font-normal text-slate-400">คน</span></h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i data-lucide="users" class="w-5 h-5"></i>
                    </div>
                </div>
            </div>

            <!-- Box 2: จำนวนมาตรงเวลา (เขียว) -->
            <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-emerald-700">มาตรงเวลา (&le; 08.00 น.)</p>
                        <h3 class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($summary['on_time']) }} <span class="text-xs font-normal text-slate-400">คน</span></h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                    </div>
                </div>
            </div>

            <!-- Box 3: จำนวนคนมาสาย (เหลือง) -->
            <div class="bg-white rounded-2xl border border-amber-200 p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-amber-700">มาสาย (08.01 - 08.45 น.)</p>
                        <h3 class="text-2xl font-bold text-amber-500 mt-1">{{ number_format($summary['late']) }} <span class="text-xs font-normal text-slate-400">คน</span></h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center">
                        <i data-lucide="clock" class="w-5 h-5"></i>
                    </div>
                </div>
            </div>

            <!-- Box 4: จำนวนคนขาดงาน (แดง) -->
            <div class="bg-white rounded-2xl border border-rose-200 p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-rose-700">ขาดงาน (&gt; 08.45 น. / ไม่สแกน)</p>
                        <h3 class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($summary['absent']) }} <span class="text-xs font-normal text-slate-400">คน</span></h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                        <i data-lucide="x-circle" class="w-5 h-5"></i>
                    </div>
                </div>
            </div>

            <!-- Box 5: จำนวนคนลา/ไปราชการ -->
            <div class="bg-white rounded-2xl border border-sky-200 p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-sky-700">ลา / ไปราชการ</p>
                        <h3 class="text-2xl font-bold text-sky-600 mt-1">{{ number_format($summary['on_leave']) }} <span class="text-xs font-normal text-slate-400">คน</span></h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                        <i data-lucide="briefcase" class="w-5 h-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== 2. SELECT-FILTER BAR ==================== -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-800">
                    ตารางบันทึกเวลาเข้า-ออกงาน ประจำเดือน{{ $thaiMonths[$selectedMonth] }} พ.ศ. {{ $selectedYear + 543 }}
                </h2>
                <div class="flex flex-wrap items-center gap-3 mt-1 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> มาก่อน 08.00 น.</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span> มาสาย (08.01 - 08.45 น.)</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> ขาดงาน (เกิน 08.45 น.)</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span> ลา / ไปราชการ</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-medium px-3.5 py-2 rounded-xl transition">
                    <i data-lucide="printer" class="w-4 h-4"></i>
                    <span>พิมพ์รายงาน</span>
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.attendance.report') }}" id="reportFilterForm" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <!-- เดือน -->
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">เดือน</label>
                <select name="month" onchange="this.form.submit()"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                    @foreach($thaiMonths as $mNum => $mName)
                        <option value="{{ $mNum }}" {{ $selectedMonth === $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>

            <!-- ปี -->
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">ปี พ.ศ.</label>
                <select name="year" onchange="this.form.submit()"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                    @for($y = date('Y'); $y >= date('Y') - 3; $y--)
                        <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>พ.ศ. {{ $y + 543 }}</option>
                    @endfor
                </select>
            </div>

            <!-- กลุ่มงาน -->
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">กลุ่มงาน</label>
                <select name="workgroup_id" onchange="handleReportWorkgroupChange(this)"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                    <option value="">-- ทั้งหมด --</option>
                    @foreach($workgroups as $wg)
                        <option value="{{ $wg->workgroup_id }}" {{ request('workgroup_id') == $wg->workgroup_id ? 'selected' : '' }}>
                            {{ $wg->workgroup_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- งาน -->
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">งาน (แผนก)</label>
                <select name="dep_id" id="reportDepSelect" onchange="this.form.submit()"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                    <option value="">-- ทั้งหมด --</option>
                    @foreach($departments as $dep)
                        <option value="{{ $dep->dep_id }}" {{ request('dep_id') == $dep->dep_id ? 'selected' : '' }}>
                            {{ $dep->dep_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- ค้นหาชื่อ-นามสกุล -->
            <div class="lg:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">ค้นหาชื่อ-นามสกุล</label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                    <input type="text" name="search" id="reportSearchInput" value="{{ request('search') }}"
                           placeholder="พิมพ์ชื่อ หรือ นามสกุล แล้วกด Enter..."
                           class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none">
                </div>
            </div>
        </form>
    </div>

    <!-- ==================== 3. ตารางเข้า/ออกงานรายเดือน 31 วัน ==================== -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto max-h-[72vh]">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="sticky top-0 z-20">
                    <tr class="bg-moph-900 text-white font-heading">
                        <th class="py-3 px-2 text-center w-10 sticky left-0 z-30 bg-moph-900 border-r border-moph-800">#</th>
                        <th class="py-3 px-3 min-w-[200px] sticky left-10 z-30 bg-moph-900 border-r border-moph-800">ชื่อ - นามสกุล / แผนก</th>
                        @for($d = 1; $d <= 31; $d++)
                            @php
                                $isValid = $d <= $daysInMonth;
                                $isWknd = $isValid ? \Carbon\Carbon::create($selectedYear, $selectedMonth, $d)->isWeekend() : false;
                            @endphp
                            <th class="py-2 px-1 text-center min-w-[54px] border-r border-moph-800 {{ $isWknd ? 'bg-moph-800 text-amber-300' : '' }}">
                                <div class="font-bold">{{ $d }}</div>
                                <div class="text-[9px] font-normal opacity-80">เข้า / ออก</div>
                            </th>
                        @endfor
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($reportRows as $idx => $item)
                        @php
                            $emp = $item['emp'];
                            $fullName = ($emp->pname ?? '') . $emp->fname . ' ' . $emp->lname;
                        @endphp
                        <tr class="hover:bg-slate-50 group">
                            <!-- ลำดับ (Sticky Left) -->
                            <td class="py-2 px-2 text-center text-slate-500 sticky left-0 z-10 bg-white group-hover:bg-slate-50 border-r border-slate-200">
                                {{ $idx + 1 }}
                            </td>

                            <!-- ชื่อ-นามสกุล (Sticky Left) -->
                            <td class="py-2 px-3 sticky left-10 z-10 bg-white group-hover:bg-slate-50 border-r border-slate-200">
                                <div class="font-semibold text-slate-800 truncate max-w-[190px]" title="{{ $fullName }}">
                                    {{ $fullName }}
                                </div>
                                <div class="text-[10px] text-slate-500 truncate max-w-[190px]">
                                    {{ $emp->department_name }}
                                </div>
                            </td>

                            <!-- คอลัมน์วันที่ 1 - 31 -->
                            @for($d = 1; $d <= 31; $d++)
                                @php $cell = $item['days'][$d]; @endphp

                                @if($cell['type'] === 'invalid_day')
                                    <td class="p-1 text-center bg-slate-100 border-r border-slate-200 text-slate-300">-</td>
                                @else
                                    @php
                                        $bgClass = 'bg-white';
                                        $badgeClass = 'text-slate-700';
                                        if ($cell['status'] === 'green') {
                                            $bgClass = 'bg-emerald-50/90';
                                            $badgeClass = 'text-emerald-700 font-bold';
                                        } elseif ($cell['status'] === 'yellow') {
                                            $bgClass = 'bg-amber-50';
                                            $badgeClass = 'text-amber-700 font-bold';
                                        } elseif ($cell['status'] === 'red') {
                                            $bgClass = 'bg-rose-50/90';
                                            $badgeClass = 'text-rose-600 font-bold';
                                        } elseif ($cell['status'] === 'leave') {
                                            $bgClass = 'bg-sky-50';
                                            $badgeClass = 'text-sky-700 font-semibold';
                                        } elseif ($cell['status'] === 'weekend') {
                                            $bgClass = 'bg-slate-100/70';
                                        }
                                    @endphp

                                    <td class="p-1 text-center border-r border-slate-200 align-middle {{ $bgClass }}"
                                        title="{{ $cell['leave_name'] ? $cell['leave_name'] : ($cell['in'] ? 'เข้า: '.$cell['in'].' | ออก: '.($cell['out'] ?? '-') : '') }}">
                                        @if($cell['in'])
                                            <!-- เวลามาทำงาน (หลัง 05.00 น.) -->
                                            <div class="text-[11px] leading-tight {{ $badgeClass }}">
                                                {{ $cell['in'] }}
                                            </div>
                                            <!-- เวลาเลิกงาน (หลัง 16.00 น.) -->
                                            <div class="text-[10px] leading-tight text-slate-500 mt-0.5 border-t border-slate-200/70 pt-0.5">
                                                {{ $cell['out'] ?? '--:--' }}
                                            </div>
                                        @elseif($cell['status'] === 'leave')
                                            <span class="inline-block px-1 py-0.5 rounded text-[9px] bg-sky-100 text-sky-700 leading-tight max-w-[48px] truncate">
                                                {{ $cell['leave_name'] }}
                                            </span>
                                        @elseif($cell['status'] === 'red')
                                            <span class="text-[10px] font-bold text-rose-500">ขาด</span>
                                        @else
                                            <span class="text-slate-300 text-[10px]">-</span>
                                        @endif
                                    </td>
                                @endif
                            @endfor
                        </tr>
                    @empty
                        <tr>
                            <td colspan="33" class="py-10 text-center text-slate-400">
                                ไม่พบข้อมูลบุคลากรตามเงื่อนไขที่เลือก
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function handleReportWorkgroupChange(selectEl) {
        const form = document.getElementById('reportFilterForm');
        const depSelect = document.getElementById('reportDepSelect');
        const searchInput = document.getElementById('reportSearchInput');

        if (selectEl.value === '') {
            searchInput.value = '';
            depSelect.value = '';
        } else {
            depSelect.value = '';
        }
        form.submit();
    }
</script>
@endpush
