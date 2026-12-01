<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Favicon (SVG ไอคอนโรงพยาบาลโทนสีเขียว) -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%23047857'/%3E%3Cpath d='M26 16h12v10h10v12H38v10H26V38H16V26h10V16z' fill='%23ffffff'/%3E%3C/svg%3E">
    <title>@yield('title', 'ระบบจัดการสำหรับเจ้าหน้าที่ - รพ.พิบูลมังสาหาร')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700&family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- TailwindCSS, jQuery, SweetAlert2, Lucide Icons -->
    <script src="https://cdn.tailwindcss.com"></script>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body { font-family: 'Sarabun', sans-serif; background-color: #f8fafc; }
        h1, h2, h3, .font-heading { font-family: 'Prompt', sans-serif; }
    </style>
    @stack('styles')
</head>
<body class="flex min-h-screen text-slate-800">

    <!-- ==================== SIDEBAR (เมนูด้านซ้าย) ==================== -->
    <aside id="adminSidebar" class="w-64 bg-moph-900 text-white flex-shrink-0 hidden md:flex flex-col justify-between shadow-xl z-40">
        <div class="flex-1 overflow-y-auto">
            <!-- โลโก้หน่วยงาน -->
            <div class="h-16 flex items-center gap-3 px-5 bg-moph-900 border-b border-moph-800 sticky top-0 z-10">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center text-emerald-300">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="font-heading font-bold text-sm leading-tight">ระบบเจ้าหน้าที่ (Admin)</div>
                    <div class="text-[11px] text-emerald-300">รพ.พิบูลมังสาหาร</div>
                </div>
            </div>

            <!-- รายการเมนู -->
            <nav class="p-4 space-y-5 text-sm">

                <!-- main-menu: แดชบอร์ด -->
                <div>
                    <a href="{{ route('admin.dashboard') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-moph-700 text-white shadow' : 'text-emerald-100 hover:bg-moph-800' }}">
                        <i data-lucide="layout-dashboard" class="w-4 h-4 text-emerald-300"></i>
                        <span>แดชบอร์ด</span>
                    </a>
                </div>

                <!-- group-1: จัดการข้อมูลบุคลากร -->
                <div class="space-y-1">
                    <div class="px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-emerald-400/80">
                        จัดการข้อมูลบุคลากร
                    </div>

                    <a href="{{ route('admin.personnel.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('admin.personnel.*') ? 'bg-moph-700 text-white shadow' : 'text-emerald-100 hover:bg-moph-800' }}">
                        <i data-lucide="users" class="w-4 h-4 text-emerald-300"></i>
                        <span>ข้อมูลบุคลากร</span>
                    </a>

                    <a href="{{ route('admin.leaves.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('admin.leaves.*') ? 'bg-moph-700 text-white shadow' : 'text-emerald-100 hover:bg-moph-800' }}">
                        <i data-lucide="calendar-off" class="w-4 h-4 text-emerald-300"></i>
                        <span>ข้อมูลวันลาหยุด</span>
                    </a>

                    <a href="{{ route('admin.attendance.report') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('admin.attendance.*') ? 'bg-moph-700 text-white shadow' : 'text-emerald-100 hover:bg-moph-800' }}">
                        <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-300"></i>
                        <span>รายงานเวลาปฏิบัติงาน</span>
                    </a>
                </div>

                <!-- group-2: จัดการข้อมูลระบบ -->
                <div class="space-y-1">
                    <div class="px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-emerald-400/80">
                        จัดการข้อมูลระบบ
                    </div>

                    <!-- sidebar-group: ทะเบียนบุคลากร -->
                    @php
                        $isRegistryActive = request()->routeIs('admin.hik_users.*') || request()->routeIs('employees.*');
                    @endphp
                    <div class="space-y-1">
                        <button type="button" data-submenu-target="#submenu-registry"
                            class="submenu-toggle w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl font-medium transition {{ $isRegistryActive ? 'bg-moph-800 text-white' : 'text-emerald-100 hover:bg-moph-800' }}">
                            <div class="flex items-center gap-3">
                                <i data-lucide="contact" class="w-4 h-4 text-emerald-300"></i>
                                <span>ทะเบียนบุคลากร</span>
                            </div>
                            <i data-lucide="chevron-down" class="submenu-icon w-4 h-4 text-emerald-300 transition-transform duration-200 {{ $isRegistryActive ? 'rotate-180' : '' }}"></i>
                        </button>

                        <div id="submenu-registry" class="{{ $isRegistryActive ? '' : 'hidden' }} pl-8 pr-2 space-y-1">
                            <a href="{{ route('admin.personnel.index') }}"
                               class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium transition {{ request()->routeIs('employees.*') ? 'bg-moph-700 text-white shadow-sm' : 'text-emerald-200/90 hover:text-white hover:bg-moph-800/70' }}">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                <span>ข้อมูลเจ้าหน้าที่</span>
                            </a>
                            <a href="{{ route('admin.hik_users.index') }}"
                               class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.hik_users.*') ? 'bg-moph-700 text-white shadow-sm' : 'text-emerald-200/90 hover:text-white hover:bg-moph-800/70' }}">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                <span>ข้อมูลผู้ลงทะเบียน</span>
                            </a>
                        </div>
                    </div>

                    <!-- sidebar-group: ข้อมูลพื้นฐาน -->
                    @php
                        $isOrgUnitActive = request()->routeIs('admin.organization.index')
                            || request()->routeIs('admin.organization.workgroup.*')
                            || request()->routeIs('admin.organization.department.*');
                        $isPositionActive = request()->routeIs('admin.organization.position.*');
                        $isMasterActive = $isOrgUnitActive || $isPositionActive;
                    @endphp
                    <div class="space-y-1">
                        <button type="button" data-submenu-target="#submenu-master"
                            class="submenu-toggle w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl font-medium transition {{ $isMasterActive ? 'bg-moph-800 text-white' : 'text-emerald-100 hover:bg-moph-800' }}">
                            <div class="flex items-center gap-3">
                                <i data-lucide="database" class="w-4 h-4 text-emerald-300"></i>
                                <span>ข้อมูลพื้นฐาน</span>
                            </div>
                            <i data-lucide="chevron-down" class="submenu-icon w-4 h-4 text-emerald-300 transition-transform duration-200 {{ $isMasterActive ? 'rotate-180' : '' }}"></i>
                        </button>

                        <div id="submenu-master" class="{{ $isMasterActive ? '' : 'hidden' }} pl-8 pr-2 space-y-1">
                            <a href="{{ route('admin.organization.index') }}"
                               class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium transition {{ $isOrgUnitActive ? 'bg-moph-700 text-white shadow-sm' : 'text-emerald-200/90 hover:text-white hover:bg-moph-800/70' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isOrgUnitActive ? 'bg-white' : 'bg-emerald-400' }}"></span>
                                <span>ข้อมูลกลุ่มงาน/หน่วยงาน</span>
                            </a>
                            <a href="{{ route('admin.organization.position.index') }}"
                               class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium transition {{ $isPositionActive ? 'bg-moph-700 text-white shadow-sm' : 'text-emerald-200/90 hover:text-white hover:bg-moph-800/70' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isPositionActive ? 'bg-white' : 'bg-emerald-400' }}"></span>
                                <span>ข้อมูลตำแหน่ง</span>
                            </a>
                        </div>
                    </div>

                    <!-- sidebar-group: จัดการผู้ใช้งานระบบ -->
                    @php
                        $isUserMenuActive = request()->routeIs('admin.users.*')
                            || request()->routeIs('admin.user-logs.*')
                            || request()->routeIs('admin.2fa.*');
                    @endphp
                    <div class="space-y-1">
                        <button type="button" data-submenu-target="#submenu-users"
                            class="submenu-toggle w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl font-medium transition {{ $isUserMenuActive ? 'bg-moph-800 text-white' : 'text-emerald-100 hover:bg-moph-800' }}">
                            <div class="flex items-center gap-3">
                                <i data-lucide="user-cog" class="w-4 h-4 text-emerald-300"></i>
                                <span>จัดการผู้ใช้งานระบบ</span>
                            </div>
                            <i data-lucide="chevron-down" class="submenu-icon w-4 h-4 text-emerald-300 transition-transform duration-200 {{ $isUserMenuActive ? 'rotate-180' : '' }}"></i>
                        </button>

                        <div id="submenu-users" class="{{ $isUserMenuActive ? '' : 'hidden' }} pl-8 pr-2 space-y-1">
                            @if(session('permiss.role') === 'admin')
                                <a href="{{ route('admin.users.index') }}"
                                class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-moph-700 text-white shadow-sm' : 'text-emerald-200/90 hover:text-white hover:bg-moph-800/70' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.users.*') ? 'bg-white' : 'bg-emerald-400' }}"></span>
                                    <span>จัดการผู้ใช้งานระบบ</span>
                                </a>

                                <a href="{{ route('admin.user-logs.index') }}"
                                class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.user-logs.*') ? 'bg-moph-700 text-white shadow-sm' : 'text-emerald-200/90 hover:text-white hover:bg-moph-800/70' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.user-logs.*') ? 'bg-white' : 'bg-emerald-400' }}"></span>
                                    <span>รายการเข้าใช้งานระบบ</span>
                                </a>
                            @endif

                            <a href="{{ route('admin.2fa.setup') }}"
                            class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.2fa.*') ? 'bg-moph-700 text-white shadow-sm' : 'text-emerald-200/90 hover:text-white hover:bg-moph-800/70' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.2fa.*') ? 'bg-white' : 'bg-emerald-400' }}"></span>
                                <span>ตั้งค่า 2FA verify</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- group-3: ตั้งค่าขั้นสูง -->
                <div class="space-y-1">
                    <div class="px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-emerald-400/80">
                        ตั้งค่าขั้นสูง
                    </div>

                    <a href="#" onclick="showComingSoon('ตั้งค่ากลุ่มเจ้าหน้าที่')"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-emerald-100 hover:bg-moph-800 transition">
                        <i data-lucide="users-round" class="w-4 h-4 text-emerald-300"></i>
                        <span>ตั้งค่ากลุ่มเจ้าหน้าที่</span>
                    </a>

                    <a href="#" onclick="showComingSoon('ตั้งค่าการลงปฏิบัติงาน')"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-emerald-100 hover:bg-moph-800 transition">
                        <i data-lucide="clock" class="w-4 h-4 text-emerald-300"></i>
                        <span>ตั้งค่าการลงปฏิบัติงาน</span>
                    </a>

                    <a href="#" onclick="showComingSoon('ตั้งค่าอุปกรณ์')"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-emerald-100 hover:bg-moph-800 transition">
                        <i data-lucide="fingerprint" class="w-4 h-4 text-emerald-300"></i>
                        <span>ตั้งค่าอุปกรณ์</span>
                    </a>
                </div>

                <!-- line-hr & ออกจากระบบ -->
                <!-- line-hr & ออกจากระบบ -->
                <div class="pt-3 border-t border-moph-800 space-y-1">
                    <a href="{{ url('/') }}" target="_blank"
                       class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl font-medium text-emerald-200 hover:bg-moph-800 hover:text-white transition">
                        <div class="flex items-center gap-3">
                            <i data-lucide="globe" class="w-4 h-4 text-emerald-400"></i>
                            <span>ไปหน้าเว็บไซต์หลัก</span>
                        </div>
                        <i data-lucide="external-link" class="w-3.5 h-3.5 text-emerald-400/70"></i>
                    </a>

                    <button type="button"
                            onclick="$('#btnLogoutConfirm').click()"
                            class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-rose-300 hover:bg-rose-600/20 hover:text-rose-200 transition">
                        <i data-lucide="log-out" class="w-4 h-4 text-rose-400"></i>
                        <span>ออกจากระบบ</span>
                    </button>
                </div>

            </nav>
        </div>

        <!-- ส่วนล่าง Sidebar -->
        <div class="p-4 border-t border-moph-800 bg-moph-900/60">
            <div class="text-xs text-emerald-300/80">ผู้ใช้งานปัจจุบัน</div>
            <div class="font-semibold text-sm text-white truncate mt-0.5">{{ Auth::user()->name }}</div>
            <div class="text-xs text-emerald-400 truncate">{{ Auth::user()->email }}</div>
        </div>
    </aside>

    <!-- ==================== MAIN WRAPPER ==================== -->
    <div class="flex-1 flex flex-col min-w-0">

        <!-- Topbar -->
        <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-30 shadow-sm">
            <div class="flex items-center gap-3">
                <!-- ปุ่มเปิด Sidebar บนมือถือ -->
                <button type="button" id="mobileMenuBtn" class="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <h1 class="text-base sm:text-lg font-bold text-slate-800">@yield('page_title', 'แผงควบคุมสำหรับเจ้าหน้าที่')</h1>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ url('/') }}" target="_blank"
                   class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-slate-600 hover:text-moph-700 bg-slate-100 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-200 px-3 py-1.5 rounded-lg transition">
                    <i data-lucide="home" class="w-4 h-4 text-moph-600"></i>
                    <span class="hidden sm:inline">หน้าเว็บไซต์หลัก</span>
                </a>

                <span class="hidden md:inline-flex items-center gap-1.5 text-xs bg-emerald-50 text-moph-700 border border-emerald-200 px-3 py-1.5 rounded-full font-medium">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    {{ Auth::user()->name }}
                </span>

                <form id="logoutForm" method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="button" id="btnLogoutConfirm"
                            class="inline-flex items-center gap-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-medium px-3.5 py-1.5 rounded-lg shadow-sm transition">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                        <span>ออกจากระบบ</span>
                    </button>
                </form>
            </div>
        </header>

        <!-- Content Area -->
        <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-slate-200 py-3.5 px-6 text-xs text-slate-500 flex flex-col sm:flex-row justify-between items-center">
            <span>ระบบลงเวลาปฏิบัติงาน โรงพยาบาลพิบูลมังสาหาร (Admin Panel)</span>
            <span>งานเทคโนโลยีสารสนเทศและคอมพิวเตอร์</span>
        </footer>
    </div>

    <script>
        // ฟังก์ชันแจ้งเตือนเมนูที่กำลังพัฒนา
        function showComingSoon(title) {
            Swal.fire({
                icon: 'info',
                title: title,
                text: 'โมดูลนี้พร้อมสำหรับการพัฒนาในขั้นตอนถัดไป',
                confirmButtonColor: '#059669',
                confirmButtonText: 'รับทราบ'
            });
        }

        $(document).ready(function () {
            lucide.createIcons();

            // เปิด/ปิด Submenu ใน Sidebar
            $('.submenu-toggle').on('click', function () {
                const target = $(this).data('submenu-target');
                $(target).slideToggle(180);
                $(this).find('.submenu-icon').toggleClass('rotate-180');
            });

            // เปิด/ปิด Sidebar บนหน้าจอมือถือ
            $('#mobileMenuBtn').on('click', function () {
                $('#adminSidebar').toggleClass('hidden fixed inset-y-0 left-0');
            });

            // ยืนยันการออกจากระบบด้วย SweetAlert2
            $('#btnLogoutConfirm').on('click', function () {
                Swal.fire({
                    title: 'ยืนยันการออกจากระบบ?',
                    text: 'คุณต้องการออกจากระบบจัดการสำหรับเจ้าหน้าที่ใช่หรือไม่',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'ใช่, ออกจากระบบ',
                    cancelButtonText: 'ยกเลิก'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#logoutForm').submit();
                    }
                });
            });

            // แจ้งเตือนอัตโนมัติจาก Session (Success / Error / Warning)
            @if(session('swal_success'))
                Swal.fire({
                    icon: 'success',
                    title: 'สำเร็จ',
                    text: "{{ session('swal_success') }}",
                    timer: 2500,
                    showConfirmButton: false
                });
            @endif

            @if(session('swal_error'))
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: "{{ session('swal_error') }}",
                    confirmButtonColor: '#059669',
                    confirmButtonText: 'ตกลง'
                });
            @endif
        });
    </script>
    <script>
    (function () {
        const IDLE_LIMIT_MS     = 30 * 60 * 1000; // 30 นาที (1,800,000 ms)
        const WARNING_BEFORE_MS = 60 * 1000;      // แจ้งเตือนล่วงหน้า 1 นาที (60 วินาที)
        const PING_URL          = "{{ route('session.ping') }}";
        const LOGIN_URL         = "{{ route('login') }}";
        const CSRF_TOKEN        = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || "{{ csrf_token() }}";

        let warningTimer      = null;
        let logoutTimer       = null;
        let countdownInterval = null;
        let isWarningOpen     = false;

        function triggerAutoLogout() {
            clearInterval(countdownInterval);
            const logoutForm = document.getElementById('logoutForm');
            if (logoutForm) {
                logoutForm.submit();
            } else {
                window.location.href = LOGIN_URL;
            }
        }

        async function extendServerSession() {
            try {
                const response = await fetch(PING_URL, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });

                // หาก Session ฝั่ง Server หมดอายุหรือ Token เปลี่ยนแล้ว (401 / 419) ให้พาไปหน้า Login ทันที
                if (response.status === 401 || response.status === 419) {
                    window.location.href = LOGIN_URL;
                    return false;
                }

                return response.ok;
            } catch (error) {
                console.error('Session ping failed:', error);
                return false;
            }
        }

        function showTimeoutWarning() {
            isWarningOpen = true;
            let secondsLeft = 60;

            Swal.fire({
                icon: 'warning',
                title: 'ใกล้หมดเวลาการใช้งาน',
                html: 'คุณไม่ได้ใช้งานระบบติดต่อกัน 29 นาที<br>ระบบจะออกจากระบบอัตโนมัติใน <strong id="swalCountdown" class="text-rose-600 text-lg">60</strong> วินาที',
                confirmButtonText: 'ใช้งานระบบต่อ',
                confirmButtonColor: '#047857',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showLoaderOnConfirm: true,
                preConfirm: async () => {
                    const ok = await extendServerSession();
                    if (!ok) {
                        Swal.showValidationMessage('ไม่สามารถต่ออายุเซสชันได้ กรุณาเข้าสู่ระบบใหม่');
                    }
                    return ok;
                },
                didOpen: () => {
                    const counterEl = document.getElementById('swalCountdown');
                    countdownInterval = setInterval(() => {
                        secondsLeft--;
                        if (counterEl) counterEl.textContent = secondsLeft;
                        if (secondsLeft <= 0) {
                            clearInterval(countdownInterval);
                        }
                    }, 1000);
                }
            }).then((result) => {
                clearInterval(countdownInterval);
                isWarningOpen = false;
                if (result.isConfirmed) {
                    resetIdleTimers();
                }
            });
        }

        function resetIdleTimers() {
            if (isWarningOpen) return;

            clearTimeout(warningTimer);
            clearTimeout(logoutTimer);

            warningTimer = setTimeout(showTimeoutWarning, IDLE_LIMIT_MS - WARNING_BEFORE_MS);
            logoutTimer  = setTimeout(triggerAutoLogout, IDLE_LIMIT_MS);
        }

        // รีเซ็ตตัวจับเวลาเมื่อมีการเคลื่อนไหวบนหน้าจอ
        ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach((evt) => {
            document.addEventListener(evt, resetIdleTimers, { passive: true });
        });

        resetIdleTimers();
    })();
    </script>
    @if(session('save_2fa_device'))
    <script>
        localStorage.setItem('pbh_2fa_trusted_user', @json(session('save_2fa_device')));
    </script>
    @endif
    @stack('scripts')
</body>
</html>
