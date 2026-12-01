<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AutoLogoutInactiveUser
{
    // 30 นาที = 1,800 วินาที
    private const IDLE_TIMEOUT_SECONDS = 1800;

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $lastActivity = $request->session()->get('last_activity_time');
            $now = time();

            if ($lastActivity && ($now - $lastActivity) > self::IDLE_TIMEOUT_SECONDS) {
                $email = Auth::user()->email;

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                // บันทึกประวัติ logout อัตโนมัติลง emp_staff_event_logs
                if ($email) {
                    DB::table('emp_staff_event_logs')->insert([
                        'email'       => $email,
                        'event'       => 'logout',
                        'status'      => 'success',
                        'date_create' => now(),
                    ]);
                }

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'เซสชันหมดอายุเนื่องจากไม่มีการใช้งานเกิน 30 นาที กรุณาเข้าสู่ระบบใหม่',
                    ], 401);
                }

                return redirect()->route('login')
                    ->with('swal_error', 'หมดเวลาการใช้งาน (ไม่มีการเคลื่อนไหวเกิน 30 นาที) ระบบได้ออกจากระบบอัตโนมัติแล้ว');
            }

            // อัปเดตเวลาใช้งานล่าสุดทุกครั้งที่มีการส่ง Request
            $request->session()->put('last_activity_time', $now);
        }

        return $next($request);
    }
}
