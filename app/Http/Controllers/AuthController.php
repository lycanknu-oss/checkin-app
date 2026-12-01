<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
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

        $throttleKey = Str::transliterate(Str::lower($credentials['email']) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->with('swal_error', "คุณกรอกรหัสผ่านผิดเกินกำหนด กรุณารออีก {$seconds} วินาที")
                ->onlyInput('email');
        }

        // ตรวจสอบอีเมลและรหัสผ่านก่อน (ยังไม่สร้าง Session ล็อกอินถาวร)
        if (Auth::validate($credentials)) {
            RateLimiter::clear($throttleKey);
            $user = User::where('email', $credentials['email'])->first();

            // หากบัญชีเปิดใช้งาน Google Authenticator ไว้ ให้ไปหน้ากรอกรหัส 6 หลักก่อน
            if ($user->google2fa_enabled && !empty($user->google2fa_secret)) {
                $request->session()->put('2fa:user_id', $user->id);
                $request->session()->put('2fa:remember', $request->boolean('remember'));

                return redirect()->route('2fa.verify.form');
            }

            // หากยังไม่เปิดใช้งาน 2FA ให้เข้าสู่ระบบตามปกติ
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'))
                ->with('swal_success', 'เข้าสู่ระบบสำเร็จ ยินดีต้อนรับคุณ ' . $user->name);
        }

        RateLimiter::hit($throttleKey, 60);
        Log::warning('Failed login attempt', ['email' => $credentials['email'], 'ip' => $request->ip()]);

        return back()
            ->with('swal_error', 'อีเมลหรือรหัสผ่านไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง')
            ->onlyInput('email');
    }

    // ==================== ขั้นตอนที่ 2: ยืนยันรหัส OTP ระหว่าง Login ====================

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

        $otpThrottleKey = '2fa_otp|' . $userId . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($otpThrottleKey, 5)) {
            $seconds = RateLimiter::availableIn($otpThrottleKey);
            return back()->with('swal_error', "กรอกรหัส OTP ผิดเกินกำหนด กรุณารออีก {$seconds} วินาที");
        }

        $user = User::findOrFail($userId);
        $google2fa = new Google2FA();

        // window = 1 อนุโลมเวลาคลาดเคลื่อน +-30 วินาที
        if ($google2fa->verifyKey($user->google2fa_secret, $request->one_time_password, 1)) {
            RateLimiter::clear($otpThrottleKey);
            $remember = $request->session()->pull('2fa:remember', false);
            $request->session()->forget('2fa:user_id');

            Auth::login($user, $remember);
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'))
                ->with('swal_success', 'ยืนยันตัวตนสำเร็จ ยินดีต้อนรับคุณ ' . $user->name);
        }

        RateLimiter::hit($otpThrottleKey, 60);
        return back()->with('swal_error', 'รหัสยืนยัน 6 หลักไม่ถูกต้อง หรือหมดอายุแล้ว');
    }

    // ==================== หน้าตั้งค่า Google Authenticator (admin.2fa.setup) ====================

    public function show2faSetup()
    {
        $user = Auth::user();
        $google2fa = new Google2FA();

        // สร้าง Secret Key ใหม่หากยังไม่มี
        if (empty($user->google2fa_secret)) {
            $user->google2fa_secret = $google2fa->generateSecretKey();
            $user->save();
        }

        // สร้างภาพ QR Code แบบ Inline SVG/Base64 (ทำงานแบบ Offline ในวง LAN ได้ 100%)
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
        $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'กรุณากรอกรหัสยืนยัน 6 หลักจากแอป',
            'code.digits'   => 'รหัสยืนยันต้องเป็นตัวเลข 6 หลัก',
        ]);

        $user = Auth::user();
        $google2fa = new Google2FA();

        if ($google2fa->verifyKey($user->google2fa_secret, $request->code, 1)) {
            $user->google2fa_enabled = true;
            $user->save();

            $this->log2faActivity('ENABLE_2FA', ['user_id' => $user->id, 'email' => $user->email]);

            return back()->with('swal_success', 'เปิดใช้งาน Google Authenticator เรียบร้อยแล้ว');
        }

        return back()->with('swal_error', 'รหัสยืนยันไม่ถูกต้อง กรุณาสแกน QR Code และลองใหม่อีกครั้ง');
    }

    public function disable2fa(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
        ], [
            'current_password.required' => 'กรุณากรอกรหัสผ่านปัจจุบันเพื่อยืนยันการปิดใช้งาน 2FA',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->with('swal_error', 'รหัสผ่านปัจจุบันไม่ถูกต้อง');
        }

        // ล้าง Secret Key เดิมทิ้งด้วย เพื่อให้สร้างรหัสใหม่เมื่อเปิดใช้งานครั้งถัดไป
        $user->google2fa_enabled = false;
        $user->google2fa_secret  = null;
        $user->save();

        $this->log2faActivity('DISABLE_2FA', ['user_id' => $user->id, 'email' => $user->email]);

        return back()->with('swal_success', 'ปิดใช้งาน Google Authenticator เรียบร้อยแล้ว');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('swal_success', 'ออกจากระบบเรียบร้อยแล้ว');
    }

    private function log2faActivity(string $event, array $data): void
    {
        DB::table('emp_acctivity_logs')->insert([
            'emp_id'      => null,
            'event'       => $event,
            'action'      => json_encode($data, JSON_UNESCAPED_UNICODE),
            'ip'          => request()->ip(),
            'device'      => request()->userAgent(),
            'date_create' => now(),
            'date_update' => now(),
        ]);
    }
}
