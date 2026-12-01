<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%23047857'/%3E%3Cpath d='M26 16h12v10h10v12H38v10H26V38H16V26h10V16z' fill='%23ffffff'/%3E%3C/svg%3E">
    <title>เข้าสู่ระบบ - ระบบลงเวลาปฏิบัติงาน รพ.พิบูลมังสาหาร</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700&family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body { font-family: 'Sarabun', sans-serif; }
        h1, h2, .font-heading { font-family: 'Prompt', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-emerald-950 via-emerald-900 to-slate-900 flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white/95 backdrop-blur-md rounded-3xl shadow-2xl border border-white/20 overflow-hidden">
        <!-- Header Banner -->
        <div class="bg-gradient-to-r from-emerald-800 to-emerald-600 px-8 py-7 text-center text-white relative">
            <div class="w-14 h-14 mx-auto bg-white/15 border border-white/25 rounded-2xl flex items-center justify-center mb-3 shadow-inner">
                <i data-lucide="shield-check" class="w-8 h-8 text-emerald-100"></i>
            </div>
            <h1 class="font-heading text-xl font-bold tracking-wide">ระบบลงเวลาปฏิบัติงาน</h1>
            <p class="text-xs text-emerald-100 mt-1">โรงพยาบาลพิบูลมังสาหาร • สำหรับเจ้าหน้าที่</p>
        </div>

        <!-- ==================== โหมด 1: เข้าสู่ระบบขั้นตอนเดียวด้วย OTP (เมื่อมีค่าใน localStorage) ==================== -->
        <div id="quickOtpSection" class="hidden">
            <div class="bg-emerald-50/80 border-b border-emerald-100 px-8 py-3 flex items-center justify-center gap-2 text-xs font-semibold text-emerald-800">
                <i data-lucide="smartphone" class="w-4 h-4 text-emerald-600"></i>
                <span>ยืนยันตัวตนด่วนด้วย Google Authenticator (ขั้นตอนเดียว)</span>
            </div>

            <form method="POST" action="{{ route('login.otp-direct') }}" id="directOtpForm" class="p-8 space-y-5">
                @csrf
                <input type="hidden" name="email" id="quickOtpEmailInput">
                <input type="hidden" name="one_time_password" id="quickOtpHiddenInput">

                <!-- แสดงบัญชีที่จำไว้ -->
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center flex-shrink-0">
                            <i data-lucide="user-check" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <div id="quickOtpUserName" class="text-sm font-bold text-slate-800 truncate">-</div>
                            <div id="quickOtpUserEmail" class="text-xs font-mono text-slate-500 truncate">-</div>
                        </div>
                    </div>
                    <button type="button" onclick="switchToPasswordMode(true)" title="เปลี่ยนบัญชีผู้ใช้งาน"
                        class="text-xs text-slate-500 hover:text-rose-600 font-medium px-2.5 py-1.5 rounded-lg hover:bg-rose-50 transition flex-shrink-0">
                        เปลี่ยนบัญชี
                    </button>
                </div>

                <!-- ช่องกรอก OTP 6 หลัก -->
                <div>
                    <label class="block text-center text-sm font-semibold text-slate-700 mb-3">
                        กรอกรหัสตัวเลข 6 หลักจากแอป Google Authenticator
                    </label>
                    <div class="flex justify-center gap-2 sm:gap-2.5">
                        @for($i = 0; $i < 6; $i++)
                            <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                class="quick-otp-digit w-11 h-12 sm:w-12 sm:h-14 text-center text-xl font-bold font-mono text-slate-800 border-2 border-slate-300 rounded-xl focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/30 outline-none transition">
                        @endfor
                    </div>
                    @error('one_time_password')
                        <p class="mt-2 text-center text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" checked class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>จดจำการเข้าสู่ระบบ</span>
                    </label>
                    <button type="button" onclick="switchToPasswordMode(false)" class="text-emerald-700 hover:underline font-medium">
                        ใช้รหัสผ่านแทน
                    </button>
                </div>

                <button type="submit" id="btnSubmitDirectOtp"
                    class="w-full py-3 px-4 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm rounded-xl shadow-lg shadow-emerald-700/25 flex items-center justify-center gap-2 transition">
                    <i data-lucide="log-in" class="w-4 h-4"></i>
                    <span>ยืนยัน OTP และเข้าสู่ระบบ</span>
                </button>
            </form>
        </div>

        <!-- ==================== โหมด 2: เข้าสู่ระบบปกติด้วย Email + Password ==================== -->
        <div id="passwordLoginSection">
            <div class="bg-slate-50 border-b border-slate-100 px-8 py-3 flex items-center justify-center gap-3 text-xs font-medium">
                <span class="inline-flex items-center gap-1.5 text-emerald-700 font-semibold">
                    <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[11px]">1</span>
                    บัญชีผู้ใช้
                </span>
                <span class="w-8 h-px bg-slate-300"></span>
                <span class="inline-flex items-center gap-1.5 text-slate-400">
                    <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[11px]">2</span>
                    ยืนยัน 2FA
                </span>
            </div>

            <form method="POST" action="{{ route('login.submit') }}" id="loginForm" class="p-8 space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">อีเมลผู้ใช้งาน</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                            <i data-lucide="mail" class="w-4 h-4"></i>
                        </span>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required
                            class="w-full pl-10 pr-4 py-2.5 text-sm border {{ $errors->has('email') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }} rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition"
                            placeholder="example@pbh.go.th">
                    </div>
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">รหัสผ่าน</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                        </span>
                        <input type="password" id="password" name="password" required
                            class="w-full pl-10 pr-10 py-2.5 text-sm border {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }} rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition"
                            placeholder="••••••••">
                        <button type="button" onclick="togglePassword()" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                            <i data-lucide="eye" id="eyeIcon" class="w-4 h-4"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>จดจำการเข้าสู่ระบบ</span>
                    </label>
                    <a href="{{ url('/') }}" class="text-emerald-700 hover:underline font-medium">กลับหน้าหลัก</a>
                </div>

                <button type="submit" id="btnSubmitLogin"
                    class="w-full py-3 px-4 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm rounded-xl shadow-lg shadow-emerald-700/25 flex items-center justify-center gap-2 transition">
                    <span>ดำเนินการต่อ</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();

        const STORAGE_KEY = 'pbh_2fa_trusted_user';
        const quickSection = document.getElementById('quickOtpSection');
        const passwordSection = document.getElementById('passwordLoginSection');
        const quickDigits = document.querySelectorAll('.quick-otp-digit');
        const quickHiddenInput = document.getElementById('quickOtpHiddenInput');
        const directOtpForm = document.getElementById('directOtpForm');

        // หากเซิร์ฟเวอร์แจ้งให้ล้างค่า (เช่น บัญชีถูกปิด 2FA หรือถูกระงับ)
        @if(session('clear_2fa_device'))
            localStorage.removeItem(STORAGE_KEY);
        @endif

        // ตรวจสอบข้อมูลใน localStorage เมื่อโหลดหน้า Login
        function initLoginMode() {
            try {
                const savedRaw = localStorage.getItem(STORAGE_KEY);
                if (savedRaw) {
                    const savedUser = JSON.parse(savedRaw);
                    if (savedUser && savedUser.email) {
                        document.getElementById('quickOtpEmailInput').value = savedUser.email;
                        document.getElementById('quickOtpUserEmail').textContent = savedUser.email;
                        document.getElementById('quickOtpUserName').textContent = savedUser.name || savedUser.email;

                        passwordSection.classList.add('hidden');
                        quickSection.classList.remove('hidden');
                        if (quickDigits[0]) quickDigits[0].focus();
                        return;
                    }
                }
            } catch (e) {
                localStorage.removeItem(STORAGE_KEY);
            }

            // กรณีไม่มีค่าใน localStorage แสดงฟอร์มรหัสผ่านปกติ
            quickSection.classList.add('hidden');
            passwordSection.classList.remove('hidden');
            document.getElementById('email').focus();
        }

        // สลับกลับไปใช้รหัสผ่านปกติ (หรือล้างบัญชีที่จำไว้)
        function switchToPasswordMode(clearStorage) {
            if (clearStorage) {
                localStorage.removeItem(STORAGE_KEY);
            } else {
                const savedRaw = localStorage.getItem(STORAGE_KEY);
                if (savedRaw) {
                    const savedUser = JSON.parse(savedRaw);
                    if (savedUser?.email) document.getElementById('email').value = savedUser.email;
                }
            }
            quickSection.classList.add('hidden');
            passwordSection.classList.remove('hidden');
            document.getElementById('password').focus();
        }

        // จัดการช่องกรอก OTP 6 หลัก (พิมพ์เลื่อนอัตโนมัติ / Paste / ส่งฟอร์มอัตโนมัติ)
        function syncAndSubmitDirectOtp() {
            const code = Array.from(quickDigits).map(i => i.value).join('');
            quickHiddenInput.value = code;
            if (code.length === 6) {
                const btn = document.getElementById('btnSubmitDirectOtp');
                btn.disabled = true;
                btn.innerHTML = '<span>กำลังตรวจสอบ OTP...</span>';
                directOtpForm.submit();
            }
        }

        quickDigits.forEach((input, idx) => {
            input.addEventListener('input', (e) => {
                e.target.value = e.target.value.replace(/[^0-9]/g, '');
                if (e.target.value && idx < quickDigits.length - 1) quickDigits[idx + 1].focus();
                syncAndSubmitDirectOtp();
            });
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !e.target.value && idx > 0) quickDigits[idx - 1].focus();
            });
            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '').slice(0, 6);
                pasted.split('').forEach((ch, i) => { if (quickDigits[i]) quickDigits[i].value = ch; });
                quickDigits[Math.min(pasted.length, quickDigits.length - 1)].focus();
                syncAndSubmitDirectOtp();
            });
        });

        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        document.getElementById('loginForm').addEventListener('submit', function () {
            const btn = document.getElementById('btnSubmitLogin');
            btn.disabled = true;
            btn.innerHTML = '<span>กำลังตรวจสอบข้อมูล...</span>';
        });

        initLoginMode();

        @if(session('swal_error'))
            Swal.fire({ icon: 'error', title: 'เข้าสู่ระบบไม่สำเร็จ', text: "{{ session('swal_error') }}", confirmButtonColor: '#047857' });
        @endif

        @if(session('swal_success'))
            Swal.fire({ icon: 'success', title: 'สำเร็จ', text: "{{ session('swal_success') }}", timer: 2200, showConfirmButton: false });
        @endif
    </script>
</body>
</html>
