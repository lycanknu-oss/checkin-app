@extends('layouts.app')

@section('title', 'หน้าหลัก - ระบบลงเวลาปฏิบัติงาน รพ.พิบูลมังสาหาร')

@section('content')

    <!-- ตัวกรองวันที่ดูข้อมูล -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6 bg-white p-4 rounded-xl shadow-sm border border-slate-200">
        <div class="flex items-center gap-2">
            <i data-lucide="calendar-check" class="w-5 h-5 text-moph-600"></i>
            <span class="font-heading font-semibold text-slate-700">สรุปข้อมูลการปฏิบัติงานประจำวันที่:</span>
            <span class="text-moph-700 font-bold">{{ \Carbon\Carbon::parse($targetDate)->locale('th')->translatedFormat('j F Y') }}</span>
        </div>
        <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
            <input type="date" name="date" value="{{ $targetDate }}"
                   class="border border-slate-300 rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-moph-600 focus:outline-none">
            <button type="submit" class="bg-moph-600 hover:bg-moph-700 text-white text-sm font-medium px-4 py-1.5 rounded-lg transition shadow-sm">
                แสดงข้อมูล
            </button>
        </form>
    </div>

    <!-- ==================== ROW 1: 4 BOXES (KPI CARDS) ==================== -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <!-- Box 1: บุคลากรทั้งหมด -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 border-l-4 border-l-blue-600 flex items-center justify-between hover:shadow-md transition">
            <div>
                <p class="text-sm font-medium text-slate-500">บุคลากรทั้งหมด</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h2 class="text-3xl font-bold text-slate-800">{{ number_format($totalEmployees) }}</h2>
                    <span class="text-sm text-slate-500">คน</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <i data-lucide="users" class="w-6 h-6"></i>
            </div>
        </div>

        <!-- Box 2: บุคลากรลงทะเบียนแล้ว -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 border-l-4 border-l-indigo-600 flex items-center justify-between hover:shadow-md transition">
            <div>
                <p class="text-sm font-medium text-slate-500">บุคลากรลงทะเบียนแล้ว</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h2 class="text-3xl font-bold text-slate-800">{{ number_format($registeredEmployees) }}</h2>
                    <span class="text-sm text-slate-500">คน</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <i data-lucide="user-check" class="w-6 h-6"></i>
            </div>
        </div>

        <!-- Box 3: บุคลากรลงเวลางานวันนี้ -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 border-l-4 border-l-emerald-600 flex items-center justify-between hover:shadow-md transition">
            <div>
                <p class="text-sm font-medium text-slate-500">บุคลากรลงเวลางานวันนี้</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h2 class="text-3xl font-bold text-emerald-700">{{ number_format($checkedInToday) }}</h2>
                    <span class="text-sm text-slate-500">คน</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i data-lucide="fingerprint" class="w-6 h-6"></i>
            </div>
        </div>

        <!-- Box 4: ร้อยละการมาทำงาน -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 border-l-4 border-l-amber-500 flex items-center justify-between hover:shadow-md transition">
            <div>
                <p class="text-sm font-medium text-slate-500">ร้อยละการมาทำงาน</p>
                <div class="flex items-baseline gap-1 mt-1">
                    <h2 class="text-3xl font-bold text-amber-600">{{ number_format($attendanceRate, 2) }}</h2>
                    <span class="text-lg font-semibold text-amber-600">%</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <i data-lucide="pie-chart" class="w-6 h-6"></i>
            </div>
        </div>
    </div>

    <!-- ==================== ROW 2: COL-10 (BAR GRAPH) & COL-2 (PIE CHART) ==================== -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
        <!-- Col-10 (10 ใน 12 ส่วนบนหน้าจอใหญ่): กราฟกลุ่มงาน -->
        <div class="lg:col-span-9 xl:col-span-9 bg-white rounded-2xl p-5 shadow-sm border border-slate-200">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-lg font-bold text-slate-800">สถิติการปฏิบัติงานแยกตามกลุ่มงาน</h3>
                    <p class="text-xs text-slate-500">เปรียบเทียบจำนวนบุคลากรทั้งหมดกับจำนวนผู้ลงเวลางานวันนี้ (15 กลุ่มงาน)</p>
                </div>
                <span class="text-xs bg-slate-100 text-slate-600 px-2.5 py-1 rounded-md font-medium">หน่วย: คน</span>
            </div>
            <div class="relative h-80 w-full">
                <canvas id="workgroupChart"></canvas>
            </div>
        </div>

        <!-- Col-2 (3 ใน 12 ส่วนเพื่อให้แสดงกราฟวงกลมได้ชัดเจนไม่บีบเกินไป): Pie Chart สัดส่วนการลงทะเบียน -->
        <div class="lg:col-span-3 xl:col-span-3 bg-white rounded-2xl p-5 shadow-sm border border-slate-200 flex flex-col justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-800">สถานะการลงทะเบียน</h3>
                <p class="text-xs text-slate-500">บุคลากรทั้งหมด vs ลงทะเบียนแล้ว</p>
            </div>

            <div class="relative h-52 w-full my-2 flex items-center justify-center">
                <canvas id="registerPieChart"></canvas>
            </div>

            <div class="border-t border-slate-100 pt-3 space-y-1.5 text-xs">
                <div class="flex justify-between">
                    <span class="flex items-center gap-1.5 text-slate-600"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> ลงทะเบียนแล้ว</span>
                    <span class="font-bold text-slate-800">{{ number_format($registeredEmployees) }} คน</span>
                </div>
                <div class="flex justify-between">
                    <span class="flex items-center gap-1.5 text-slate-600"><span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span> ยังไม่ลงทะเบียน</span>
                    <span class="font-bold text-slate-800">{{ number_format(max(0, $totalEmployees - $registeredEmployees)) }} คน</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== ROW 3: TABLE (ตารางสรุปตามกลุ่มงานและงาน) ==================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h3 class="text-lg font-bold text-slate-800">ตารางสรุปการมาปฏิบัติงานแยกตามกลุ่มงานและงาน</h3>
                <p class="text-xs text-slate-500">แสดงรายละเอียดจำนวนบุคลากรและร้อยละการมาปฏิบัติงานรายหน่วยงาน</p>
            </div>

            <!-- ช่องกรองข้อมูลในตารางด้วย jQuery -->
            <div class="relative w-full sm:w-64">
                <input type="text" id="tableFilterInput" placeholder="กรองชื่อกลุ่มงาน หรือ งาน..."
                       class="w-full pl-9 pr-3 py-1.5 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-moph-600 focus:outline-none">
                <i data-lucide="filter" class="w-4 h-4 text-slate-400 absolute left-3 top-2"></i>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="departmentTable">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3.5 px-4 text-center w-16">ลำดับ</th>
                        <th class="py-3.5 px-4">กลุ่มงาน</th>
                        <th class="py-3.5 px-4">งาน / แผนก</th>
                        <th class="py-3.5 px-4 text-right">จำนวนบุคลากร (คน)</th>
                        <th class="py-3.5 px-4 text-right">มาทำงานวันนี้ (คน)</th>
                        <th class="py-3.5 px-4 text-center w-44">อัตราการมาทำงาน (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($departmentStats as $index => $row)
                        <tr class="hover:bg-emerald-50/50 transition">
                            <td class="py-3 px-4 text-center font-medium text-slate-500">{{ $index + 1 }}</td>
                            <td class="py-3 px-4 font-medium text-slate-700">{{ $row->workgroup_name ?? 'ไม่ระบุกลุ่มงาน' }}</td>
                            <td class="py-3 px-4 text-slate-800">{{ $row->dep_name }}</td>
                            <td class="py-3 px-4 text-right font-semibold text-slate-700">{{ number_format($row->total_emp) }}</td>
                            <td class="py-3 px-4 text-right font-bold text-emerald-700">{{ number_format($row->present_emp) }}</td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                                        <div class="h-2 rounded-full {{ $row->rate >= 80 ? 'bg-emerald-500' : ($row->rate >= 50 ? 'bg-amber-400' : 'bg-rose-500') }}"
                                             style="width: {{ min(100, $row->rate) }}%"></div>
                                    </div>
                                    <span class="text-xs font-bold text-slate-700 w-12 text-right">{{ number_format($row->rate, 1) }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">ไม่พบข้อมูลหน่วยงานในระบบ</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        // ข้อมูลจาก Controller ส่งมายัง JavaScript
        const workgroupData = @json($workgroupStats);
        const totalEmp = {{ $totalEmployees }};
        const registeredEmp = {{ $registeredEmployees }};
        const unregisteredEmp = Math.max(0, totalEmp - registeredEmp);

        // 1. กราฟแท่งกลุ่มงาน (Row 2 - Col ซ้าย)
        const ctxBar = document.getElementById('workgroupChart').getContext('2d');
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: workgroupData.map(item => item.workgroup_name),
                datasets: [
                    {
                        label: 'บุคลากรทั้งหมด (คน)',
                        data: workgroupData.map(item => item.total_emp),
                        backgroundColor: 'rgba(148, 163, 184, 0.7)',
                        borderColor: 'rgb(100, 116, 139)',
                        borderWidth: 1,
                        borderRadius: 4
                    },
                    {
                        label: 'มาทำงานวันนี้ (คน)',
                        data: workgroupData.map(item => item.present_emp),
                        backgroundColor: 'rgba(5, 150, 105, 0.85)',
                        borderColor: 'rgb(4, 120, 87)',
                        borderWidth: 1,
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { font: { family: 'Sarabun' } } }
                },
                scales: {
                    x: {
                        ticks: {
                            font: { family: 'Sarabun', size: 11 },
                            maxRotation: 35,
                            minRotation: 20
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { font: { family: 'Sarabun' } }
                    }
                }
            }
        });

        // 2. กราฟวงกลมสัดส่วนการลงทะเบียน (Row 2 - Col ขวา)
        const ctxPie = document.getElementById('registerPieChart').getContext('2d');
        new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: ['ลงทะเบียนแล้ว', 'ยังไม่ลงทะเบียน'],
                datasets: [{
                    data: [registeredEmp, unregisteredEmp],
                    backgroundColor: ['#10b981', '#cbd5e1'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { display: false }
                }
            }
        });

        // 3. ระบบกรองข้อมูลในตาราง Row 3 แบบทันทีด้วย jQuery
        $('#tableFilterInput').on('keyup', function () {
            const value = $(this).val().toLowerCase();
            $('#departmentTable tbody tr').filter(function () {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });
    });
</script>
@endpush
