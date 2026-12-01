<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PragmaRX\Google2FAQRCode\Google2FA;

class UserManagementController extends Controller
{
    private const ALLOWED_ROLES = ['admin', 'editor', 'director', 'manager'];
    private const ALLOWED_STATUS = ['active', 'inactive'];

    public function index()
    {
        if (session('permiss.role') !== 'admin') {
            abort(403, 'คุณไม่มีสิทธิ์เข้าถึงหน้าจัดการผู้ใช้งานระบบ');
        }

        $users = User::orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'director' THEN 2 WHEN 'manager' THEN 3 ELSE 4 END")
            ->orderBy('id', 'asc')
            ->get();

        return view('admin.users.index', compact('users'));
    }

    public function store(Request $request)
    {
        if (session('permiss.role') !== 'admin') {
            abort(403);
        }

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:emp_users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'role'     => ['required', Rule::in(self::ALLOWED_ROLES)],
            'status'   => ['required', Rule::in(self::ALLOWED_STATUS)],
        ], [
            'name.required'     => 'กรุณากรอกชื่อ-นามสกุลผู้ใช้งาน',
            'email.required'    => 'กรุณากรอกอีเมล',
            'email.email'       => 'รูปแบบอีเมลไม่ถูกต้อง',
            'email.unique'      => 'อีเมลนี้ถูกใช้งานในระบบแล้ว',
            'password.required' => 'กรุณากำหนดรหัสผ่าน',
            'password.min'      => 'รหัสผ่านต้องมีความยาวอย่างน้อย 8 ตัวอักษร',
        ]);

        $enable2fa = $request->boolean('google2fa_enabled');

        DB::transaction(function () use ($validated, $enable2fa) {
            $secret = null;
            if ($enable2fa) {
                $google2fa = new Google2FA();
                $secret = $google2fa->generateSecretKey();
            }

            $user = User::create([
                'name'              => trim($validated['name']),
                'email'             => strtolower(trim($validated['email'])),
                'password'          => Hash::make($validated['password']),
                'role'              => $validated['role'],
                'status'            => $validated['status'],
                'google2fa_enabled' => $enable2fa,
                'google2fa_secret'  => $secret,
            ]);

            $this->writeActivityLog('CREATE_STAFF_USER', [
                'actor_id'  => Auth::id(),
                'record_id' => $user->id,
                'data'      => [
                    'id'                => $user->id,
                    'name'              => $user->name,
                    'email'             => $user->email,
                    'role'              => $user->role,
                    'status'            => $user->status,
                    'google2fa_enabled' => $user->google2fa_enabled,
                ],
            ]);
        });

        return back()->with('swal_success', 'เพิ่มผู้ใช้งานระบบเรียบร้อยแล้ว');
    }

    public function update(Request $request, $id)
    {
        if (session('permiss.role') !== 'admin') {
            abort(403);
        }

        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', Rule::unique('emp_users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'role'     => ['required', Rule::in(self::ALLOWED_ROLES)],
            'status'   => ['required', Rule::in(self::ALLOWED_STATUS)],
        ], [
            'name.required'  => 'กรุณากรอกชื่อ-นามสกุลผู้ใช้งาน',
            'email.required' => 'กรุณากรอกอีเมล',
            'email.unique'   => 'อีเมลนี้ถูกใช้งานในระบบแล้ว',
            'password.min'   => 'รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 8 ตัวอักษร',
        ]);

        if ($user->id === Auth::id() && ($validated['role'] !== 'admin' || $validated['status'] !== 'active')) {
            return back()->with('swal_error', 'ไม่สามารถลดสิทธิ์หรือระงับการใช้งานบัญชีที่กำลังล็อกอินอยู่ได้');
        }

        $enable2fa = $request->boolean('google2fa_enabled');

        DB::transaction(function () use ($user, $validated, $enable2fa) {
            $before = [
                'name'              => $user->name,
                'email'             => $user->email,
                'role'              => $user->role,
                'status'            => $user->status,
                'google2fa_enabled' => $user->google2fa_enabled,
            ];

            $user->name   = trim($validated['name']);
            $user->email  = strtolower(trim($validated['email']));
            $user->role   = $validated['role'];
            $user->status = $validated['status'];

            // จัดการสถานะ 2FA
            if ($enable2fa) {
                $user->google2fa_enabled = true;
                if (empty($user->google2fa_secret)) {
                    $google2fa = new Google2FA();
                    $user->google2fa_secret = $google2fa->generateSecretKey();
                }
            } else {
                $user->google2fa_enabled = false;
                $user->google2fa_secret  = null;
            }

            $passwordChanged = false;
            if (!empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
                $passwordChanged = true;
            }

            $user->save();

            $this->writeActivityLog('UPDATE_STAFF_USER', [
                'actor_id'         => Auth::id(),
                'target_user_id'   => $user->id,
                'password_changed' => $passwordChanged,
                'before'           => $before,
                'after'            => [
                    'name'              => $user->name,
                    'email'             => $user->email,
                    'role'              => $user->role,
                    'status'            => $user->status,
                    'google2fa_enabled' => $user->google2fa_enabled,
                ],
            ]);
        });

        return back()->with('swal_success', 'อัปเดตข้อมูลผู้ใช้งานเรียบร้อยแล้ว');
    }

    public function toggleStatus($id)
    {
        if (session('permiss.role') !== 'admin') {
            return response()->json(['message' => 'ไม่มีสิทธิ์ดำเนินการ'], 403);
        }

        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return response()->json(['message' => 'ไม่สามารถระงับการใช้งานบัญชีของตัวเองได้'], 422);
        }

        $oldStatus = $user->status;
        $newStatus = $oldStatus === 'active' ? 'inactive' : 'active';

        DB::transaction(function () use ($user, $oldStatus, $newStatus) {
            $user->status = $newStatus;
            $user->save();

            $this->writeActivityLog('CHANGE_USER_STATUS', [
                'actor_id'       => Auth::id(),
                'target_user_id' => $user->id,
                'email'          => $user->email,
                'before_status'  => $oldStatus,
                'after_status'   => $newStatus,
            ]);
        });

        return response()->json([
            'status'     => 'success',
            'new_status' => $newStatus,
            'message'    => $newStatus === 'active'
                ? "เปิดใช้งานบัญชี {$user->name} เรียบร้อยแล้ว"
                : "ระงับการใช้งานบัญชี {$user->name} เรียบร้อยแล้ว",
        ]);
    }

    public function reset2fa($id)
    {
        if (session('permiss.role') !== 'admin') {
            return response()->json(['message' => 'ไม่มีสิทธิ์ดำเนินการ'], 403);
        }

        $user = User::findOrFail($id);

        DB::transaction(function () use ($user) {
            $user->google2fa_enabled = false;
            $user->google2fa_secret  = null;
            $user->save();

            $this->writeActivityLog('RESET_USER_2FA', [
                'actor_id'       => Auth::id(),
                'target_user_id' => $user->id,
                'email'          => $user->email,
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => "รีเซ็ต Google Authenticator ของ {$user->name} เรียบร้อยแล้ว",
        ]);
    }

    /**
     * ลบผู้ใช้งาน: เปลี่ยนสถานะเป็น inactive และสุ่มรีเซ็ตรหัสผ่านเป็น random text
     */
    public function destroy($id)
    {
        if (session('permiss.role') !== 'admin') {
            return response()->json(['message' => 'ไม่มีสิทธิ์ดำเนินการ'], 403);
        }

        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return response()->json(['message' => 'ไม่สามารถลบบัญชีผู้ใช้งานที่กำลังล็อกอินอยู่ได้'], 422);
        }

        if ($user->role === 'admin' && User::where('role', 'admin')->where('status', 'active')->count() <= 1) {
            return response()->json(['message' => 'ไม่สามารถลบผู้ดูแลระบบ (Admin) ที่ใช้งานอยู่คนสุดท้ายได้'], 422);
        }

        DB::transaction(function () use ($user) {
            $beforeData = [
                'id'                => $user->id,
                'name'              => $user->name,
                'email'             => $user->email,
                'role'              => $user->role,
                'status'            => $user->status,
                'google2fa_enabled' => $user->google2fa_enabled,
            ];

            // เปลี่ยนสถานะเป็น inactive, สุ่มรหัสผ่านใหม่ 32 ตัวอักษร และปิด 2FA
            $randomPassword = Str::random(32);
            $user->status            = 'inactive';
            $user->password          = Hash::make($randomPassword);
            $user->remember_token    = null;
            $user->google2fa_enabled = false;
            $user->google2fa_secret  = null;
            $user->save();

            $this->writeActivityLog('DELETE_STAFF_USER', [
                'actor_id'           => Auth::id(),
                'target_user_id'     => $user->id,
                'action_type'        => 'SOFT_DEACTIVATE_AND_PASSWORD_RESET',
                'password_reset_len' => 32,
                'before'             => $beforeData,
                'after'              => [
                    'status'            => 'inactive',
                    'google2fa_enabled' => false,
                ],
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'ระงับบัญชีผู้ใช้งาน (Inactive) และรีเซ็ตรหัสผ่านแบบสุ่มเรียบร้อยแล้ว',
        ]);
    }

    public function eventLogs(Request $request)
    {
        if (session('permiss.role') !== 'admin') {
            abort(403, 'คุณไม่มีสิทธิ์เข้าถึงหน้าประวัติการเข้าใช้งานระบบ');
        }

        $query = DB::table('emp_staff_event_logs as l')
            ->leftJoin('emp_users as u', 'l.email', '=', 'u.email')
            ->select(
                'l.id',
                'l.email',
                'l.event',
                'l.status',
                'l.date_create',
                'u.name as user_name',
                'u.role as user_role'
            );

        if ($request->filled('search')) {
            $kw = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('l.email', 'ilike', $kw)
                  ->orWhere('u.name', 'ilike', $kw);
            });
        }

        if ($request->filled('event')) {
            $query->where('l.event', $request->event);
        }

        if ($request->filled('status')) {
            $query->where('l.status', $request->status);
        }

        if ($request->filled('date')) {
            $query->whereDate('l.date_create', $request->date);
        }

        $logs = $query->orderBy('l.date_create', 'desc')
            ->paginate(25)
            ->withQueryString();

        $today = now()->toDateString();
        $stats = [
            'today_login_success' => DB::table('emp_staff_event_logs')
                ->whereDate('date_create', $today)->where('event', 'login')->where('status', 'success')->count(),
            'today_login_fail' => DB::table('emp_staff_event_logs')
                ->whereDate('date_create', $today)->where('event', 'login')->where('status', 'fail')->count(),
            'today_logout' => DB::table('emp_staff_event_logs')
                ->whereDate('date_create', $today)->where('event', 'logout')->count(),
        ];

        return view('admin.users.logs', compact('logs', 'stats'));
    }

    private function writeActivityLog(string $event, array $actionData): void
    {
        $now = now();
        DB::table('emp_acctivity_logs')->insert([
            'emp_id'      => null,
            'event'       => $event,
            'action'      => json_encode($actionData, JSON_UNESCAPED_UNICODE),
            'ip'          => request()->ip(),
            'device'      => request()->userAgent(),
            'date_create' => $now,
            'date_update' => $now,
        ]);
    }
}
