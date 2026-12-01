<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrganizationController extends Controller
{
    public function index()
    {
        // 1. ดึงข้อมูลกลุ่มงาน (emp_workgroup) พร้อมนับจำนวนบุคลากร
        $workgroups = DB::table('emp_workgroup as w')
            ->leftJoin('emp_employee as e', 'w.workgroup_id', '=', 'e.workgroup_id')
            ->select(
                'w.workgroup_id',
                'w.workgroup_name',
                DB::raw('COUNT(e.emp_id) as emp_count')
            )
            ->groupBy('w.workgroup_id', 'w.workgroup_name')
            ->orderBy('w.workgroup_id', 'asc')
            ->get();

        // 2. ดึงข้อมูลงาน/แผนก (emp_department) เชื่อมกับกลุ่มงานและนับจำนวนบุคลากร
        $departments = DB::table('emp_department as d')
            ->leftJoin('emp_workgroup as w', 'd.workgroup_id', '=', 'w.workgroup_id')
            ->leftJoin('emp_employee as e', 'd.dep_id', '=', 'e.dep_id')
            ->select(
                'd.dep_id',
                'd.dep_name',
                'd.workgroup_id',
                'w.workgroup_name',
                DB::raw('COUNT(e.emp_id) as emp_count')
            )
            ->groupBy('d.dep_id', 'd.dep_name', 'd.workgroup_id', 'w.workgroup_name')
            ->orderBy('d.dep_id', 'asc')
            ->get();

        return view('admin.organization.index', compact('workgroups', 'departments'));
    }

    // ==================== กลุ่มงาน (emp_workgroup) ====================

    public function storeWorkgroup(Request $request)
    {
        $request->validate([
            'workgroup_name' => ['required', 'string', 'max:150', 'unique:emp_workgroup,workgroup_name'],
        ], [
            'workgroup_name.required' => 'กรุณากรอกชื่อกลุ่มงาน',
            'workgroup_name.unique'   => 'ชื่อกลุ่มงานนี้มีอยู่ในระบบแล้ว',
        ]);

        DB::transaction(function () use ($request) {
            $name = trim($request->workgroup_name);
            $id = DB::table('emp_workgroup')->insertGetId([
                'workgroup_name' => $name,
            ], 'workgroup_id');

            $this->writeActivityLog('CREATE_WORKGROUP', [
                'actor_id'  => Auth::id(),
                'record_id' => $id,
                'data'      => [
                    'workgroup_id'   => $id,
                    'workgroup_name' => $name,
                ],
            ]);
        });

        return back()->with('swal_success', 'เพิ่มข้อมูลกลุ่มงานเรียบร้อยแล้ว')->with('active_tab', 'workgroup');
    }

    public function updateWorkgroup(Request $request, $workgroup_id)
    {
        $request->validate([
            'workgroup_name' => ['required', 'string', 'max:150', "unique:emp_workgroup,workgroup_name,{$workgroup_id},workgroup_id"],
        ], [
            'workgroup_name.required' => 'กรุณากรอกชื่อกลุ่มงาน',
            'workgroup_name.unique'   => 'ชื่อกลุ่มงานนี้มีอยู่ในระบบแล้ว',
        ]);

        DB::transaction(function () use ($request, $workgroup_id) {
            $old = DB::table('emp_workgroup')->where('workgroup_id', $workgroup_id)->first();
            $newName = trim($request->workgroup_name);

            DB::table('emp_workgroup')
                ->where('workgroup_id', $workgroup_id)
                ->update(['workgroup_name' => $newName]);

            // อัปเดตชื่อกลุ่มงานใน emp_employee ให้ตรงกัน
            DB::table('emp_employee')
                ->where('workgroup_id', $workgroup_id)
                ->update(['workgroup_name' => $newName]);

            $this->writeActivityLog('UPDATE_WORKGROUP', [
                'actor_id' => Auth::id(),
                'before'   => [
                    'workgroup_id'   => (int) $workgroup_id,
                    'workgroup_name' => $old->workgroup_name ?? null,
                ],
                'after'    => [
                    'workgroup_id'   => (int) $workgroup_id,
                    'workgroup_name' => $newName,
                ],
            ]);
        });

        return back()->with('swal_success', 'แก้ไขข้อมูลกลุ่มงานเรียบร้อยแล้ว')->with('active_tab', 'workgroup');
    }

    public function destroyWorkgroup($workgroup_id)
    {
        $workgroup = DB::table('emp_workgroup')->where('workgroup_id', $workgroup_id)->first();
        if (!$workgroup) {
            return response()->json(['message' => 'ไม่พบข้อมูลกลุ่มงานที่ต้องการลบ'], 404);
        }

        DB::transaction(function () use ($workgroup_id, $workgroup) {
            $affectedEmployees = DB::table('emp_employee')
                ->where('workgroup_id', $workgroup_id)
                ->pluck('emp_id')
                ->toArray();

            // 1. อัพเดท emp_employee ให้ workgroup_name, workgroup_id เป็น NULL
            DB::table('emp_employee')
                ->where('workgroup_id', $workgroup_id)
                ->update([
                    'workgroup_id'   => null,
                    'workgroup_name' => null,
                ]);

            // 2. ลบข้อมูลออกจาก emp_workgroup
            DB::table('emp_workgroup')
                ->where('workgroup_id', $workgroup_id)
                ->delete();

            // 3. เก็บ log ลงใน emp_acctivity_logs ตามโครงสร้าง JSONB จริง
            $user = Auth::user();
            $this->writeActivityLog('DELETE_WORKGROUP', [
                'deleted_record_id' => (int) $workgroup_id,
                'deleted_data'      => [
                    'workgroup_id'   => (int) $workgroup_id,
                    'workgroup_name' => $workgroup->workgroup_name,
                ],
                'affected_employee_count' => count($affectedEmployees),
                'affected_emp_ids'        => $affectedEmployees,
                'deleted_by_user'         => $user ? [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                ] : null,
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'ลบข้อมูลกลุ่มงานและอัปเดตข้อมูลบุคลากรเรียบร้อยแล้ว',
        ]);
    }

    // ==================== งาน / แผนก (emp_department) ====================

    public function storeDepartment(Request $request)
    {
        $request->validate([
            'dep_name'     => ['required', 'string', 'max:150'],
            'workgroup_id' => ['nullable', 'integer', 'exists:emp_workgroup,workgroup_id'],
        ], [
            'dep_name.required' => 'กรุณากรอกชื่องาน (แผนก)',
        ]);

        DB::transaction(function () use ($request) {
            $name = trim($request->dep_name);
            $wgId = $request->workgroup_id ? (int) $request->workgroup_id : null;

            $id = DB::table('emp_department')->insertGetId([
                'dep_name'     => $name,
                'workgroup_id' => $wgId,
            ], 'dep_id');

            $this->writeActivityLog('CREATE_DEPARTMENT', [
                'actor_id'  => Auth::id(),
                'record_id' => $id,
                'data'      => [
                    'dep_id'       => $id,
                    'dep_name'     => $name,
                    'workgroup_id' => $wgId,
                ],
            ]);
        });

        return back()->with('swal_success', 'เพิ่มข้อมูลงานเรียบร้อยแล้ว')->with('active_tab', 'department');
    }

    public function updateDepartment(Request $request, $dep_id)
    {
        $request->validate([
            'dep_name'     => ['required', 'string', 'max:150'],
            'workgroup_id' => ['nullable', 'integer', 'exists:emp_workgroup,workgroup_id'],
        ], [
            'dep_name.required' => 'กรุณากรอกชื่องาน (แผนก)',
        ]);

        DB::transaction(function () use ($request, $dep_id) {
            $old = DB::table('emp_department')->where('dep_id', $dep_id)->first();
            $newName = trim($request->dep_name);
            $newWgId = $request->workgroup_id ? (int) $request->workgroup_id : null;

            DB::table('emp_department')
                ->where('dep_id', $dep_id)
                ->update([
                    'dep_name'     => $newName,
                    'workgroup_id' => $newWgId,
                ]);

            DB::table('emp_employee')
                ->where('dep_id', $dep_id)
                ->update(['dep_name' => $newName]);

            $this->writeActivityLog('UPDATE_DEPARTMENT', [
                'actor_id' => Auth::id(),
                'before'   => [
                    'dep_id'       => (int) $dep_id,
                    'dep_name'     => $old->dep_name ?? null,
                    'workgroup_id' => $old->workgroup_id ?? null,
                ],
                'after'    => [
                    'dep_id'       => (int) $dep_id,
                    'dep_name'     => $newName,
                    'workgroup_id' => $newWgId,
                ],
            ]);
        });

        return back()->with('swal_success', 'แก้ไขข้อมูลงานเรียบร้อยแล้ว')->with('active_tab', 'department');
    }

    public function destroyDepartment($dep_id)
    {
        $dep = DB::table('emp_department')->where('dep_id', $dep_id)->first();
        if (!$dep) {
            return response()->json(['message' => 'ไม่พบข้อมูลงานที่ต้องการลบ'], 404);
        }

        DB::transaction(function () use ($dep_id, $dep) {
            $affectedEmployees = DB::table('emp_employee')
                ->where('dep_id', $dep_id)
                ->pluck('emp_id')
                ->toArray();

            DB::table('emp_employee')
                ->where('dep_id', $dep_id)
                ->update([
                    'dep_id'   => null,
                    'dep_name' => null,
                ]);

            DB::table('emp_department')->where('dep_id', $dep_id)->delete();

            $user = Auth::user();
            $this->writeActivityLog('DELETE_DEPARTMENT', [
                'deleted_record_id' => (int) $dep_id,
                'deleted_data'      => [
                    'dep_id'       => (int) $dep_id,
                    'dep_name'     => $dep->dep_name,
                    'workgroup_id' => $dep->workgroup_id,
                ],
                'affected_employee_count' => count($affectedEmployees),
                'affected_emp_ids'        => $affectedEmployees,
                'deleted_by_user'         => $user ? [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                ] : null,
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'ลบข้อมูลงานและอัปเดตข้อมูลบุคลากรเรียบร้อยแล้ว',
        ]);
    }

    /**
     * บันทึกข้อมูลลงตาราง emp_acctivity_logs ตามโครงสร้างคอลัมน์จริงใน PostgreSQL
     */
    private function writeActivityLog(string $event, array $actionData, ?int $empId = null): void
    {
        $now = now();

        DB::table('emp_acctivity_logs')->insert([
            'emp_id'      => $empId,
            'event'       => $event,
            'action'      => json_encode($actionData, JSON_UNESCAPED_UNICODE),
            'ip'          => request()->ip(),
            'device'      => request()->userAgent(),
            'date_create' => $now,
            'date_update' => $now,
        ]);
    }

    // ==================== ตำแหน่ง (emp_position) ====================

    public function positionIndex()
    {
        // ดึงข้อมูลตำแหน่ง พร้อมนับจำนวนบุคลากรที่ถือตำแหน่งนั้นๆ
        $positions = DB::table('emp_position as p')
            ->leftJoin('emp_employee as e', 'p.pos_id', '=', 'e.pos_id')
            ->select(
                'p.pos_id',
                'p.pos_name',
                'p.pos_group_id',
                'p.pos_group_name',
                DB::raw('COUNT(e.emp_id) as emp_count')
            )
            ->groupBy('p.pos_id', 'p.pos_name', 'p.pos_group_id', 'p.pos_group_name')
            ->orderBy('p.pos_id', 'asc')
            ->get();

        // ดึงรายชื่อสายงาน/กลุ่มตำแหน่งที่มีอยู่แล้ว เพื่อนำไปทำตัวเลือก (Datalist / Select)
        $posGroups = DB::table('emp_position')
            ->select('pos_group_id', 'pos_group_name')
            ->whereNotNull('pos_group_name')
            ->where('pos_group_name', '!=', '')
            ->distinct()
            ->orderBy('pos_group_id', 'asc')
            ->get();

        return view('admin.organization.position', compact('positions', 'posGroups'));
    }

    public function storePosition(Request $request)
    {
        $request->validate([
            'pos_name'       => ['required', 'string', 'max:150', 'unique:emp_position,pos_name'],
            'pos_group_id'   => ['nullable', 'integer'],
            'pos_group_name' => ['nullable', 'string', 'max:150'],
        ], [
            'pos_name.required' => 'กรุณากรอกชื่อตำแหน่ง',
            'pos_name.unique'   => 'ชื่อตำแหน่งนี้มีอยู่ในระบบแล้ว',
        ]);

        DB::transaction(function () use ($request) {
            $posName      = trim($request->pos_name);
            $posGroupId   = $request->pos_group_id ? (int) $request->pos_group_id : null;
            $posGroupName = $request->pos_group_name ? trim($request->pos_group_name) : null;

            $id = DB::table('emp_position')->insertGetId([
                'pos_name'       => $posName,
                'pos_group_id'   => $posGroupId,
                'pos_group_name' => $posGroupName,
            ], 'pos_id');

            $this->writeActivityLog('CREATE_POSITION', [
                'actor_id'  => Auth::id(),
                'record_id' => $id,
                'data'      => [
                    'pos_id'         => $id,
                    'pos_name'       => $posName,
                    'pos_group_id'   => $posGroupId,
                    'pos_group_name' => $posGroupName,
                ],
            ]);
        });

        return back()->with('swal_success', 'เพิ่มข้อมูลตำแหน่งเรียบร้อยแล้ว');
    }

    public function updatePosition(Request $request, $pos_id)
    {
        $request->validate([
            'pos_name'       => ['required', 'string', 'max:150', "unique:emp_position,pos_name,{$pos_id},pos_id"],
            'pos_group_id'   => ['nullable', 'integer'],
            'pos_group_name' => ['nullable', 'string', 'max:150'],
        ], [
            'pos_name.required' => 'กรุณากรอกชื่อตำแหน่ง',
            'pos_name.unique'   => 'ชื่อตำแหน่งนี้มีอยู่ในระบบแล้ว',
        ]);

        DB::transaction(function () use ($request, $pos_id) {
            $old          = DB::table('emp_position')->where('pos_id', $pos_id)->first();
            $newName      = trim($request->pos_name);
            $newGroupId   = $request->pos_group_id ? (int) $request->pos_group_id : null;
            $newGroupName = $request->pos_group_name ? trim($request->pos_group_name) : null;

            DB::table('emp_position')
                ->where('pos_id', $pos_id)
                ->update([
                    'pos_name'       => $newName,
                    'pos_group_id'   => $newGroupId,
                    'pos_group_name' => $newGroupName,
                ]);

            // ซิงก์ชื่อตำแหน่งใน emp_employee ให้ตรงกัน
            DB::table('emp_employee')
                ->where('pos_id', $pos_id)
                ->update(['pos_name' => $newName]);

            $this->writeActivityLog('UPDATE_POSITION', [
                'actor_id' => Auth::id(),
                'before'   => [
                    'pos_id'         => (int) $pos_id,
                    'pos_name'       => $old->pos_name ?? null,
                    'pos_group_id'   => $old->pos_group_id ?? null,
                    'pos_group_name' => $old->pos_group_name ?? null,
                ],
                'after'    => [
                    'pos_id'         => (int) $pos_id,
                    'pos_name'       => $newName,
                    'pos_group_id'   => $newGroupId,
                    'pos_group_name' => $newGroupName,
                ],
            ]);
        });

        return back()->with('swal_success', 'แก้ไขข้อมูลตำแหน่งเรียบร้อยแล้ว');
    }

    public function destroyPosition($pos_id)
    {
        $position = DB::table('emp_position')->where('pos_id', $pos_id)->first();
        if (!$position) {
            return response()->json(['message' => 'ไม่พบข้อมูลตำแหน่งที่ต้องการลบ'], 404);
        }

        DB::transaction(function () use ($pos_id, $position) {
            $affectedEmployees = DB::table('emp_employee')
                ->where('pos_id', $pos_id)
                ->pluck('emp_id')
                ->toArray();

            // 1. อัปเดต emp_employee ให้ pos_id, pos_name เป็น NULL
            DB::table('emp_employee')
                ->where('pos_id', $pos_id)
                ->update([
                    'pos_id'   => null,
                    'pos_name' => null,
                ]);

            // 2. ลบข้อมูลออกจาก emp_position
            DB::table('emp_position')
                ->where('pos_id', $pos_id)
                ->delete();

            // 3. บันทึก Log ลง emp_acctivity_logs
            $user = Auth::user();
            $this->writeActivityLog('DELETE_POSITION', [
                'deleted_record_id' => (int) $pos_id,
                'deleted_data'      => [
                    'pos_id'         => (int) $pos_id,
                    'pos_name'       => $position->pos_name,
                    'pos_group_id'   => $position->pos_group_id,
                    'pos_group_name' => $position->pos_group_name,
                ],
                'affected_employee_count' => count($affectedEmployees),
                'affected_emp_ids'        => $affectedEmployees,
                'deleted_by_user'         => $user ? [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                ] : null,
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'ลบข้อมูลตำแหน่งและอัปเดตข้อมูลบุคลากรเรียบร้อยแล้ว',
        ]);
    }
}
