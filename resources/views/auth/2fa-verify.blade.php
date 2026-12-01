<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%23047857'/%3E%3Cpath d='M26 16h12v10h10v12H38v10H26V38H16V26h10V16z' fill='%23ffffff'/%3E%3C/svg%3E">
    <title>ยืนยันตัวตน 2FA - ระบบลงเวลาปฏิบัติงาน รพ.พิบูลมังสาหาร</title>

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
        <!-- Header -->
        <div class="bg-gradient-to-r from-emerald-800 to-emerald-600 px-8 py-7 text-center text-white">
            <div class="w-14 h-14 mx-auto bg-white/15 border border-white/25 rounded-2xl flex items-center justify-center mb-3">
                <i data-lucide="smartphone" class="w-8 h-8 text-emerald-100"></i>
            </div>
            <h1 class="font-heading text-xl font-bold">ยืนยันตัวตนสองชั้น (2FA)</h1>
            <p class="text-xs text-emerald-100 mt-1">กรอกรหัส 6 หลักจากแอป Google Authenticator</p>
        </div>

        <!-- Step Indicator (Step 2 Active) -->
        <div class="bg-slate-50 border-b border-slate-100 px-8 py-3 flex items-center justify-center gap-3 text-xs font-medium">
            <span class="inline-flex items-center gap-1.5 text-emerald-600">
                <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-[11px]">✓</span>
                บัญชีผู้ใช้
            </span>
            <span class="w-8 h-px bg-emerald-500"></span>
            <span class="inline-flex items-center gap-1.5 text-emerald-700 font-semibold">
                <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[11px]">2</span>
                ยืนยัน 2FA
            </span>
        </div>

        <!-- OTP Form -->
        <form method="POST" action="{{ route('2fa.verify') }}" id="otpForm" class="p-8 space-y-6">
            @csrf
            <input type="hidden" name="one_time_password" id="otpHiddenInput">

            <div>
                <label class="block text-center text-sm font-medium text-slate-600 mb-4">
                    เปิดแอป <strong class="text-slate-800">Google Authenticator</strong> บนมือถือ<br>แล้วกรอกรหัสตัวเลข 6 หลักที่ปรากฏ
                </label>

                <!-- 6-Digit OTP Boxes -->
                <div class="flex justify-center gap-2 sm:gap-3" id="otpInputs">
                    @for($i = 0; $i < 6; $i++)
                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                            class="otp-digit w-11 h-13 sm:w-12 sm:h-14 text-center text-xl font-bold font-mono text-slate-800 border-2 border-slate-300 rounded-xl focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/30 outline-none transition"
                            {{ $i === 0 ? 'autofocus' : '' }}>
                    @endfor
                </div>

                @error('one_time_password')
                    <p class="mt-3 text-center text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" id="btnVerifyOtp"
                class="w-full py-3 px-4 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm rounded-xl shadow-lg shadow-emerald-700/25 flex items-center justify-center gap-2 transition">
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                <span>ยืนยันรหัสและเข้าสู่ระบบ</span>
            </button>

            <div class="text-center pt-1">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1 text-xs text-slate-500 hover:text-emerald-700 font-medium transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>กลับไปหน้าเข้าสู่ระบบ</span>
                </a>
            </div>
        </form>
    </div>

    <script>
        lucide.createIcons();

        const digits = document.querySelectorAll('.otp-digit');
        const hiddenInput = document.getElementById('otpHiddenInput');
        const otpForm = document.getElementById('otpForm');

        function syncAndSubmitIfComplete() {
            const code = Array.from(digits).map(input => input.value).join('');
            hiddenInput.value = code;
            if (code.length === 6) {
                document.getElementById('btnVerifyOtp').disabled = true;
                document.getElementById('btnVerifyOtp').innerHTML = '<span>กำลังตรวจสอบรหัส...</span>';
                otpForm.submit();
            }
        }

        digits.forEach((input, index) => {
            // พิมพ์ตัวเลขแล้วเลื่อนไปช่องถัดไปอัตโนมัติ
            input.addEventListener('input', (e) => {
                e.target.value = e.target.value.replace(/[^0-9]/g, '');
                if (e.target.value && index < digits.length - 1) {
                    digits[index + 1].focus();
                }
                syncAndSubmitIfComplete();
            });

            // กด Backspace แล้วย้อนกลับช่องก่อนหน้า
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !e.target.value && index > 0) {
                    digits[index - 1].focus();
                }
            });

            // รองรับการ Paste รหัส 6 หลักทีเดียว
            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '').slice(0, 6);
                pasted.split('').forEach((char, i) => {
                    if (digits[i]) digits[i].value = char;
                });
                const nextFocus = Math.min(pasted.length, digits.length - 1);
                digits[nextFocus].focus();
                syncAndSubmitIfComplete();
            });
        });

        otpForm.addEventListener('submit', function (e) {
            const code = Array.from(digits).map(input => input.value).join('');
            hiddenInput.value = code;
            if (code.length !== 6) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'กรุณากรอกรหัสให้ครบ', text: 'กรุณากรอกรหัสยืนยันตัวเลข 6 หลัก', confirmButtonColor: '#047857' });
            }
        });

        @if(session('swal_error'))
            Swal.fire({ icon: 'error', title: 'ยืนยันตัวตนไม่สำเร็จ', text: "{{ session('swal_error') }}", confirmButtonColor: '#047857' });
        @endif
    </script>
</body>
</html>
