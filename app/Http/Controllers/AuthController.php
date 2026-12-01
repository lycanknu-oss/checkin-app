<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use PragmaRX\Google2FAQRCode\Google2FA;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'email.required'    => 'กรุณากรอกอีเมลผู้ใช้งาน',
            'email.email'       => 'รูปแบบอีเมลไม่ถูกต้อง',
            'password.required' => 'กรุณากรอกรหัสผ่าน',
        ]);

        $email = Str::lower(trim($credentials['email']));
        $throttleKey = Str::transliterate($email . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->logStaffEvent($email, 'login', 'fail');

            return back()
                ->with('swal_error', "คุณกรอกรหัสผ่านผิดเกินกำหนด กรุณารออีก {$seconds} วินาที")
                ->onlyInput('email');
        }

        // 1. ตรวจสอบ Email และ Password
        if (Auth::validate($credentials)) {
            RateLimiter::clear($throttleKey);
            $user = User::where('email', $email)->first();

            // 2. เช็กสถานะบัญชี (ถ้า inactive ปฏิเสธทันที)
            if ($user->status !== 'active') {
                $this->logStaffEvent($user->email, 'login', 'fail');

                return back()
                    ->with('swal_error', 'บัญชีผู้ใช้งานของท่านถูกระงับการใช้งาน (Inactive) กรุณาติดต่อผู้ดูแลระบบ')
                    ->onlyInput('email');
            }

            // เก็บ ID ชั่วคราวใน Session เพื่อไปขั้นตอนยืนยัน 2FA (ยังไม่ถือว่า Login สำเร็จ)
            $request->session()->put('2fa:user_id', $user->id);
            $request->session()->put('2fa:remember', $request->boolean('remember'));

            // 3A. หากเคยลงทะเบียน 2FA แล้ว -> ไปหน้ากรอกรหัส OTP 6 หลักใช้งานได้เลย
            if ($user->google2fa_enabled && !empty($user->google2fa_secret)) {
                return redirect()->route('2fa.verify.form');
            }

            // 3B. หากยังไม่เคยลงทะเบียน 2FA (เข้าใช้งานครั้งแรก) -> ไปหน้าสแกน QR Code
            return redirect()->route('2fa.register.form');
        }

        RateLimiter::hit($throttleKey, 60);
        $this->logStaffEvent($email, 'login', 'fail');

        return back()
            ->with('swal_error', 'อีเมลหรือรหัสผ่านไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง')
            ->onlyInput('email');
    }

    // ==================== ขั้นตอนที่ 2A: ลงทะเบียน 2FA ครั้งแรก (สแกน QR Code) ====================

    public function show2faRegisterForm(Request $request)
    {
        $userId = $request->session()->get('2fa:user_id');
        if (!$userId) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);

        // หากเปิดใช้งาน 2FA อยู่แล้ว ให้เด้งไปหน้ากรอก OTP 6 หลักแทน
        if ($user->google2fa_enabled && !empty($user->google2fa_secret)) {
            return redirect()->route('2fa.verify.form');
        }

        $google2fa = new Google2FA();

        // สร้าง Secret Key ใหม่ถ้ายังไม่มี
        if (empty($user->google2fa_secret)) {
            $user->google2fa_secret = $google2fa->generateSecretKey();
            $user->save();
        }

        $qrCodeInline = $google2fa->getQRCodeInline(
            'PBH Check-in System',
            $user->email,
            $user->google2fa_secret
        );

        return view('auth.2fa-register', [
            'user'         => $user,
            'qrCodeInline' => $qrCodeInline,
            'secretKey'    => $user->google2fa_secret,
        ]);
    }

    public function register2fa(Request $request)
    {
        $request->validate([
            'one_time_password' => ['required', 'digits:6'],
        ], [
            'one_time_password.required' => 'กรุณากรอกรหัสยืนยัน 6 หลัก',
            'one_time_password.digits'   => 'รหัสยืนยันต้องเป็นตัวเลข 6 หลัก',
        ]);

        $userId = $request->session()->get('2fa:user_id');
        if (!$userId) {
            return redirect()->route('login')->with('swal_error', 'เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่');
        }

        $user = User::findOrFail($userId);
        $google2fa = new Google2FA();

        if ($google2fa->verifyKey($user->google2fa_secret, $request->one_time_password, 1)) {
            // บันทึกสถานะเปิดใช้งาน 2FA ถาวรสำหรับครั้งถัดไป
            $user->google2fa_enabled = true;
            $user->save();

            $remember = $request->session()->pull('2fa:remember', false);
            $request->session()->forget('2fa:user_id');

            return $this->completeLogin(
                $request,
                $user,
                $remember,
                'ลงทะเบียน Google Authenticator และเข้าสู่ระบบสำเร็จ ยินดีต้อนรับคุณ ' . $user->name
            );
        }

        $this->logStaffEvent($user->email, 'login', 'fail');

        return back()->with('swal_error', 'รหัสยืนยัน 6 หลักไม่ถูกต้อง กรุณาสแกน QR Code และลองใหม่อีกครั้ง');
    }

    // ==================== ขั้นตอนที่ 2B: ยืนยันรหัส OTP 6 หลัก (ครั้งถัดไป) ====================

    public function show2faVerifyForm(Request $request)
    {
        if (!$request->session()->has('2fa:user_id')) {
            return redirect()->route('login');
        }
        return view('auth.2fa-verify');
    }

    public function verify2fa(Request $request)
    {
        $request->validate([
            'one_time_password' => ['required', 'digits:6'],
        ], [
            'one_time_password.required' => 'กรุณากรอกรหัสยืนยัน 6 หลัก',
            'one_time_password.digits'   => 'รหัสยืนยันต้องเป็นตัวเลข 6 หลัก',
        ]);

        $userId = $request->session()->get('2fa:user_id');
        if (!$userId) {
            return redirect()->route('login')->with('swal_error', 'เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่');
        }

        $user = User::findOrFail($userId);

        $otpThrottleKey = '2fa_otp|' . $userId . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($otpThrottleKey, 5)) {
            $seconds = RateLimiter::availableIn($otpThrottleKey);
            $this->logStaffEvent($user->email, 'login', 'fail');

            return back()->with('swal_error', "กรอกรหัส OTP ผิดเกินกำหนด กรุณารออีก {$seconds} วินาที");
        }

        if ($user->status !== 'active') {
            $request->session()->forget(['2fa:user_id', '2fa:remember']);
            $this->logStaffEvent($user->email, 'login', 'fail');

            return redirect()->route('login')
                ->with('swal_error', 'บัญชีผู้ใช้งานของท่านถูกระงับการใช้งาน (Inactive) กรุณาติดต่อผู้ดูแลระบบ');
        }

        $google2fa = new Google2FA();

        if ($google2fa->verifyKey($user->google2fa_secret, $request->one_time_password, 1)) {
            RateLimiter::clear($otpThrottleKey);
            $remember = $request->session()->pull('2fa:remember', false);
            $request->session()->forget('2fa:user_id');

            return $this->completeLogin($request, $user, $remember, 'ยืนยันตัวตนสำเร็จ ยินดีต้อนรับคุณ ' . $user->name);
        }

        RateLimiter::hit($otpThrottleKey, 60);
        $this->logStaffEvent($user->email, 'login', 'fail');

        return back()->with('swal_error', 'รหัสยืนยัน 6 หลักไม่ถูกต้อง หรือหมดอายุแล้ว');
    }

    private function completeLogin(Request $request, User $user, bool $remember = false, ?string $welcomeMessage = null)
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();

        $request->session()->put('permiss', [
            'role' => $user->role,
        ]);

        $this->logStaffEvent($user->email, 'login', 'success');

        $message = $welcomeMessage ?? ('เข้าสู่ระบบสำเร็จ ยินดีต้อนรับคุณ ' . $user->name);

        return redirect()->intended(route('admin.dashboard'))
            ->with('swal_success', $message);
    }

    // ==================== หน้าตั้งค่า 2FA ในระบบ (สำหรับดูสถานะหรือเปลี่ยนเครื่องใหม่) ====================

    public function show2faSetup()
    {
        $user = Auth::user();
        $google2fa = new Google2FA();

        if (empty($user->google2fa_secret)) {
            $user->google2fa_secret = $google2fa->generateSecretKey();
            $user->save();
        }

        $qrCodeInline = $google2fa->getQRCodeInline(
            'PBH Check-in System',
            $user->email,
            $user->google2fa_secret
        );

        return view('admin.2fa.setup', [
            'qrCodeInline' => $qrCodeInline,
            'secretKey'    => $user->google2fa_secret,
            'isEnabled'    => $user->google2fa_enabled,
        ]);
    }

    public function enable2fa(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $user = Auth::user();
        $google2fa = new Google2FA();

        if ($google2fa->verifyKey($user->google2fa_secret, $request->code, 1)) {
            $user->google2fa_enabled = true;
            $user->save();
            return back()->with('swal_success', 'เปิดใช้งาน Google Authenticator เรียบร้อยแล้ว');
        }

        return back()->with('swal_error', 'รหัสยืนยันไม่ถูกต้อง');
    }

    public function disable2fa(Request $request)
    {
        $request->validate(['current_password' => ['required', 'string']]);
        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->with('swal_error', 'รหัสผ่านปัจจุบันไม่ถูกต้อง');
        }

        $user->google2fa_enabled = false;
        $user->google2fa_secret  = null;
        $user->save();

        // เมื่อรีเซ็ต/ปิดใช้งาน ให้เด้งออกเพื่อบังคับลงทะเบียน QR Code ใหม่ในครั้งถัดไป
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('swal_success', 'รีเซ็ต 2FA เรียบร้อยแล้ว กรุณาเข้าสู่ระบบเพื่อผูกแอป Google Authenticator ใหม่');
    }

    /**
     * เข้าสู่ระบบขั้นตอนเดียวด้วย Email + รหัส OTP 6 หลัก (สำหรับเครื่องที่จำค่า 2FA ใน localStorage)
     */
    public function loginDirectWithOtp(Request $request)
    {
        $validated = $request->validate([
            'email'             => ['required', 'string', 'email', 'max:255'],
            'one_time_password' => ['required', 'digits:6'],
        ], [
            'email.required'             => 'กรุณากรอกอีเมลผู้ใช้งาน',
            'email.email'                => 'รูปแบบอีเมลไม่ถูกต้อง',
            'one_time_password.required' => 'กรุณากรอกรหัส OTP 6 หลัก',
            'one_time_password.digits'   => 'รหัส OTP ต้องเป็นตัวเลข 6 หลัก',
        ]);

        $email = Str::lower(trim($validated['email']));
        $throttleKey = 'direct_otp|' . Str::transliterate($email . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->logStaffEvent($email, 'login', 'fail');

            return back()
                ->with('swal_error', "กรอกรหัส OTP ผิดเกินกำหนด กรุณารออีก {$seconds} วินาที")
                ->onlyInput('email');
        }

        $user = User::where('email', $email)->first();

        // ตรวจสอบว่ามีบัญชี, สถานะ active และเปิดใช้งาน 2FA แล้วจริง
        if (!$user || $user->status !== 'active' || !$user->google2fa_enabled || empty($user->google2fa_secret)) {
            RateLimiter::hit($throttleKey, 60);
            $this->logStaffEvent($email, 'login', 'fail');

            return back()
                ->with('swal_error', 'ไม่พบบัญชีที่เปิดใช้งาน 2FA หรือบัญชีถูกระงับ กรุณาเข้าสู่ระบบด้วยรหัสผ่าน')
                ->with('clear_2fa_device', true)
                ->onlyInput('email');
        }

        $google2fa = new Google2FA();

        if ($google2fa->verifyKey($user->google2fa_secret, $validated['one_time_password'], 1)) {
            RateLimiter::clear($throttleKey);

            return $this->completeLogin(
                $request,
                $user,
                $request->boolean('remember'),
                'ยืนยันรหัส OTP สำเร็จ ยินดีต้อนรับคุณ ' . $user->name
            );
        }

        RateLimiter::hit($throttleKey, 60);
        $this->logStaffEvent($user->email, 'login', 'fail');

        return back()
            ->with('swal_error', 'รหัส OTP 6 หลักไม่ถูกต้อง หรือหมดอายุแล้ว')
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        $email = Auth::user()?->email;

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($email) {
            $this->logStaffEvent($email, 'logout', 'success');
        }

        return redirect()->route('login')
            ->with('swal_success', 'ออกจากระบบเรียบร้อยแล้ว');
    }

    private function logStaffEvent(string $email, string $event, string $status): void
    {
        DB::table('emp_staff_event_logs')->insert([
            'email'       => $email,
            'event'       => $event,
            'status'      => $status,
            'date_create' => now(),
        ]);
    }
}
