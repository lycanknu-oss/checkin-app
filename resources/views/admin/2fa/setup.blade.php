@extends('admin.layouts.app')

@section('title', 'ตั้งค่ายืนยันตัวตน 2FA - รพ.พิบูลมังสาหาร')
@section('page_title', 'ตั้งค่ายืนยันตัวตนสองชั้น (Google Authenticator)')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <!-- Card Header -->
        <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50/70">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-moph-700 flex items-center justify-center">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-800">การยืนยันตัวตนผ่าน Google Authenticator</h2>
                    <p class="text-xs text-slate-500">เพิ่มความปลอดภัยอีกขั้นด้วยรหัส OTP 6 หลักทุกครั้งที่เข้าสู่ระบบ</p>
                </div>
            </div>

            @if($isEnabled)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    เปิดใช้งานแล้ว
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    ยังไม่เปิดใช้งาน
                </span>
            @endif
        </div>

        <div class="p-6 sm:p-8">
            @if(!$isEnabled)
                <!-- ==================== กรณียังไม่เปิดใช้งาน: แสดง QR Code และช่องยืนยัน ==================== -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                    <!-- ฝั่งซ้าย: QR Code -->
                    <div class="flex flex-col items-center text-center p-6 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="bg-white p-3 rounded-2xl shadow-sm border border-slate-100 mb-4">
                            {!! $qrCodeInline !!}
                        </div>
                        <p class="text-xs text-slate-500 mb-2">หากสแกน QR Code ไม่ได้ สามารถกรอกรหัส Secret Key ด้านล่างในแอปได้โดยตรง:</p>
                        <div class="inline-flex items-center gap-2 bg-white px-3 py-1.5 rounded-lg border border-slate-200">
                            <code id="secretKeyText" class="text-xs font-mono font-bold text-moph-700 tracking-wider">{{ $secretKey }}</code>
                            <button type="button" onclick="copySecretKey()" class="text-slate-400 hover:text-moph-700" title="คัดลอกรหัส">
                                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>

                    <!-- ฝั่งขวา: ขั้นตอนและฟอร์มยืนยัน -->
                    <div class="space-y-5">
                        <div class="space-y-2.5 text-sm text-slate-600">
                            <div class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-moph-700 text-white text-xs flex items-center justify-center flex-shrink-0 mt-0.5">1</span>
                                <span>ดาวน์โหลดแอป <strong>Google Authenticator</strong> บนสมาร์ทโฟน (Android / iOS)</span>
                            </div>
                            <div class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-moph-700 text-white text-xs flex items-center justify-center flex-shrink-0 mt-0.5">2</span>
                                <span>กดปุ่ม <strong>+</strong> ในแอป แล้วเลือก <strong>สแกนคิวอาร์โค้ด</strong></span>
                            </div>
                            <div class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-moph-700 text-white text-xs flex items-center justify-center flex-shrink-0 mt-0.5">3</span>
                                <span>กรอกรหัสตัวเลข 6 หลักที่ปรากฏในแอปลงในช่องด้านล่างเพื่อเปิดใช้งาน</span>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.2fa.enable') }}" class="space-y-4 pt-2 border-t border-slate-100">
                            @csrf
                            <div>
                                <label for="code" class="block text-sm font-semibold text-slate-700 mb-1.5">รหัสยืนยัน 6 หลักจากแอป <span class="text-rose-500">*</span></label>
                                <input type="text" id="code" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" required
                                    class="w-full px-4 py-2.5 text-center text-lg font-mono font-bold tracking-[0.4em] border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none"
                                    placeholder="000000">
                                @error('code')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit"
                                class="w-full py-2.5 px-4 bg-moph-700 hover:bg-moph-800 text-white text-sm font-semibold rounded-xl shadow-sm flex items-center justify-center gap-2 transition">
                                <i data-lucide="check-circle" class="w-4 h-4"></i>
                                <span>ยืนยันและเปิดใช้งาน 2FA</span>
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <!-- ==================== กรณีเปิดใช้งานแล้ว: แสดงสถานะและฟอร์มปิดใช้งาน ==================== -->
                <div class="space-y-6">
                    <div class="p-4 rounded-xl bg-emerald-50/80 border border-emerald-200 flex items-start gap-3">
                        <i data-lucide="shield-check" class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5"></i>
                        <div class="text-sm text-emerald-900">
                            <div class="font-semibold">บัญชีของคุณได้รับการปกป้องด้วยการยืนยันตัวตนสองชั้นแล้ว</div>
                            <p class="text-xs text-emerald-700 mt-1">ระบบจะขอรหัส OTP 6 หลักจากแอป Google Authenticator ทุกครั้งหลังจากกรอกอีเมลและรหัสผ่าน</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.2fa.disable') }}" class="p-5 rounded-2xl border border-rose-200 bg-rose-50/40 space-y-4">
                        @csrf
                        <div>
                            <h3 class="text-sm font-bold text-rose-800">ต้องการปิดใช้งาน Google Authenticator?</h3>
                            <p class="text-xs text-slate-600 mt-0.5">กรุณากรอกรหัสผ่านปัจจุบันของบัญชีคุณเพื่อยืนยันการปิดใช้งาน</p>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3">
                            <input type="password" name="current_password" required
                                class="flex-1 px-3.5 py-2 text-sm border border-slate-300 bg-white rounded-xl focus:ring-2 focus:ring-rose-500 focus:border-rose-500 outline-none"
                                placeholder="กรอกรหัสผ่านปัจจุบันของคุณ">
                            <button type="submit"
                                class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm transition whitespace-nowrap">
                                ปิดใช้งาน 2FA
                            </button>
                        </div>
                        @error('current_password')
                            <p class="text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function copySecretKey() {
        const text = document.getElementById('secretKeyText').textContent.trim();
        navigator.clipboard.writeText(text).then(() => {
            Swal.fire({
                icon: 'success',
                title: 'คัดลอกรหัสแล้ว',
                text: text,
                timer: 1500,
                showConfirmButton: false
            });
        });
    }
</script>
@endpush
