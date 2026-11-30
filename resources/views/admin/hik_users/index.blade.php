@extends('admin.layouts.app')

@section('title', 'ข้อมูลผู้ลงทะเบียน (Hik-Users) - ระบบจัดการสำหรับเจ้าหน้าที่')
@section('page_title', 'ข้อมูลผู้ลงทะเบียนในเครื่องสแกนนิ้ว')

@section('content')
<div class="space-y-6">

    <!-- ==================== 1. SUMMARY BOXES (4 กล่องสรุปข้อมูล) ==================== -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Box 1: ผู้ลงทะเบียนทั้งหมด -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">ผู้ลงทะเบียนในเครื่องทั้งหมด</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($totalHikUsers) }} <span class="text-xs font-normal text-slate-400">รายการ</span></h3>
                </div>
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="fingerprint" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- Box 2: เชื่อมต่อข้อมูลบุคลากรแล้ว -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">เชื่อมต่อ Employee แล้ว</p>
                    <h3 class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($connectedCount) }} <span class="text-xs font-normal text-slate-400">คน</span></h3>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="link" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- Box 3: ยังไม่เชื่อมต่อข้อมูลบุคลากร -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">ยังไม่เชื่อมต่อ Employee</p>
                    <h3 class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($unconnectedCount) }} <span class="text-xs font-normal text-slate-400">รายการ</span></h3>
                </div>
                <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i data-lucide="unlink" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- Box 4: สแกนนิ้ววันนี้ -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">มีการสแกนเข้า-ออกวันนี้</p>
                    <h3 class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($activeTodayCount) }} <span class="text-xs font-normal text-slate-400">คน</span></h3>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="activity" class="w-5 h-5"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== 2. ACTION BAR & SELECT-FILTERS ==================== -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-800">ทะเบียนผู้ลงทะเบียนในเครื่องสแกน (emp_hikusers)</h2>
                <p class="text-xs text-slate-500">ตรวจสอบการจับคู่รหัส Hik_ID กับทะเบียนบุคลากร และประวัติการสแกนล่าสุด</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- ปุ่มนำเข้าข้อมูลลงทะเบียนจาก Excel -->
                <button type="button" onclick="openImportHikModal()"
                        class="inline-flex items-center gap-1.5 bg-sky-600 hover:bg-sky-700 text-white text-xs sm:text-sm font-medium px-3.5 py-2 rounded-xl shadow-sm transition">
                    <i data-lucide="file-up" class="w-4 h-4"></i>
                    <span>นำเข้าข้อมูลลงทะเบียน</span>
                </button>

                <!-- ปุ่มสั่งจับคู่ hik_id กับ emp_employee -->
                <form method="POST" action="{{ route('admin.personnel.sync_hik') }}" class="inline">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 bg-moph-600 hover:bg-moph-700 text-white text-xs sm:text-sm font-medium px-3.5 py-2 rounded-xl shadow-sm transition">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        <span>ซิงค์จับคู่ Employee</span>
                    </button>
                </form>

                <a href="{{ route('admin.hik_users.index') }}"
                class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-medium px-3.5 py-2 rounded-xl transition">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    <span>ล้างตัวกรอง</span>
                </a>
            </div>
        </div>

        <!-- Select-Filter Form -->
        <form method="GET" action="{{ route('admin.hik_users.index') }}" id="hikFilterForm" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <!-- ค้นหา Hik_ID / ชื่อ / นามสกุล -->
            <div class="lg:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">ค้นหา Hik_ID / ชื่อ-นามสกุล</label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                    <input type="text" name="search" id="hikSearchInput" value="{{ request('search') }}"
                           placeholder="พิมพ์ Hik_ID, ชื่อ, นามสกุล..."
                           class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none transition">
                </div>
            </div>

            <!-- Filter: กลุ่มงาน -->
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">กลุ่มงาน</label>
                <select name="workgroup_name" onchange="handleHikWorkgroupChange(this)"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none transition">
                    <option value="">-- ทั้งหมด --</option>
                    @foreach($workgroups as $wg)
                        <option value="{{ $wg }}" {{ request('workgroup_name') === $wg ? 'selected' : '' }}>
                            {{ $wg }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter: งาน -->
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">งาน (แผนก)</label>
                <select name="dep_name" id="hikDepSelect" onchange="this.form.submit()"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none transition">
                    <option value="">-- ทั้งหมด --</option>
                    @foreach($departments as $dep)
                        <option value="{{ $dep }}" {{ request('dep_name') === $dep ? 'selected' : '' }}>
                            {{ $dep }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter: ประเภท -->
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">ประเภท</label>
                <select name="user_type" onchange="this.form.submit()"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none transition">
                    <option value="">-- ทั้งหมด --</option>
                    @foreach($userTypes as $type)
                        <option value="{{ $type }}" {{ request('user_type') === $type ? 'selected' : '' }}>
                            {{ $type }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter: สถานะเชื่อมต่อ Employee -->
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">สถานะเชื่อมต่อ Employee</label>
                <select name="link_status" onchange="this.form.submit()"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-moph-600 focus:outline-none transition">
                    <option value="">-- ทั้งหมด --</option>
                    <option value="connected" {{ request('link_status') === 'connected' ? 'selected' : '' }}>เชื่อมต่อแล้ว</option>
                    <option value="unconnected" {{ request('link_status') === 'unconnected' ? 'selected' : '' }}>ยังไม่เชื่อมต่อ</option>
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
                        <th class="py-3.5 px-4 w-28">Hik_ID</th>
                        <th class="py-3.5 px-4">ชื่อ</th>
                        <th class="py-3.5 px-4">นามสกุล</th>
                        <th class="py-3.5 px-4">กลุ่มงาน</th>
                        <th class="py-3.5 px-4">งาน</th>
                        <th class="py-3.5 px-4 text-center">ประเภท</th>
                        <th class="py-3.5 px-4 text-center">สถานะเชื่อมต่อ employee</th>
                        <th class="py-3.5 px-4">สถานะ (logs_access ล่าสุด)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
                    @forelse($hikUsers as $index => $user)
                        @php
                            $isConnected = !empty($user->emp_id);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <!-- # -->
                            <td class="py-3.5 px-4 text-center text-slate-500">
                                {{ $hikUsers->firstItem() + $index }}
                            </td>

                            <!-- Hik_ID -->
                            <td class="py-3.5 px-4 font-mono text-xs font-semibold text-moph-700">
                                {{ $user->hik_id }}
                            </td>

                            <!-- ชื่อ -->
                            <td class="py-3.5 px-4 font-medium text-slate-900">
                                {{ $user->fname ?? '-' }}
                            </td>

                            <!-- นามสกุล -->
                            <td class="py-3.5 px-4 font-medium text-slate-900">
                                {{ $user->lname ?? '-' }}
                            </td>

                            <!-- กลุ่มงาน -->
                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $user->workgroup_name ?: '-' }}
                            </td>

                            <!-- งาน -->
                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $user->dep_name ?: '-' }}
                            </td>

                            <!-- ประเภท -->
                            <td class="py-3.5 px-4 text-center">
                                @if(!empty($user->user_type))
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $user->user_type }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- สถานะเชื่อมต่อ employee -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($isConnected)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200"
                                          title="เชื่อมกับ: {{ ($user->emp_pname ?? '') . $user->emp_fname . ' ' . $user->emp_lname }} (ID: #{{ $user->emp_id }})">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        เชื่อมต่อแล้ว (#{{ $user->emp_id }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        ยังไม่เชื่อมต่อ
                                    </span>
                                @endif
                            </td>

                            <!-- สถานะ (*logs_access ล่าสุด) -->
                            <td class="py-3.5 px-4 text-xs whitespace-nowrap">
                                @if(!empty($user->last_access))
                                    @php
                                        $lastDt  = \Carbon\Carbon::parse($user->last_access);
                                        $isToday = $lastDt->isToday();
                                    @endphp
                                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg {{ $isToday ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'bg-slate-100 text-slate-600' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isToday ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                                        <span>{{ $lastDt->addYears(543)->format('d/m/Y H:i:s') }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400">- ไม่พบประวัติสแกน -</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 px-4 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <i data-lucide="inbox" class="w-8 h-8 text-slate-300"></i>
                                    <p class="text-sm font-medium text-slate-500">ไม่พบข้อมูลผู้ลงทะเบียนตามเงื่อนไขที่เลือก</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($hikUsers->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                {{ $hikUsers->links() }}
            </div>
        @endif
    </div>

</div>
<!-- ==================== MODAL: นำเข้าข้อมูลลงทะเบียนจาก Excel ==================== -->
<div id="importHikModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-moph-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <i data-lucide="file-spreadsheet" class="w-5 h-5 text-emerald-300"></i>
                <div>
                    <h3 class="font-heading font-bold text-base">นำเข้าข้อมูลผู้ลงทะเบียน (Excel)</h3>
                    <p class="text-xs text-emerald-300">อัปเดต/เพิ่มข้อมูลลง emp_hikusers และจับคู่บุคลากรอัตโนมัติ</p>
                </div>
            </div>
            <button type="button" onclick="closeImportHikModal()" class="p-1.5 rounded-lg text-emerald-200 hover:bg-moph-800 hover:text-white transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Form อัปโหลด Excel -->
        <form id="importHikForm" method="POST" action="{{ route('admin.hik_users.import') }}" enctype="multipart/form-data" class="p-6 space-y-4 text-xs sm:text-sm">
            @csrf

            <!-- กล่องคำแนะนำ + ปุ่มโหลดไฟล์ตัวอย่าง -->
            <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-900 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-xs">รูปแบบคอลัมน์ในไฟล์ Excel (.xlsx / .xls / .csv)</span>
                    <a href="{{ route('admin.hik_users.template') }}"
                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-medium transition">
                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                        <span>ดาวน์โหลดไฟล์ต้นแบบ</span>
                    </a>
                </div>
                <ul class="text-[11px] text-sky-800 list-disc list-inside space-y-0.5">
                    <li>ใช้คอลัมน์ <strong>hik_id</strong> เป็นหลัก (หากมีในระบบจะอัปเดต หากไม่มีจะเพิ่มใหม่)</li>
                    <li>คอลัมน์รองรับ: <code>hik_id, fname, lname, workgroup_name, dep_name, user_type</code></li>
                    <li>เมื่อนำเข้าเสร็จ ระบบจะรันฟังก์ชันจับคู่กับตารางบุคลากรให้อัตโนมัติ</li>
                </ul>
            </div>

            <!-- ช่องเลือกไฟล์ -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                    เลือกไฟล์ Excel <span class="text-rose-500">*</span>
                </label>
                <input type="file" name="excel_file" id="excelFileInput" required accept=".xlsx,.xls,.csv"
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs file:mr-3 file:py-1.5 file:px-3.5 file:rounded-lg file:border-0 file:bg-moph-600 file:text-white hover:file:bg-moph-700 cursor-pointer">
            </div>

            <!-- Footer Buttons -->
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeImportHikModal()"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                    ยกเลิก
                </button>
                <button type="submit" id="btnSubmitImport"
                        class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl text-xs sm:text-sm font-medium bg-moph-600 hover:bg-moph-700 text-white shadow-sm transition">
                    <i data-lucide="upload" class="w-4 h-4"></i>
                    <span>เริ่มนำเข้าข้อมูล</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openImportHikModal() {
        document.getElementById('excelFileInput').value = '';
        document.getElementById('importHikModal').classList.remove('hidden');
    }

    function closeImportHikModal() {
        document.getElementById('importHikModal').classList.add('hidden');
    }

    // แสดง Loading Alert ระหว่างประมวลผลไฟล์ Excel
    document.getElementById('importHikForm').addEventListener('submit', function () {
        Swal.fire({
            title: 'กำลังนำเข้าข้อมูล...',
            text: 'ระบบกำลังอัปเดตฐานข้อมูลและจับคู่รหัสเครื่องสแกนนิ้ว กรุณารอสักครู่',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
    });
</script>
<script>
    function handleHikWorkgroupChange(selectEl) {
        const form = document.getElementById('hikFilterForm');
        const depSelect = document.getElementById('hikDepSelect');
        const searchInput = document.getElementById('hikSearchInput');

        if (selectEl.value === '') {
            searchInput.value = '';
            depSelect.value = '';
            window.location.href = "{{ route('admin.hik_users.index') }}";
        } else {
            depSelect.value = '';
            form.submit();
        }
    }
</script>
@endpush
