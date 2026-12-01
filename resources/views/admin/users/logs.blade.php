@extends('admin.layouts.app')

@section('title', 'รายการเข้าใช้งานระบบ - รพ.พิบูลมังสาหาร')
@section('page_title', 'รายการเข้าใช้งานระบบ (Login / Logout Logs)')

@section('content')
<div class="space-y-6">
    <!-- Summary Cards วันนี้ -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-medium text-slate-500">เข้าสู่ระบบสำเร็จ (วันนี้)</div>
                <div class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['today_login_success']) }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i data-lucide="log-in" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-medium text-slate-500">เข้าสู่ระบบไม่สำเร็จ (วันนี้)</div>
                <div class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($stats['today_login_fail']) }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <i data-lucide="shield-alert" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-medium text-slate-500">ออกจากระบบ (วันนี้)</div>
                <div class="text-2xl font-bold text-slate-700 mt-1">{{ number_format($stats['today_logout']) }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                <i data-lucide="log-out" class="w-5 h-5"></i>
            </div>
        </div>
    </div>

    <!-- Filter & Table Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden p-6">
        <form method="GET" action="{{ route('admin.user-logs.index') }}" class="flex flex-wrap items-center gap-3 mb-5">
            <div class="relative w-full sm:w-64">
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="ค้นหาอีเมล หรือ ชื่อผู้ใช้งาน..."
                    class="w-full pl-9 pr-4 py-2 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
            </div>

            <select name="event" class="px-3 py-2 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none bg-white">
                <option value="">ทุกเหตุการณ์ (Login/Logout)</option>
                <option value="login" {{ request('event') === 'login' ? 'selected' : '' }}>Login (เข้าสู่ระบบ)</option>
                <option value="logout" {{ request('event') === 'logout' ? 'selected' : '' }}>Logout (ออกจากระบบ)</option>
            </select>

            <select name="status" class="px-3 py-2 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none bg-white">
                <option value="">ทุกสถานะ (Success/Fail)</option>
                <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Success (สำเร็จ)</option>
                <option value="fail" {{ request('status') === 'fail' ? 'selected' : '' }}>Fail (ล้มเหลว)</option>
            </select>

            <input type="date" name="date" value="{{ request('date') }}"
                class="px-3 py-2 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none bg-white">

            <button type="submit"
                class="px-4 py-2 bg-moph-700 hover:bg-moph-800 text-white text-sm font-medium rounded-xl transition">
                ค้นหา
            </button>

            @if(request()->hasAny(['search', 'event', 'status', 'date']))
                <a href="{{ route('admin.user-logs.index') }}"
                   class="px-3.5 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                    ล้างตัวกรอง
                </a>
            @endif
        </form>

        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4 text-center w-16">#</th>
                        <th class="py-3.5 px-4">อีเมลผู้ใช้งาน</th>
                        <th class="py-3.5 px-4">ชื่อ-นามสกุล / สิทธิ์</th>
                        <th class="py-3.5 px-4 text-center w-36">เหตุการณ์ (Event)</th>
                        <th class="py-3.5 px-4 text-center w-36">สถานะ (Status)</th>
                        <th class="py-3.5 px-4 text-center w-52">วัน-เวลาที่บันทึก</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $index => $log)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 text-center text-slate-500">{{ $logs->firstItem() + $index }}</td>
                        <td class="py-3 px-4 font-mono text-xs text-slate-800 font-medium">{{ $log->email }}</td>
                        <td class="py-3 px-4">
                            @if($log->user_name)
                                <span class="font-medium text-slate-800">{{ $log->user_name }}</span>
                                <span class="ml-1.5 px-2 py-0.5 text-[10px] rounded-full bg-slate-100 text-slate-600 border border-slate-200 uppercase">
                                    {{ $log->user_role }}
                                </span>
                            @else
                                <span class="text-xs text-slate-400 italic">ไม่พบบัญชีในระบบ</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($log->event === 'login')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                    <i data-lucide="log-in" class="w-3.5 h-3.5"></i> LOGIN
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i> LOGOUT
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($log->status === 'success')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> SUCCESS
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> FAIL
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center font-mono text-xs text-slate-600">
                            {{ \Carbon\Carbon::parse($log->date_create)->addYears(543)->format('d/m/Y H:i:s') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400">ไม่พบประวัติการเข้าใช้งานระบบ</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="mt-4">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
