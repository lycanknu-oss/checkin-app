@extends('admin.layouts.app')

@section('title', 'จัดการผู้ใช้งานระบบ - รพ.พิบูลมังสาหาร')
@section('page_title', 'จัดการผู้ใช้งานระบบ (Staff Users)')

@section('content')
<div class="space-y-6">
    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-medium text-slate-500">ผู้ใช้งานทั้งหมด</div>
                <div class="text-2xl font-bold text-slate-800 mt-1">{{ $users->count() }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                <i data-lucide="users" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-medium text-slate-500">เปิดใช้งาน (Active)</div>
                <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $users->where('status', 'active')->count() }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i data-lucide="user-check" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-medium text-slate-500">ระงับใช้งาน (Inactive)</div>
                <div class="text-2xl font-bold text-rose-600 mt-1">{{ $users->where('status', 'inactive')->count() }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <i data-lucide="user-x" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-medium text-slate-500">เปิดใช้ 2FA (Authenticator)</div>
                <div class="text-2xl font-bold text-sky-600 mt-1">{{ $users->where('google2fa_enabled', true)->count() }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                <i data-lucide="shield-check" class="w-5 h-5"></i>
            </div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden p-6">
        <!-- Toolbar -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-5">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative w-full sm:w-64">
                    <input type="text" id="searchUser" onkeyup="filterUsers()"
                        placeholder="ค้นหาชื่อ หรือ อีเมล..."
                        class="w-full pl-9 pr-4 py-2 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                </div>

                <select id="filterRole" onchange="filterUsers()"
                    class="px-3 py-2 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none bg-white">
                    <option value="">ทุกสิทธิ์ (All Roles)</option>
                    <option value="admin">Admin (ผู้ดูแลระบบ)</option>
                    <option value="director">Director (ผู้อำนวยการ)</option>
                    <option value="manager">Manager (หัวหน้ากลุ่มงาน/งาน)</option>
                    <option value="editor">Editor (เจ้าหน้าที่บันทึกข้อมูล)</option>
                </select>

                <select id="filterStatus" onchange="filterUsers()"
                    class="px-3 py-2 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none bg-white">
                    <option value="">ทุกสถานะ (All Status)</option>
                    <option value="active">Active (ใช้งานปกติ)</option>
                    <option value="inactive">Inactive (ระงับใช้งาน)</option>
                </select>
            </div>

            <button type="button" onclick="openUserModal('create')"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-moph-700 hover:bg-moph-800 text-white text-sm font-medium rounded-xl shadow-sm transition">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>เพิ่มผู้ใช้งานระบบ</span>
            </button>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table id="tableUsers" class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4 text-center w-14">#</th>
                        <th class="py-3.5 px-4">ชื่อผู้ใช้งาน</th>
                        <th class="py-3.5 px-4">อีเมล (Login)</th>
                        <th class="py-3.5 px-4 text-center w-36">สิทธิ์ (Role)</th>
                        <th class="py-3.5 px-4 text-center w-28">2FA</th>
                        <th class="py-3.5 px-4 text-center w-36">สถานะ</th>
                        <th class="py-3.5 px-4 text-center w-56">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @php
                        $roleBadges = [
                            'admin'    => ['label' => 'Admin',    'class' => 'bg-purple-50 text-purple-700 border-purple-200'],
                            'director' => ['label' => 'Director', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
                            'manager'  => ['label' => 'Manager',  'class' => 'bg-sky-50 text-sky-700 border-sky-200'],
                            'editor'   => ['label' => 'Editor',   'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
                        ];
                    @endphp

                    @forelse($users as $index => $u)
                    @php
                        $badge = $roleBadges[$u->role] ?? ['label' => $u->role, 'class' => 'bg-slate-100 text-slate-700 border-slate-200'];
                        $editPayload = [
                            'id'                => $u->id,
                            'name'              => $u->name,
                            'email'             => $u->email,
                            'role'              => $u->role,
                            'status'            => $u->status,
                            'google2fa_enabled' => (bool) $u->google2fa_enabled,
                        ];
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition user-row"
                        data-role="{{ $u->role }}"
                        data-status="{{ $u->status }}">
                        <td class="py-3 px-4 text-center text-slate-500">{{ $index + 1 }}</td>
                        <td class="py-3 px-4">
                            <div class="font-semibold text-slate-800 flex items-center gap-2">
                                <span>{{ $u->name }}</span>
                                @if($u->id === Auth::id())
                                    <span class="px-2 py-0.5 text-[10px] rounded-full bg-emerald-100 text-emerald-800 font-medium">คุณ</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-4 text-slate-600 font-mono text-xs">{{ $u->email }}</td>
                        <td class="py-3 px-4 text-center">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badge['class'] }}">
                                {{ $badge['label'] }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($u->google2fa_enabled)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> เปิด
                                </span>
                            @else
                                <span class="text-xs text-slate-400">ปิด</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($u->id === Auth::id())
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                </span>
                            @else
                                <button type="button"
                                    onclick="toggleUserStatus({{ $u->id }}, {{ Js::from($u->name) }}, {{ Js::from($u->status) }})"
                                    title="คลิกเพื่อสลับสถานะ Active / Inactive"
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border transition cursor-pointer {{ $u->status === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $u->status === 'active' ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                    <span>{{ $u->status === 'active' ? 'Active' : 'Inactive' }}</span>
                                </button>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                    onclick="openUserModal('edit', {{ Js::from($editPayload) }})"
                                    class="px-2.5 py-1.5 text-xs font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition">
                                    แก้ไข
                                </button>

                                @if($u->google2fa_enabled)
                                    <button type="button"
                                        onclick="confirmReset2fa({{ $u->id }}, {{ Js::from($u->name) }})"
                                        title="รีเซ็ต Google Authenticator"
                                        class="px-2.5 py-1.5 text-xs font-medium text-sky-700 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-lg transition">
                                        รีเซ็ต 2FA
                                    </button>
                                @endif

                                @if($u->id !== Auth::id())
                                    <button type="button"
                                        onclick="confirmDeleteUser({{ $u->id }}, {{ Js::from($u->name) }})"
                                        class="px-2.5 py-1.5 text-xs font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg transition">
                                        ลบ
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400">ยังไม่มีข้อมูลผู้ใช้งานในระบบ</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ==================== MODAL: เพิ่ม/แก้ไข ผู้ใช้งานระบบ ==================== -->
<div id="userModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <h3 id="userModalTitle" class="text-lg font-bold text-slate-800">เพิ่มผู้ใช้งานระบบ</h3>
            <button type="button" onclick="closeUserModal()" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
        </div>

        <form id="userForm" method="POST" action="{{ url('/admin/users') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="userMethod" value="POST">

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">ชื่อ-นามสกุลผู้ใช้งาน <span class="text-rose-500">*</span></label>
                <input type="text" name="name" id="userNameInput" required maxlength="255"
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none"
                    placeholder="เช่น นายกฤษณุ ครุ่นส้าว">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">อีเมล (สำหรับ Login) <span class="text-rose-500">*</span></label>
                <input type="email" name="email" id="userEmailInput" required maxlength="255"
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none"
                    placeholder="user@pbh.go.th">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">
                    รหัสผ่าน <span id="passwordRequiredStar" class="text-rose-500">*</span>
                </label>
                <input type="password" name="password" id="userPasswordInput" minlength="8" maxlength="255"
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none"
                    placeholder="อย่างน้อย 8 ตัวอักษร">
                <p id="passwordHint" class="hidden text-xs text-slate-400 mt-1">เว้นว่างไว้หากไม่ต้องการเปลี่ยนรหัสผ่านเดิม</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">สิทธิ์การใช้งาน (Role) <span class="text-rose-500">*</span></label>
                    <select name="role" id="userRoleSelect" required
                        class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500 outline-none bg-white">
                        <option value="editor">Editor (เจ้าหน้าที่)</option>
                        <option value="manager">Manager (หัวหน้างาน)</option>
                        <option value="director">Director (ผู้อำนวยการ)</option>
                        <option value="admin">Admin (ผู้ดูแลระบบ)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">สถานะบัญชี <span class="text-rose-500">*</span></label>
                    <select name="status" id="userStatusSelect" required
                        class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500 outline-none bg-white">
                        <option value="active">Active (ใช้งานปกติ)</option>
                        <option value="inactive">Inactive (ระงับใช้งาน)</option>
                    </select>
                </div>
            </div>

            <!-- เปิดสิทธิ์ใช้งาน 2FA -->
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="google2fa_enabled" id="user2faCheckbox" value="1"
                        class="mt-0.5 w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <div>
                        <div class="text-sm font-semibold text-slate-800">เปิดสิทธิ์ใช้งาน 2FA (Google Authenticator)</div>
                        <div class="text-xs text-slate-500 mt-0.5">บังคับยืนยันรหัส OTP 6 หลักเมื่อเข้าสู่ระบบ (ระบบจะสร้าง Secret Key ให้ทันที)</div>
                    </div>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeUserModal()"
                    class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">ยกเลิก</button>
                <button type="submit"
                    class="px-4 py-2 text-sm font-medium text-white bg-moph-700 hover:bg-moph-800 rounded-xl transition">บันทึกข้อมูล</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const USERS_BASE_URL = "{{ url('/admin/users') }}";
    const CSRF_TOKEN     = "{{ csrf_token() }}";

    function filterUsers() {
        const keyword = document.getElementById('searchUser').value.toLowerCase();
        const roleFilter = document.getElementById('filterRole').value;
        const statusFilter = document.getElementById('filterStatus').value;

        document.querySelectorAll('#tableUsers tbody tr.user-row').forEach(row => {
            const matchText   = row.textContent.toLowerCase().includes(keyword);
            const matchRole   = !roleFilter || row.dataset.role === roleFilter;
            const matchStatus = !statusFilter || row.dataset.status === statusFilter;

            row.style.display = (matchText && matchRole && matchStatus) ? '' : 'none';
        });
    }

    function openUserModal(mode, data = null) {
        const form = document.getElementById('userForm');
        const methodInput = document.getElementById('userMethod');
        const title = document.getElementById('userModalTitle');
        const nameInput = document.getElementById('userNameInput');
        const emailInput = document.getElementById('userEmailInput');
        const passwordInput = document.getElementById('userPasswordInput');
        const passwordStar = document.getElementById('passwordRequiredStar');
        const passwordHint = document.getElementById('passwordHint');
        const roleSelect = document.getElementById('userRoleSelect');
        const statusSelect = document.getElementById('userStatusSelect');
        const twoFaCheckbox = document.getElementById('user2faCheckbox');

        if (mode === 'edit' && data) {
            title.textContent = 'แก้ไขข้อมูลผู้ใช้งานระบบ';
            form.action = `${USERS_BASE_URL}/${data.id}`;
            methodInput.value = 'PUT';
            nameInput.value = data.name;
            emailInput.value = data.email;
            roleSelect.value = data.role;
            statusSelect.value = data.status;
            twoFaCheckbox.checked = Boolean(data.google2fa_enabled);

            passwordInput.value = '';
            passwordInput.required = false;
            passwordStar.classList.add('hidden');
            passwordHint.classList.remove('hidden');
        } else {
            title.textContent = 'เพิ่มผู้ใช้งานระบบ';
            form.action = USERS_BASE_URL;
            methodInput.value = 'POST';
            nameInput.value = '';
            emailInput.value = '';
            roleSelect.value = 'editor';
            statusSelect.value = 'active';
            twoFaCheckbox.checked = false;

            passwordInput.value = '';
            passwordInput.required = true;
            passwordStar.classList.remove('hidden');
            passwordHint.classList.add('hidden');
        }

        document.getElementById('userModal').classList.remove('hidden');
    }

    function closeUserModal() {
        document.getElementById('userModal').classList.add('hidden');
    }

    function toggleUserStatus(userId, userName, currentStatus) {
        const actionText = currentStatus === 'active' ? 'ระงับการใช้งาน (Inactive)' : 'เปิดใช้งาน (Active)';
        Swal.fire({
            title: 'ยืนยันการเปลี่ยนสถานะ?',
            text: `คุณต้องการ${actionText} บัญชีของ "${userName}" ใช่หรือไม่?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: currentStatus === 'active' ? '#e11d48' : '#059669',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'ยืนยัน',
            cancelButtonText: 'ยกเลิก',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`${USERS_BASE_URL}/${userId}/toggle-status`, {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire({ icon: 'success', title: 'สำเร็จ', text: data.message, timer: 1600, showConfirmButton: false })
                            .then(() => window.location.reload());
                    } else {
                        Swal.fire('เกิดข้อผิดพลาด', data.message || 'ไม่สามารถเปลี่ยนสถานะได้', 'error');
                    }
                })
                .catch(() => Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error'));
            }
        });
    }

    function confirmReset2fa(userId, userName) {
        Swal.fire({
            title: 'รีเซ็ต Google Authenticator?',
            text: `ระบบจะยกเลิกการผูก 2FA เดิมของ "${userName}" เพื่อให้สามารถสแกน QR Code ใหม่ได้`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#0284c7',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'ยืนยันรีเซ็ต 2FA',
            cancelButtonText: 'ยกเลิก',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`${USERS_BASE_URL}/${userId}/reset-2fa`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire({ icon: 'success', title: 'สำเร็จ', text: data.message, timer: 1800, showConfirmButton: false })
                            .then(() => window.location.reload());
                    } else {
                        Swal.fire('เกิดข้อผิดพลาด', data.message || 'ไม่สามารถรีเซ็ต 2FA ได้', 'error');
                    }
                })
                .catch(() => Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error'));
            }
        });
    }

    // ==================== ACTION: ลบผู้ใช้งาน (เปลี่ยนเป็น Inactive + สุ่มรหัสผ่านใหม่) ====================
    function confirmDeleteUser(userId, userName) {
        Swal.fire({
            title: 'แน่ใจหรือไม่?',
            text: `ระบบจะระงับบัญชี "${userName}" (เปลี่ยนสถานะเป็น Inactive) และรีเซ็ตรหัสผ่านเป็นค่าสุ่มทันที ยืนยันหรือไม่?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'ยืนยัน',
            cancelButtonText: 'ยกเลิก',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`${USERS_BASE_URL}/${userId}`, {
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
                        Swal.fire({ icon: 'success', title: 'สำเร็จ', text: data.message, timer: 1800, showConfirmButton: false })
                            .then(() => window.location.reload());
                    } else {
                        Swal.fire('เกิดข้อผิดพลาด', data.message || 'ไม่สามารถดำเนินการได้', 'error');
                    }
                })
                .catch(() => Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error'));
            }
        });
    }
</script>
@endpush
