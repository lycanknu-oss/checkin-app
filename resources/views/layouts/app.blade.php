<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Favicon (SVG ไอคอนโรงพยาบาลโทนสีเขียว) -->
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%23047857'/%3E%3Cpath d='M26 16h12v10h10v12H38v10H26V38H16V26h10V16z' fill='%23ffffff'/%3E%3C/svg%3E">
    <title>@yield('title', 'ระบบลงเวลาปฏิบัติงาน รพ.พิบูลมังสาหาร')</title>

    <!-- Google Fonts: Sarabun & Prompt -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700&family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- TailwindCSS CDN -->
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
                            50: '#ecfdf5',
                            100: '#d1fae5',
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

    <!-- jQuery & Chart.js & Lucide Icons -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body { font-family: 'Sarabun', sans-serif; background-color: #f1f5f9; }
        h1, h2, h3, .font-heading { font-family: 'Prompt', sans-serif; }
    </style>
    @stack('styles')
</head>
<body class="flex flex-col min-h-screen text-slate-800">

    <!-- ==================== NAVBAR ==================== -->
    <nav class="bg-moph-800 text-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-4">
                <!-- เมนูซ้าย -->
                <div class="flex items-center space-x-1 sm:space-x-4">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-heading font-semibold text-base sm:text-lg px-2 py-1 rounded-lg hover:bg-moph-700 transition">
                        <i data-lucide="hospital" class="w-6 h-6 text-emerald-300"></i>
                        <span class="hidden md:inline">PBH Check-In</span>
                    </a>

                    <a href="{{ route('dashboard') }}"
                       class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-moph-900 text-emerald-300 shadow-inner' : 'hover:bg-moph-700 text-white' }}">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="layout-dashboard" class="w-4 h-4"></i> หน้าหลัก
                        </span>
                    </a>

                    <a href="{{ route('employees.index') }}"
                       class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('employees.*') ? 'bg-moph-900 text-emerald-300' : 'hover:bg-moph-700 text-white' }}">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="users" class="w-4 h-4"></i> ฐานข้อมูลบุคลากร
                        </span>
                    </a>
                </div>

                <!-- ขวา: Searchbox + สำหรับเจ้าหน้าที่ -->
                <div class="flex items-center gap-3 flex-1 justify-end max-w-md">
                    <!-- Searchbox พร้อม Live Dropdown -->
                    <div class="relative w-full max-w-xs">
                        <div class="relative">
                            <input type="text" id="globalSearchInput" autocomplete="off"
                                   placeholder="ค้นหาชื่อ, สกุล, รหัสสแกน, งาน..."
                                   class="w-full pl-9 pr-4 py-1.5 rounded-full text-sm bg-moph-900/80 border border-moph-600 text-white placeholder-emerald-200/70 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:bg-white focus:text-slate-800 transition">
                            <i data-lucide="search" class="w-4 h-4 text-emerald-300 absolute left-3 top-2 pointer-events-none"></i>
                        </div>
                        <!-- กล่องแสดงผลการค้นหา -->
                        <div id="searchResultsDropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-xl shadow-xl border border-slate-200 text-slate-800 overflow-hidden z-50">
                            <div id="searchResultsContent" class="max-h-80 overflow-y-auto divide-y divide-slate-100"></div>
                        </div>
                    </div>

                    <!-- ปุ่มสำหรับเจ้าหน้าที่ -->
                    @auth
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="hidden md:inline-flex items-center gap-1.5 bg-moph-900/90 border border-moph-600 text-emerald-200 text-xs px-3 py-1.5 rounded-full">
                                <i data-lucide="user-cog" class="w-3.5 h-3.5 text-emerald-400"></i>
                                {{ Auth::user()->name }}
                            </span>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1 bg-rose-600 hover:bg-rose-700 text-white font-medium text-xs sm:text-sm px-3 py-1.5 rounded-full shadow transition">
                                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                                    <span class="hidden sm:inline">ออกจากระบบ</span>
                                </button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('login') }}"
                        class="shrink-0 inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-slate-900 font-semibold text-sm px-3.5 py-1.5 rounded-full shadow transition">
                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                            <span class="hidden sm:inline">สำหรับเจ้าหน้าที่</span>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- ==================== HEADER & BANNER ==================== -->
    <header class="relative bg-gradient-to-r from-moph-900 via-moph-800 to-teal-800 text-white overflow-hidden shadow">
        <!-- ภาพพื้นหลัง Banner (สามารถเปลี่ยน URL รูปภาพอาคารโรงพยาบาลจริงได้ใน public/images/banner.jpg) -->
        <div class="absolute inset-0 opacity-20 bg-cover bg-center"
             style="background-image: url('https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=1920&q=80');">
        </div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-xs font-medium mb-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    ระบบสารสนเทศทรัพยากรบุคคลและบันทึกเวลาปฏิบัติงาน
                </div>
                <h1 class="text-2xl sm:text-3xl md:text-4xl font-bold tracking-tight text-white drop-shadow">
                    ระบบลงเวลาปฏิบัติงาน รพ.พิบูลมังสาหาร
                </h1>
                <p class="text-emerald-100 text-sm sm:text-base mt-1">
                    Phibun Mangsahan Hospital Time Attendance & Personnel Information System
                </p>
            </div>

            <!-- แสดงวันที่และเวลาปัจจุบันแบบ Real-time -->
            <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-xl px-4 py-3 text-right shrink-0">
                <div id="liveDate" class="text-xs text-emerald-200 font-medium">กำลังโหลดวันที่...</div>
                <div id="liveClock" class="text-2xl font-heading font-bold text-white tracking-wider">00:00:00</div>
            </div>
        </div>
    </header>

    <!-- ==================== MAIN CONTENT ==================== -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

    <!-- ==================== FOOTER & SITEMAP ==================== -->
    <footer class="bg-slate-900 text-slate-300 border-t border-slate-800 mt-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- คอลัมน์ 1: ชื่อเว็บไซต์และหน่วยงาน -->
                <div>
                    <div class="flex items-center gap-2 text-white font-heading font-bold text-lg mb-2">
                        <i data-lucide="hospital" class="w-6 h-6 text-emerald-400"></i>
                        <span>ระบบลงเวลาปฏิบัติงาน รพ.พิบูลมังสาหาร</span>
                    </div>
                    <p class="text-sm text-slate-400 leading-relaxed">
                        โรงพยาบาลพิบูลมังสาหาร อำเภอพิบูลมังสาหาร จังหวัดอุบลราชธานี<br>
                        พัฒนาโดย งานเทคโนโลยีสารสนเทศและคอมพิวเตอร์ กลุ่มงานประกันสุขภาพยุทธศาสตร์และสารสนเทศทางการแพทย์
                    </p>
                </div>

                <!-- คอลัมน์ 2: Sitemap เมนูหลัก -->
                <div>
                    <h3 class="text-white font-semibold text-sm uppercase tracking-wider mb-3">แผนผังเว็บไซต์ (Sitemap)</h3>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ route('dashboard') }}" class="hover:text-emerald-400 transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5"></i> หน้าหลัก (Dashboard ภาพรวม)</a></li>
                        <li><a href="{{ route('employees.index') }}" class="hover:text-emerald-400 transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5"></i> ฐานข้อมูลบุคลากร</a></li>
                        <li><a href="{{ route('login') }}" class="hover:text-emerald-400 transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5"></i> ระบบจัดการข้อมูล (สำหรับเจ้าหน้าที่)</a></li>
                    </ul>
                </div>

                <!-- คอลัมน์ 3: ระบบที่เกี่ยวข้อง -->
                <div>
                    <h3 class="text-white font-semibold text-sm uppercase tracking-wider mb-3">ข้อมูลการเชื่อมต่อระบบ</h3>
                    <ul class="space-y-2 text-sm text-slate-400">
                        <li class="flex items-center gap-2"><i data-lucide="fingerprint" class="w-4 h-4 text-emerald-400"></i> เชื่อมต่อเครื่องบันทึกเวลา HikCentral Access Control</li>
                        <li class="flex items-center gap-2"><i data-lucide="database" class="w-4 h-4 text-emerald-400"></i> ฐานข้อมูลกลาง PostgreSQL 16</li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-slate-800 mt-6 pt-4 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-500">
                <p>&copy; {{ date('Y') + 543 }} ระบบลงเวลาปฏิบัติงาน โรงพยาบาลพิบูลมังสาหาร. สงวนลิขสิทธิ์.</p>
                <p class="mt-1 sm:mt-0">เวอร์ชันระบบ 1.0 (Laravel & TailwindCSS)</p>
            </div>
        </div>
    </footer>

    <!-- Global JavaScript & jQuery -->
    <script>
        $(document).ready(function () {
            lucide.createIcons();

            // 1. นาฬิกา Real-time บน Banner
            function updateClock() {
                const now = new Date();
                const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                $('#liveDate').text(now.toLocaleDateString('th-TH', options));
                $('#liveClock').text(now.toLocaleTimeString('th-TH', { hour12: false }));
            }
            updateClock();
            setInterval(updateClock, 1000);

            // 2. ระบบค้นหาด่วน (Live Search AJAX)
            let searchTimer;
            $('#globalSearchInput').on('keyup', function () {
                clearTimeout(searchTimer);
                const query = $(this).val().trim();

                if (query.length < 2) {
                    $('#searchResultsDropdown').addClass('hidden');
                    return;
                }

                searchTimer = setTimeout(function () {
                    $.get("{{ route('search') }}", { q: query }, function (data) {
                        const container = $('#searchResultsContent');
                        container.empty();

                        if (data.length === 0) {
                            container.append('<div class="p-4 text-sm text-slate-500 text-center">ไม่พบข้อมูลบุคลากรที่ค้นหา</div>');
                        } else {
                            data.forEach(emp => {
                                container.append(`
                                    <div class="p-3 hover:bg-emerald-50 transition cursor-pointer">
                                        <div class="flex justify-between items-start">
                                            <div class="font-semibold text-sm text-slate-800">${emp.pname || ''}${emp.fname} ${emp.lname}</div>
                                            <span class="text-xs bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded font-mono">ID: ${emp.hik_id || '-'}</span>
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5">${emp.pos_name || '-'}</div>
                                        <div class="text-xs text-moph-700 mt-0.5">${emp.dep_name || '-'} (${emp.workgroup_name || '-'})</div>
                                    </div>
                                `);
                            });
                        }
                        $('#searchResultsDropdown').removeClass('hidden');
                    });
                }, 300);
            });

            // คลิกพื้นที่ว่างเพื่อปิด Dropdown ค้นหา
            $(document).on('click', function (e) {
                if (!$(e.target).closest('#globalSearchInput, #searchResultsDropdown').length) {
                    $('#searchResultsDropdown').addClass('hidden');
                }
            });
        });
    </script>
    <script>
        $(document).ready(function () {
            // Toggle Password Visibility
            @if(session('swal_success'))
                Swal.fire({
                    icon: 'success',
                    title: 'สำเร็จ',
                    text: "{{ session('swal_success') }}",
                    timer: 2500,
                    showConfirmButton: false
                });
            @endif
        });
    </script>
    @stack('scripts')
</body>
</html>
