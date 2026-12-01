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

        <!-- Step Indicator -->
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

        <!-- Login Form -->
        <form method="POST" action="{{ route('login.submit') }}" id="loginForm" class="p-8 space-y-5">
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">อีเมลผู้ใช้งาน</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                        <i data-lucide="mail" class="w-4 h-4"></i>
                    </span>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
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

    <script>
        lucide.createIcons();

        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        document.getElementById('loginForm').addEventListener('submit', function () {
            const btn = document.getElementById('btnSubmitLogin');
            btn.disabled = true;
            btn.innerHTML = '<span>กำลังตรวจสอบข้อมูล...</span>';
        });

        @if(session('swal_error'))
            Swal.fire({ icon: 'error', title: 'เข้าสู่ระบบไม่สำเร็จ', text: "{{ session('swal_error') }}", confirmButtonColor: '#047857' });
        @endif

        @if(session('swal_success'))
            Swal.fire({ icon: 'success', title: 'สำเร็จ', text: "{{ session('swal_success') }}", timer: 2200, showConfirmButton: false });
        @endif
    </script>
</body>
</html>
