<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PersonnelController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\HikUserController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\UserManagementController;

// หน้าทั่วไป (Public)
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/search', [DashboardController::class, 'search'])->name('search');
Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
Route::get('/api/departments-by-workgroup', [EmployeeController::class, 'getDepartmentsByWorkgroup'])->name('api.departments');

// ==================== Authentication & 2FA Verification ====================
Route::middleware('guest')->group(function () {
    // ขั้นตอนที่ 1: ฟอร์มกรอกอีเมลและรหัสผ่าน (หรือโหมด OTP ขั้นตอนเดียว)
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    // เข้าสู่ระบบขั้นตอนเดียวด้วย Email + OTP 6 หลัก (สำหรับเครื่องที่เคยยืนยัน 2FA แล้ว)
    Route::post('/login/otp-direct', [AuthController::class, 'loginDirectWithOtp'])->name('login.otp-direct');

    // ลงทะเบียน 2FA ครั้งแรก
    Route::get('/2fa/register', [AuthController::class, 'show2faRegisterForm'])->name('2fa.register.form');
    Route::post('/2fa/register', [AuthController::class, 'register2fa'])->name('2fa.register.verify');

    // ยืนยันรหัส OTP 6 หลัก (ขั้นตอนที่ 2)
    Route::get('/2fa/verify', [AuthController::class, 'show2faVerifyForm'])->name('2fa.verify.form');
    Route::post('/2fa/verify', [AuthController::class, 'verify2fa'])->name('2fa.verify');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    // หน้าจัดการบุคลากร (จัดการทั้งเพิ่ม/แก้ไข/ย้ายพ้นสภาพผ่าน Modal ในหน้า index)
    Route::get('/personnel', [PersonnelController::class, 'index'])->name('personnel.index');
    Route::post('/personnel/sync-hik', [PersonnelController::class, 'syncHikUsers'])->name('personnel.sync_hik');
    Route::post('/personnel', [PersonnelController::class, 'store'])->name('personnel.store');
    Route::get('/personnel/report', [PersonnelController::class, 'report'])->name('personnel.report');

    // AJAX & Modal Actions
    Route::get('/personnel/{emp_id}/attendance', [PersonnelController::class, 'getAttendance'])->name('personnel.attendance');
    Route::put('/personnel/{emp_id}', [PersonnelController::class, 'update'])->name('personnel.update');
    Route::post('/personnel/{emp_id}/terminate', [PersonnelController::class, 'terminate'])->name('personnel.terminate');;

    // หน้าบันทึกวันลา/ไปราชการ
    Route::get('/leaves', [LeaveController::class, 'index'])->name('leaves.index');
    Route::post('/leaves', [LeaveController::class, 'store'])->name('leaves.store');
    Route::put('/leaves/{id}', [LeaveController::class, 'update'])->name('leaves.update');
    Route::delete('/leaves/{id}', [LeaveController::class, 'destroy'])->name('leaves.destroy');
    Route::get('/leaves/report', [LeaveController::class, 'report'])->name('leaves.report');

    // รายงานเวลาปฏิบัติงานรายเดือน
    Route::get('/attendance-reports', [AttendanceReportController::class, 'index'])->name('attendance.report');

    // หน้าข้อมูลผู้ลงทะเบียนในเครื่องสแกนนิ้ว (emp_hikusers)
    Route::get('/hik-users', [HikUserController::class, 'index'])->name('hik_users.index');

    // หน้าข้อมูลผู้ลงทะเบียนในเครื่องสแกนนิ้ว (emp_hikusers)
    Route::get('/hik-users', [HikUserController::class, 'index'])->name('hik_users.index');
    Route::post('/hik-users/import', [HikUserController::class, 'importExcel'])->name('hik_users.import');
    Route::get('/hik-users/template', [HikUserController::class, 'downloadTemplate'])->name('hik_users.template');

// หน้าหลักข้อมูลกลุ่มงาน / งาน (แผนก)
    Route::get('/organization', [OrganizationController::class, 'index'])->name('organization.index');

    // จัดการกลุ่มงาน (emp_workgroup)
    Route::post('/organization/workgroup', [OrganizationController::class, 'storeWorkgroup'])->name('organization.workgroup.store');
    Route::put('/organization/workgroup/{workgroup_id}', [OrganizationController::class, 'updateWorkgroup'])->name('organization.workgroup.update');
    Route::delete('/organization/workgroup/{workgroup_id}', [OrganizationController::class, 'destroyWorkgroup'])->name('organization.workgroup.destroy');

    // จัดการงาน/แผนก (emp_department)
    Route::post('/organization/department', [OrganizationController::class, 'storeDepartment'])->name('organization.department.store');
    Route::put('/organization/department/{dep_id}', [OrganizationController::class, 'updateDepartment'])->name('organization.department.update');
    Route::delete('/organization/department/{dep_id}', [OrganizationController::class, 'destroyDepartment'])->name('organization.department.destroy');

    // หน้าจัดการข้อมูลตำแหน่ง (emp_position)
    Route::get('/organization/position', [OrganizationController::class, 'positionIndex'])->name('organization.position.index');
    Route::post('/organization/position', [OrganizationController::class, 'storePosition'])->name('organization.position.store');
    Route::put('/organization/position/{pos_id}', [OrganizationController::class, 'updatePosition'])->name('organization.position.update');
    Route::delete('/organization/position/{pos_id}', [OrganizationController::class, 'destroyPosition'])->name('organization.position.destroy');

    // 1. จัดการผู้ใช้งานระบบ
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::put('/users/{id}', [UserManagementController::class, 'update'])->name('users.update');
    Route::patch('/users/{id}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::post('/users/{id}/reset-2fa', [UserManagementController::class, 'reset2fa'])->name('users.reset-2fa');
    Route::delete('/users/{id}', [UserManagementController::class, 'destroy'])->name('users.destroy');

    // 2. รายการเข้าใช้งานระบบ (emp_staff_event_logs)
    Route::get('/user-logs', [UserManagementController::class, 'eventLogs'])->name('user-logs.index');

    // 3. ตั้งค่า 2FA verify (Google Authenticator)
    Route::get('/2fa/setup', [AuthController::class, 'show2faSetup'])->name('2fa.setup');
    Route::post('/2fa/enable', [AuthController::class, 'enable2fa'])->name('2fa.enable');
    Route::post('/2fa/disable', [AuthController::class, 'disable2fa'])->name('2fa.disable');

    // ต่ออายุ Session และอัปเดต last_activity_time
    Route::post('/session/ping', function (Request $request) {
        $request->session()->put('last_activity_time', time());

        return response()->json([
            'status'      => 'alive',
            'server_time' => now()->toDateTimeString(),
        ]);
    })->name('session.ping');
});
