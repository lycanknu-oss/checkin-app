<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%23047857'/%3E%3Cpath d='M26 16h12v10h10v12H38v10H26V38H16V26h10V16z' fill='%23ffffff'/%3E%3C/svg%3E">
    <title>ลงทะเบียน 2FA ครั้งแรก - ระบบลงเวลาปฏิบัติงาน รพ.พิบูลมังสาหาร</title>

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

    <div class="w-full max-w-lg bg-white/95 backdrop-blur-md rounded-3xl shadow-2xl border border-white/20 overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-emerald-800 to-emerald-600 px-8 py-6 text-center text-white">
            <div class="w-12 h-12 mx-auto bg-white/15 border border-white/25 rounded-2xl flex items-center justify-center mb-2.5">
                <i data-lucide="qr-code" class="w-7 h-7 text-emerald-100"></i>
            </div>
            <h1 class="font-heading text-lg font-bold">ตั้งค่า Google Authenticator (ครั้งแรก)</h1>
            <p class="text-xs text-emerald-100 mt-1">บัญชี: {{ $user->email }}</p>
        </div>

        <!-- Step Indicator -->
        <div class="bg-slate-50 border-b border-slate-100 px-8 py-3 flex items-center justify-center gap-3 text-xs font-medium">
            <span class="inline-flex items-center gap-1.5 text-emerald-600">
                <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-[11px]">✓</span>
                บัญชีผู้ใช้
            </span>
            <span class="w-8 h-px bg-emerald-500"></span>
            <span class="inline-flex items-center gap-1.5 text-emerald-700 font-semibold">
                <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[11px]">2</span>
                ผูก 2FA & ยืนยัน OTP
            </span>
        </div>

        <div class="p-6 sm:p-8 space-y-5">
            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800 leading-relaxed">
                <strong>เข้าสู่ระบบครั้งแรก:</strong> กรุณาสแกน QR Code ด้านล่างด้วยแอป <strong>Google Authenticator</strong> บนมือถือ จากนั้นกรอกรหัสตัวเลข 6 หลักเพื่อเปิดใช้งาน (ครั้งถัดไปสามารถกรอกรหัส 6 หลักเข้าใช้งานได้ทันที)
            </div>

            <!-- QR Code & Secret Key -->
            <div class="flex flex-col items-center p-5 rounded-2xl bg-slate-50 border border-slate-200">
                <div class="bg-white p-3 rounded-2xl shadow-xs border border-slate-100 mb-3">
                    {!! $qrCodeInline !!}
                </div>
                <span class="text-[11px] text-slate-500 mb-1">หรือกรอก Secret Key ในแอปด้วยตนเอง:</span>
                <div class="inline-flex items-center gap-2 bg-white px-3 py-1 rounded-lg border border-slate-200">
                    <code id="regSecretKey" class="text-xs font-mono font-bold text-emerald-700 tracking-wider">{{ $secretKey }}</code>
                    <button type="button" onclick="copyRegSecret()" class="text-slate-400 hover:text-emerald-700" title="คัดลอก">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>

            <!-- Form ยืนยัน OTP 6 หลัก -->
            <form method="POST" action="{{ route('2fa.register.verify') }}" id="regOtpForm" class="space-y-4">
                @csrf
                <input type="hidden" name="one_time_password" id="regOtpHidden">

                <div>
                    <label class="block text-center text-sm font-semibold text-slate-700 mb-3">กรอกรหัส 6 หลักที่ปรากฏในแอป</label>
                    <div class="flex justify-center gap-2 sm:gap-3">
                        @for($i = 0; $i < 6; $i++)
                            <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                class="reg-otp-digit w-11 h-12 sm:w-12 sm:h-14 text-center text-xl font-bold font-mono text-slate-800 border-2 border-slate-300 rounded-xl focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/30 outline-none transition"
                                {{ $i === 0 ? 'autofocus' : '' }}>
                        @endfor
                    </div>
                    @error('one_time_password')
                        <p class="mt-2 text-center text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" id="btnRegSubmit"
                    class="w-full py-3 px-4 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm rounded-xl shadow-lg shadow-emerald-700/25 flex items-center justify-center gap-2 transition">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                    <span>ยืนยันการผูก 2FA และเข้าสู่ระบบ</span>
                </button>

                <div class="text-center">
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1 text-xs text-slate-500 hover:text-emerald-700 font-medium">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        <span>ยกเลิกและกลับหน้าเข้าสู่ระบบ</span>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();

        const digits = document.querySelectorAll('.reg-otp-digit');
        const hiddenInput = document.getElementById('regOtpHidden');
        const form = document.getElementById('regOtpForm');

        function syncAndSubmit() {
            const code = Array.from(digits).map(i => i.value).join('');
            hiddenInput.value = code;
            if (code.length === 6) {
                document.getElementById('btnRegSubmit').disabled = true;
                document.getElementById('btnRegSubmit').innerHTML = '<span>กำลังยืนยัน...</span>';
                form.submit();
            }
        }

        digits.forEach((input, idx) => {
            input.addEventListener('input', (e) => {
                e.target.value = e.target.value.replace(/[^0-9]/g, '');
                if (e.target.value && idx < digits.length - 1) digits[idx + 1].focus();
                syncAndSubmit();
            });
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !e.target.value && idx > 0) digits[idx - 1].focus();
            });
            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '').slice(0, 6);
                pasted.split('').forEach((ch, i) => { if (digits[i]) digits[i].value = ch; });
                digits[Math.min(pasted.length, digits.length - 1)].focus();
                syncAndSubmit();
            });
        });

        function copyRegSecret() {
            const key = document.getElementById('regSecretKey').textContent.trim();
            navigator.clipboard.writeText(key).then(() => {
                Swal.fire({ icon: 'success', title: 'คัดลอก Secret Key แล้ว', text: key, timer: 1400, showConfirmButton: false });
            });
        }

        @if(session('swal_error'))
            Swal.fire({ icon: 'error', title: 'ยืนยันไม่สำเร็จ', text: "{{ session('swal_error') }}", confirmButtonColor: '#047857' });
        @endif
    </script>
</body>
</html>
