@extends('admin.layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <!-- Page Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">จัดการข้อมูลตำแหน่ง</h1>
            <p class="text-sm text-slate-500 mt-1">บริหารจัดการข้อมูลตำแหน่งและสายงานบุคลากร (emp_position)</p>
        </div>
    </div>

    <!-- Main Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden p-6">
        <!-- Header ก่อนหัวตาราง -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
            <div class="relative w-full sm:w-80">
                <input type="text" id="searchPosition" onkeyup="filterPositionTable()"
                    placeholder="ค้นหาชื่อตำแหน่ง หรือ กลุ่มสายงาน..."
                    class="w-full pl-9 pr-4 py-2 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="openPositionModal('create')"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-xl shadow-sm transition">
                    <span>+ เพิ่มตำแหน่ง</span>
                </button>
            </div>
        </div>

        <!-- Table ตำแหน่ง -->
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table id="tablePosition" class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4 text-center w-16">#</th>
                        <th class="py-3.5 px-4">ชื่อตำแหน่ง</th>
                        <th class="py-3.5 px-4">กลุ่มสายงาน</th>
                        <th class="py-3.5 px-4 text-center w-44">จำนวนบุคลากร (คน)</th>
                        <th class="py-3.5 px-4 text-center w-40">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($positions as $index => $pos)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 text-center text-slate-500">{{ $index + 1 }}</td>
                        <td class="py-3 px-4 font-medium text-slate-800">{{ $pos->pos_name }}</td>
                        <td class="py-3 px-4 text-slate-600">
                            @if($pos->pos_group_name)
                                <span class="px-2.5 py-0.5 rounded-md text-xs bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $pos->pos_group_name }}
                                </span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $pos->emp_count > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                {{ number_format($pos->emp_count) }} คน
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                    onclick='openPositionModal("edit", @json($pos))'
                                    class="px-3 py-1.5 text-xs font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition">
                                    แก้ไข
                                </button>
                                <button type="button"
                                    onclick="confirmDeletePosition({{ $pos->pos_id }}, {{ $pos->emp_count }})"
                                    class="px-3 py-1.5 text-xs font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg transition">
                                    ลบ
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-slate-400">ยังไม่มีข้อมูลตำแหน่งในระบบ</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ==================== MODAL: เพิ่ม/แก้ไข ตำแหน่ง ==================== -->
<div id="positionModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 id="positionModalTitle" class="text-lg font-bold text-slate-800">เพิ่มตำแหน่ง</h3>
            <button type="button" onclick="closePositionModal()" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
        </div>
        <form id="positionForm" method="POST" action="{{ url('/admin/organization/position') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="positionMethod" value="POST">
            <input type="hidden" name="pos_group_id" id="posGroupIdInput">

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">ชื่อตำแหน่ง <span class="text-rose-500">*</span></label>
                <input type="text" name="pos_name" id="posNameInput" required maxlength="150"
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none"
                    placeholder="เช่น นักวิชาการคอมพิวเตอร์">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">กลุ่มสายงาน</label>
                <input type="text" name="pos_group_name" id="posGroupNameInput" list="posGroupList" maxlength="150"
                    onchange="syncPosGroupId(this.value)"
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none"
                    placeholder="เลือกหรือพิมพ์ชื่อกลุ่มสายงาน (ถ้ามี)">
                <datalist id="posGroupList">
                    @foreach($posGroups as $pg)
                        <option value="{{ $pg->pos_group_name }}" data-id="{{ $pg->pos_group_id }}"></option>
                    @endforeach
                </datalist>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closePositionModal()"
                    class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">ยกเลิก</button>
                <button type="submit"
                    class="px-4 py-2 text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition">บันทึกข้อมูล</button>
            </div>
        </form>
    </div>
</div>

<script>
    const POS_BASE_URL = "{{ url('/admin/organization/position') }}";
    const CSRF_TOKEN   = "{{ csrf_token() }}";
    const POS_GROUPS   = @json($posGroups);

    function filterPositionTable() {
        const keyword = document.getElementById('searchPosition').value.toLowerCase();
        const rows = document.querySelectorAll('#tablePosition tbody tr');
        rows.forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(keyword) ? '' : 'none';
        });
    }

    function syncPosGroupId(groupName) {
        const matched = POS_GROUPS.find(g => g.pos_group_name === groupName.trim());
        document.getElementById('posGroupIdInput').value = matched ? matched.pos_group_id : '';
    }

    function openPositionModal(mode, data = null) {
        const form = document.getElementById('positionForm');
        const methodInput = document.getElementById('positionMethod');
        const title = document.getElementById('positionModalTitle');
        const nameInput = document.getElementById('posNameInput');
        const groupNameInput = document.getElementById('posGroupNameInput');
        const groupIdInput = document.getElementById('posGroupIdInput');

        if (mode === 'edit' && data) {
            title.textContent = 'แก้ไขข้อมูลตำแหน่ง';
            form.action = `${POS_BASE_URL}/${data.pos_id}`;
            methodInput.value = 'PUT';
            nameInput.value = data.pos_name;
            groupNameInput.value = data.pos_group_name || '';
            groupIdInput.value = data.pos_group_id || '';
        } else {
            title.textContent = 'เพิ่มตำแหน่ง';
            form.action = POS_BASE_URL;
            methodInput.value = 'POST';
            nameInput.value = '';
            groupNameInput.value = '';
            groupIdInput.value = '';
        }
        document.getElementById('positionModal').classList.remove('hidden');
    }

    function closePositionModal() {
        document.getElementById('positionModal').classList.add('hidden');
    }

    // ==================== ACTION: ลบตำแหน่ง ====================
    function confirmDeletePosition(posId, empCount) {
        Swal.fire({
            title: 'แน่ใจหรือไม่?',
            text: `ตำแหน่งนี้มีบุคลากรที่ถือตำแหน่งจำนวน ${empCount} คน คุณจะลบทั้งหมดใช่หรือไม่ ?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'ยืนยัน',
            cancelButtonText: 'ยกเลิก',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`${POS_BASE_URL}/${posId}`, {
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
