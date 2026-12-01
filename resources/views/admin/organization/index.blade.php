@extends('admin.layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">จัดการข้อมูลกลุ่มงาน / งาน</h1>
        <p class="text-sm text-slate-500 mt-1">บริหารจัดการโครงสร้างกลุ่มงาน (emp_workgroup) และงาน/แผนก (emp_department)</p>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <!-- Tab Navigation -->
        <div class="border-b border-slate-200 bg-slate-50/70 px-6 pt-3 flex gap-2">
            <button type="button" id="tab-btn-workgroup" onclick="switchTab('workgroup')"
                class="tab-btn px-5 py-3 text-sm font-semibold rounded-t-xl border-b-2 transition-all border-emerald-600 text-emerald-700 bg-white">
                ข้อมูลกลุ่มงาน ({{ $workgroups->count() }})
            </button>
            <button type="button" id="tab-btn-department" onclick="switchTab('department')"
                class="tab-btn px-5 py-3 text-sm font-semibold rounded-t-xl border-b-2 transition-all border-transparent text-slate-500 hover:text-slate-700">
                ข้อมูลงาน ({{ $departments->count() }})
            </button>
        </div>

        <!-- ==================== TAB 1: ข้อมูลกลุ่มงาน ==================== -->
        <div id="tab-content-workgroup" class="tab-content p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div class="relative w-full sm:w-72">
                    <input type="text" id="searchWorkgroup" onkeyup="filterTable('searchWorkgroup', 'tableWorkgroup')"
                        placeholder="ค้นหาชื่อกลุ่มงาน..."
                        class="w-full pl-9 pr-4 py-2 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" onclick="openWorkgroupModal('create')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-xl shadow-sm transition">
                        <span>+ เพิ่มกลุ่มงาน</span>
                    </button>
                    <button type="button" onclick="openDepartmentModal('create')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white text-sm font-medium rounded-xl shadow-sm transition">
                        <span>+ เพิ่มงาน</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table id="tableWorkgroup" class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                        <tr>
                            <th class="py-3.5 px-4 text-center w-16">#</th>
                            <th class="py-3.5 px-4">ชื่อกลุ่มงาน</th>
                            <th class="py-3.5 px-4 text-center w-44">จำนวนบุคลากร (คน)</th>
                            <th class="py-3.5 px-4 text-center w-40">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($workgroups as $index => $wg)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-4 text-center text-slate-500">{{ $index + 1 }}</td>
                            <td class="py-3 px-4 font-medium text-slate-800">{{ $wg->workgroup_name }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $wg->emp_count > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                    {{ number_format($wg->emp_count) }} คน
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        onclick='openWorkgroupModal("edit", @json($wg))'
                                        class="px-3 py-1.5 text-xs font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition">
                                        แก้ไข
                                    </button>
                                    <button type="button"
                                        onclick="confirmDeleteWorkgroup({{ $wg->workgroup_id }}, {{ $wg->emp_count }})"
                                        class="px-3 py-1.5 text-xs font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg transition">
                                        ลบ
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-slate-400">ยังไม่มีข้อมูลกลุ่มงานในระบบ</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== TAB 2: ข้อมูลงาน ==================== -->
        <div id="tab-content-department" class="tab-content p-6 hidden">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div class="relative w-full sm:w-72">
                    <input type="text" id="searchDepartment" onkeyup="filterTable('searchDepartment', 'tableDepartment')"
                        placeholder="ค้นหาชื่องาน / กลุ่มงาน..."
                        class="w-full pl-9 pr-4 py-2 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" onclick="openWorkgroupModal('create')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-xl shadow-sm transition">
                        <span>+ เพิ่มกลุ่มงาน</span>
                    </button>
                    <button type="button" onclick="openDepartmentModal('create')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white text-sm font-medium rounded-xl shadow-sm transition">
                        <span>+ เพิ่มงาน</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table id="tableDepartment" class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                        <tr>
                            <th class="py-3.5 px-4 text-center w-16">#</th>
                            <th class="py-3.5 px-4">ชื่องาน (แผนก)</th>
                            <th class="py-3.5 px-4">สังกัดกลุ่มงาน</th>
                            <th class="py-3.5 px-4 text-center w-40">จำนวนบุคลากร (คน)</th>
                            <th class="py-3.5 px-4 text-center w-40">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($departments as $index => $dep)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-4 text-center text-slate-500">{{ $index + 1 }}</td>
                            <td class="py-3 px-4 font-medium text-slate-800">{{ $dep->dep_name }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ $dep->workgroup_name ?? '-' }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $dep->emp_count > 0 ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-500' }}">
                                    {{ number_format($dep->emp_count) }} คน
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        onclick='openDepartmentModal("edit", @json($dep))'
                                        class="px-3 py-1.5 text-xs font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition">
                                        แก้ไข
                                    </button>
                                    <button type="button"
                                        onclick="confirmDeleteDepartment({{ $dep->dep_id }}, {{ $dep->emp_count }})"
                                        class="px-3 py-1.5 text-xs font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg transition">
                                        ลบ
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">ยังไม่มีข้อมูลงานในระบบ</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL: เพิ่ม/แก้ไข กลุ่มงาน ==================== -->
<div id="workgroupModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 id="workgroupModalTitle" class="text-lg font-bold text-slate-800">เพิ่มกลุ่มงาน</h3>
            <button type="button" onclick="closeModal('workgroupModal')" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
        </div>
        <form id="workgroupForm" method="POST" action="{{ url('/admin/organization/workgroup') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="workgroupMethod" value="POST">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">ชื่อกลุ่มงาน <span class="text-rose-500">*</span></label>
                <input type="text" name="workgroup_name" id="workgroupNameInput" required maxlength="150"
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none"
                    placeholder="เช่น กลุ่มงานเทคโนโลยีสารสนเทศ">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('workgroupModal')"
                    class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">ยกเลิก</button>
                <button type="submit"
                    class="px-4 py-2 text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition">บันทึกข้อมูล</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL: เพิ่ม/แก้ไข งาน (แผนก) ==================== -->
<div id="departmentModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 id="departmentModalTitle" class="text-lg font-bold text-slate-800">เพิ่มงาน</h3>
            <button type="button" onclick="closeModal('departmentModal')" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
        </div>
        <form id="departmentForm" method="POST" action="{{ url('/admin/organization/department') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="departmentMethod" value="POST">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">สังกัดกลุ่มงาน</label>
                <select name="workgroup_id" id="depWorkgroupSelect"
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none">
                    <option value="">-- ไม่ระบุกลุ่มงาน --</option>
                    @foreach($workgroups as $wg)
                        <option value="{{ $wg->workgroup_id }}">{{ $wg->workgroup_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">ชื่องาน (แผนก) <span class="text-rose-500">*</span></label>
                <input type="text" name="dep_name" id="depNameInput" required maxlength="150"
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none"
                    placeholder="เช่น งานคอมพิวเตอร์และเครือข่าย">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('departmentModal')"
                    class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">ยกเลิก</button>
                <button type="submit"
                    class="px-4 py-2 text-sm font-medium text-white bg-sky-600 hover:bg-sky-700 rounded-xl transition">บันทึกข้อมูล</button>
            </div>
        </form>
    </div>
</div>

<script>
    const ORG_BASE_URL = "{{ url('/admin/organization') }}";
    const CSRF_TOKEN   = "{{ csrf_token() }}";

    function switchTab(tabName) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('border-emerald-600', 'text-emerald-700', 'bg-white');
            btn.classList.add('border-transparent', 'text-slate-500');
        });

        document.getElementById(`tab-content-${tabName}`).classList.remove('hidden');
        const activeBtn = document.getElementById(`tab-btn-${tabName}`);
        activeBtn.classList.remove('border-transparent', 'text-slate-500');
        activeBtn.classList.add('border-emerald-600', 'text-emerald-700', 'bg-white');
    }

    @if(session('active_tab'))
        document.addEventListener('DOMContentLoaded', () => switchTab("{{ session('active_tab') }}"));
    @endif

    function filterTable(inputId, tableId) {
        const keyword = document.getElementById(inputId).value.toLowerCase();
        const rows = document.querySelectorAll(`#${tableId} tbody tr`);
        rows.forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(keyword) ? '' : 'none';
        });
    }

    function openWorkgroupModal(mode, data = null) {
        const form = document.getElementById('workgroupForm');
        const methodInput = document.getElementById('workgroupMethod');
        const title = document.getElementById('workgroupModalTitle');
        const nameInput = document.getElementById('workgroupNameInput');

        if (mode === 'edit' && data) {
            title.textContent = 'แก้ไขข้อมูลกลุ่มงาน';
            form.action = `${ORG_BASE_URL}/workgroup/${data.workgroup_id}`;
            methodInput.value = 'PUT';
            nameInput.value = data.workgroup_name;
        } else {
            title.textContent = 'เพิ่มกลุ่มงาน';
            form.action = `${ORG_BASE_URL}/workgroup`;
            methodInput.value = 'POST';
            nameInput.value = '';
        }
        document.getElementById('workgroupModal').classList.remove('hidden');
    }

    function openDepartmentModal(mode, data = null) {
        const form = document.getElementById('departmentForm');
        const methodInput = document.getElementById('departmentMethod');
        const title = document.getElementById('departmentModalTitle');
        const nameInput = document.getElementById('depNameInput');
        const wgSelect = document.getElementById('depWorkgroupSelect');

        if (mode === 'edit' && data) {
            title.textContent = 'แก้ไขข้อมูลงาน';
            form.action = `${ORG_BASE_URL}/department/${data.dep_id}`;
            methodInput.value = 'PUT';
            nameInput.value = data.dep_name;
            wgSelect.value = data.workgroup_id || '';
        } else {
            title.textContent = 'เพิ่มงาน';
            form.action = `${ORG_BASE_URL}/department`;
            methodInput.value = 'POST';
            nameInput.value = '';
            wgSelect.value = '';
        }
        document.getElementById('departmentModal').classList.remove('hidden');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }

    // ==================== ACTION: ลบกลุ่มงาน ====================
    function confirmDeleteWorkgroup(workgroupId, empCount) {
        Swal.fire({
            title: 'แน่ใจหรือไม่?',
            text: `กลุ่มงานนี้มีบุคลากรในกลุ่มงานจำนวน ${empCount} คน คุณจะลบทั้งหมดใช่หรือไม่ ?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'ยืนยัน',
            cancelButtonText: 'ยกเลิก',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`${ORG_BASE_URL}/workgroup/${workgroupId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire({
                            title: 'สำเร็จ!',
                            text: data.message,
                            icon: 'success',
                            confirmButtonText: 'ตกลง'
                        }).then(() => window.location.reload());
                    } else {
                        Swal.fire('เกิดข้อผิดพลาด', data.message || 'ไม่สามารถลบข้อมูลได้', 'error');
                    }
                })
                .catch(() => Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error'));
            }
        });
    }

    // ==================== ACTION: ลบงาน (แผนก) ====================
    function confirmDeleteDepartment(depId, empCount) {
        Swal.fire({
            title: 'แน่ใจหรือไม่?',
            text: `งานนี้มีบุคลากรในงานจำนวน ${empCount} คน คุณจะลบทั้งหมดใช่หรือไม่ ?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'ยืนยัน',
            cancelButtonText: 'ยกเลิก',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`${ORG_BASE_URL}/department/${depId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire({
                            title: 'สำเร็จ!',
                            text: data.message,
                            icon: 'success',
                            confirmButtonText: 'ตกลง'
                        }).then(() => window.location.reload());
                    } else {
                        Swal.fire('เกิดข้อผิดพลาด', data.message || 'ไม่สามารถลบข้อมูลได้', 'error');
                    }
                })
                .catch(() => Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error'));
            }
        });
    }
</script>
@endsection
