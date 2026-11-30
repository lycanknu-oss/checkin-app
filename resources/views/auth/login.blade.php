<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบสำหรับเจ้าหน้าที่ - ระบบลงเวลาปฏิบัติงาน รพ.พิบูลมังสาหาร</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700&family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="[https://cdn.jsdelivr.net/npm/sweetalert2@11](https://cdn.jsdelivr.net/npm/sweetalert2@11)"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Sarabun', 'sans-serif'],
                        heading: ['Prompt', 'sans-serif'],
                    },
                    colors: {
                        moph: {
                            600: '#059669',
                            700: '#047857',
                            800: '#065f46',
                            900: '#064e3b',
                        }
                    }
                }
            }
        }
    </script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Sarabun', sans-serif; }
        h1, h2, h3, .font-heading { font-family: 'Prompt', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-moph-900 via-moph-800 to-teal-900 flex items-center justify-center p-4 relative overflow-hidden">

    <!-- ลวดลายพื้นหลัง -->
    <div class="absolute inset-0 opacity-15 bg-cover bg-center pointer-events-none"
         style="background-image: url('https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=1920&q=80');">
    </div>

    <div class="relative w-full max-w-md">
        <!-- ปุ่มย้อนกลับหน้าหลัก -->
        <div class="mb-4">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-emerald-200 hover:text-white text-sm font-medium transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> กลับสู่หน้าหลัก Dashboard
            </a>
        </div>

        <!-- การ์ดเข้าสู่ระบบ -->
        <div class="bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden">
            <!-- ส่วนหัวการ์ด -->
            <div class="bg-gradient-to-r from-moph-800 to-moph-700 px-8 py-7 text-center text-white">
                <div class="w-16 h-16 bg-white/15 backdrop-blur-sm border border-white/25 rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-inner">
                    <i data-lucide="shield-check" class="w-9 h-9 text-emerald-300"></i>
                </div>
                <h1 class="text-xl font-bold tracking-tight">เข้าสู่ระบบสำหรับเจ้าหน้าที่</h1>
                <p class="text-xs text-emerald-100 mt-1">ระบบลงเวลาปฏิบัติงาน โรงพยาบาลพิบูลมังสาหาร</p>
            </div>

            <!-- ฟอร์มกรอกข้อมูล -->
            <div class="p-8">
                @if ($errors->any())
                    <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm flex items-start gap-2.5">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5"></i>
                        <div>{{ $errors->first() }}</div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
                    @csrf

                    <!-- อีเมลผู้ใช้งาน -->
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">อีเมลผู้ใช้งาน (Email)</label>
                        <div class="relative">
                            <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                                   placeholder="admin@pbh.go.th"
                                   class="w-full pl-10 pr-4 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-moph-600 focus:border-moph-600 focus:outline-none transition">
                            <i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                        </div>
                    </div>

                    <!-- รหัสผ่าน -->
                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">รหัสผ่าน (Password)</label>
                        <div class="relative">
                            <input type="password" name="password" id="password" required
                                   placeholder="••••••••"
                                   class="w-full pl-10 pr-10 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-moph-600 focus:border-moph-600 focus:outline-none transition">
                            <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                            <button type="button" id="togglePassword" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 focus:outline-none">
                                <i data-lucide="eye" id="eyeIcon" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>

                    <!-- จดจำการเข้าสู่ระบบ -->
                    <div class="flex items-center justify-between text-sm">
                        <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-moph-600 focus:ring-moph-600">
                            <span>จดจำการเข้าสู่ระบบ</span>
                        </label>
                    </div>

                    <!-- ปุ่มยืนยัน -->
                    <button type="submit"
                            class="w-full bg-moph-600 hover:bg-moph-700 text-white font-heading font-semibold py-3 rounded-xl shadow-md hover:shadow-lg transition flex items-center justify-center gap-2">
                        <i data-lucide="log-in" class="w-4 h-4"></i> เข้าสู่ระบบ
                    </button>
                </form>
            </div>

            <!-- ท้ายการ์ด -->
            <div class="bg-slate-50 px-8 py-4 border-t border-slate-100 text-center text-xs text-slate-500">
                งานเทคโนโลยีสารสนเทศและคอมพิวเตอร์ รพ.พิบูลมังสาหาร
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function () {
            lucide.createIcons();

            // สลับการแสดง/ซ่อนรหัสผ่าน
            $('#togglePassword').on('click', function () {
                const pwdInput = $('#password');
                const type = pwdInput.attr('type') === 'password' ? 'text' : 'password';
                pwdInput.attr('type', type);
            });
        });
    </script>
    <script>
        $(document).ready(function () {
        @if(session('swal_error'))
            Swal.fire({
                icon: 'error',
                title: 'เข้าสู่ระบบไม่สำเร็จ',
                text: "{{ session('swal_error') }}",
                confirmButtonColor: '#059669',
                confirmButtonText: 'ตกลง'
            });
        @endif
        });
    </script>
</body>
</html>
