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

// หน้าทั่วไป (Public)
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/search', [DashboardController::class, 'search'])->name('search');
Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
Route::get('/api/departments-by-workgroup', [EmployeeController::class, 'getDepartmentsByWorkgroup'])->name('api.departments');

// ระบบเข้าสู่ระบบสำหรับเจ้าหน้าที่
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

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

});
