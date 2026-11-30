<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class HikUserController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today()->toDateString();

        $workgroups = DB::table('emp_hikusers')
            ->whereNotNull('workgroup_name')
            ->where('workgroup_name', '!=', '')
            ->distinct()
            ->orderBy('workgroup_name')
            ->pluck('workgroup_name');

        $departments = DB::table('emp_hikusers')
            ->whereNotNull('dep_name')
            ->where('dep_name', '!=', '')
            ->when($request->filled('workgroup_name'), function ($q) use ($request) {
                $q->where('workgroup_name', $request->workgroup_name);
            })
            ->distinct()
            ->orderBy('dep_name')
            ->pluck('dep_name');

        $userTypes = DB::table('emp_hikusers')
            ->whereNotNull('user_type')
            ->where('user_type', '!=', '')
            ->distinct()
            ->orderBy('user_type')
            ->pluck('user_type');

        $latestLogsSub = DB::table('emp_log_access')
            ->select('hik_id', DB::raw('MAX(access_datetime) as last_access'))
            ->groupBy('hik_id');

        $baseQuery = DB::table('emp_hikusers as h')
            ->leftJoin('emp_employee as e', 'h.hik_id', '=', 'e.hik_id')
            ->leftJoinSub($latestLogsSub, 'log', function ($join) {
                $join->on('h.hik_id', '=', 'log.hik_id');
            });

        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $baseQuery->where(function ($q) use ($search) {
                $q->where('h.hik_id', 'ILIKE', $search)
                  ->orWhere('h.fname', 'ILIKE', $search)
                  ->orWhere('h.lname', 'ILIKE', $search)
                  ->orWhere('h.card', 'ILIKE', $search);
            });
        }

        if ($request->filled('workgroup_name')) {
            $baseQuery->where('h.workgroup_name', $request->workgroup_name);
        }

        if ($request->filled('dep_name')) {
            $baseQuery->where('h.dep_name', $request->dep_name);
        }

        if ($request->filled('user_type')) {
            $baseQuery->where('h.user_type', $request->user_type);
        }

        if ($request->filled('link_status')) {
            if ($request->link_status === 'connected') {
                $baseQuery->whereNotNull('e.emp_id');
            } elseif ($request->link_status === 'unconnected') {
                $baseQuery->whereNull('e.emp_id');
            }
        }

        $totalHikUsers = (clone $baseQuery)->count('h.hik_id');
        $connectedCount = (clone $baseQuery)->whereNotNull('e.emp_id')->count('h.hik_id');
        $unconnectedCount = (clone $baseQuery)->whereNull('e.emp_id')->count('h.hik_id');
        $activeTodayCount = (clone $baseQuery)->whereDate('log.last_access', $today)->count('h.hik_id');

        $hikUsers = (clone $baseQuery)
            ->select(
                'h.hik_id',
                'h.fname',
                'h.lname',
                'h.workgroup_name',
                'h.dep_name',
                'h.user_type',
                'e.emp_id',
                'e.pname as emp_pname',
                'e.fname as emp_fname',
                'e.lname as emp_lname',
                'log.last_access'
            )
            ->orderBy('h.hik_id', 'asc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.hik_users.index', compact(
            'totalHikUsers',
            'connectedCount',
            'unconnectedCount',
            'activeTodayCount',
            'workgroups',
            'departments',
            'userTypes',
            'hikUsers'
        ));
    }

    /**
     * นำเข้าข้อมูลลงทะเบียนจาก Excel อ้างอิง hik_id (มี -> Update, ไม่มี -> Insert)
     * จากนั้นรัน PostgreSQL Function: public.sync_employee_hik_ids()
     */
    public function importExcel(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ], [
            'excel_file.required' => 'กรุณาเลือกไฟล์ Excel ที่ต้องการนำเข้า',
            'excel_file.mimes'    => 'รองรับเฉพาะไฟล์นามสกุล .xlsx, .xls หรือ .csv เท่านั้น',
            'excel_file.max'      => 'ขนาดไฟล์ต้องไม่เกิน 10MB',
        ]);

        try {
            $file = $request->file('excel_file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            if (count($rows) < 2) {
                return back()->with('swal_error', 'ไม่พบข้อมูลรายการในไฟล์ Excel (ต้องมีแถวหัวตารางและข้อมูลอย่างน้อย 1 แถว)');
            }

            // แปลงแถวหัวตาราง (Row 1) เป็นตัวพิมพ์เล็กเพื่อจับคู่คอลัมน์อัตโนมัติ
            $headerRow = array_shift($rows);
            $colMap = [];
            foreach ($headerRow as $colLetter => $colTitle) {
                $cleanTitle = mb_strtolower(trim((string) $colTitle));
                $colMap[$cleanTitle] = $colLetter;
            }

            // ตรวจสอบว่ามีคอลัมน์ hik_id หรือไม่ (รองรับทั้ง hik_id, person id, id, รหัสบุคคล)
            $hikCol = $colMap['hik_id'] ?? $colMap['person id'] ?? $colMap['id'] ?? $colMap['รหัสบุคคล'] ?? 'A';

            $insertedCount = 0;
            $updatedCount  = 0;
            $skippedCount  = 0;

            DB::beginTransaction();

            foreach ($rows as $row) {
                $hikId = trim((string) ($row[$hikCol] ?? ''));
                if ($hikId === '') {
                    $skippedCount++;
                    continue;
                }

                // ดึงค่าตามชื่อคอลัมน์ (รองรับทั้งชื่อฟิลด์ DB และหัวตารางภาษาไทย/HikCentral)
                $fname         = $this->getCellValue($row, $colMap, ['fname', 'first name', 'ชื่อ'], 'B');
                $lname         = $this->getCellValue($row, $colMap, ['lname', 'last name', 'นามสกุล'], 'C');
                $workgroupName = $this->getCellValue($row, $colMap, ['workgroup_name', 'workgroup', 'กลุ่มงาน'], 'D');
                $depName       = $this->getCellValue($row, $colMap, ['dep_name', 'department', 'งาน', 'แผนก'], 'E');
                $userType      = $this->getCellValue($row, $colMap, ['user_type', 'person type', 'ประเภท'], 'F');
                $office        = $this->getCellValue($row, $colMap, ['office', 'หน่วยงาน'], null);
                $card          = $this->getCellValue($row, $colMap, ['card', 'card no', 'เลขบัตร'], null);
                $gender        = $this->getCellValue($row, $colMap, ['gender', 'เพศ'], null);
                $posName       = $this->getCellValue($row, $colMap, ['pos_name', 'position', 'ตำแหน่ง'], null);
                $email         = $this->getCellValue($row, $colMap, ['email', 'อีเมล'], null);
                $phone         = $this->getCellValue($row, $colMap, ['phone', 'เบอร์โทร'], null);

                $existing = DB::table('emp_hikusers')->where('hik_id', $hikId)->first();

                if ($existing) {
                    // มี hik_id อยู่แล้ว -> อัปเดตข้อมูล (คงค่าเดิมไว้หากในไฟล์ Excel ช่องนั้นว่าง)
                    DB::table('emp_hikusers')
                        ->where('hik_id', $hikId)
                        ->update([
                            'fname'          => $fname !== null ? $fname : $existing->fname,
                            'lname'          => $lname !== null ? $lname : $existing->lname,
                            'workgroup_name' => $workgroupName !== null ? $workgroupName : $existing->workgroup_name,
                            'dep_name'       => $depName !== null ? $depName : $existing->dep_name,
                            'user_type'      => $userType !== null ? $userType : $existing->user_type,
                            'office'         => $office !== null ? $office : $existing->office,
                            'card'           => $card !== null ? $card : $existing->card,
                            'gender'         => $gender !== null ? $gender : $existing->gender,
                            'pos_name'       => $posName !== null ? $posName : $existing->pos_name,
                            'email'          => $email !== null ? $email : $existing->email,
                            'phone'          => $phone !== null ? $phone : $existing->phone,
                            'd_update'       => now(),
                        ]);
                    $updatedCount++;
                } else {
                    // ยังไม่มี hik_id -> Insert ใหม่
                    DB::table('emp_hikusers')->insert([
                        'hik_id'         => $hikId,
                        'fname'          => $fname,
                        'lname'          => $lname,
                        'workgroup_name' => $workgroupName,
                        'dep_name'       => $depName,
                        'user_type'      => $userType,
                        'office'         => $office,
                        'card'           => $card,
                        'gender'         => $gender,
                        'pos_name'       => $posName,
                        'email'          => $email,
                        'phone'          => $phone,
                        'date_register'  => Carbon::today()->toDateString(),
                        'd_update'       => now(),
                    ]);
                    $insertedCount++;
                }
            }

            // เรียกใช้ PostgreSQL Stored Function: sync_employee_hik_ids() หลังนำเข้าเสร็จสิ้น
            $syncResult = DB::selectOne('SELECT "public"."sync_employee_hik_ids"() AS synced_count');
            $syncedEmployeeCount = (int) ($syncResult->synced_count ?? 0);

            DB::commit();

            // บันทึก Activity Log
            if (Schema::hasTable('emp_acctivity_logs')) {
                DB::table('emp_acctivity_logs')->insert([
                    'emp_id'      => null,
                    'event'       => 'IMPORT_HIK_USERS_EXCEL',
                    'action'      => json_encode([
                        'file_name'       => $file->getClientOriginalName(),
                        'inserted'        => $insertedCount,
                        'updated'         => $updatedCount,
                        'skipped'         => $skippedCount,
                        'synced_employee' => $syncedEmployeeCount,
                        'actor_id'        => Auth::id(),
                    ], JSON_UNESCAPED_UNICODE),
                    'ip'          => $request->ip(),
                    'device'      => $request->userAgent(),
                    'date_create' => now(),
                    'date_update' => now(),
                ]);
            }

            $summaryMsg = "นำเข้าสำเร็จ: เพิ่มใหม่ {$insertedCount} รายการ, อัปเดต {$updatedCount} รายการ และจับคู่บุคลากรเพิ่ม {$syncedEmployeeCount} รายการ";
            return redirect()->route('admin.hik_users.index')->with('swal_success', $summaryMsg);

        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('swal_error', 'เกิดข้อผิดพลาดในการนำเข้าไฟล์ Excel: ' . $e->getMessage());
        }
    }

    /**
     * ดาวน์โหลดไฟล์ต้นแบบ Excel (.xlsx) สำหรับนำเข้าข้อมูลผู้ลงทะเบียน
     */
    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('hik_users_template');

        $headers = [
            'hik_id', 'fname', 'lname', 'workgroup_name', 'dep_name',
            'user_type', 'office', 'card', 'gender', 'pos_name', 'email', 'phone'
        ];

        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '1', $header);
            $sheet->getStyle($col . '1')->getFont()->setBold(true);
            $sheet->getColumnDimension($col)->setAutoSize(true);
            $col++;
        }

        // ตัวอย่างข้อมูลแถวที่ 2 (กำหนด hik_id เป็น String ป้องกันเลข 0 นำหน้าหาย)
        $sheet->setCellValueExplicit('A2', '000101', DataType::TYPE_STRING);
        $sheet->setCellValue('B2', 'สมชาย');
        $sheet->setCellValue('C2', 'ใจดี');
        $sheet->setCellValue('D2', 'กลุ่มงานบริหารทั่วไป');
        $sheet->setCellValue('E2', 'งานเทคโนโลยีสารสนเทศ');
        $sheet->setCellValue('F2', 'ข้าราชการ');
        $sheet->setCellValue('G2', 'รพ.พิบูลมังสาหาร');
        $sheet->setCellValueExplicit('H2', '1234567890', DataType::TYPE_STRING);
        $sheet->setCellValue('I2', 'ชาย');
        $sheet->setCellValue('J2', 'นักวิชาการคอมพิวเตอร์');
        $sheet->setCellValue('K2', 'somchai@example.com');
        $sheet->setCellValueExplicit('L2', '0812345678', DataType::TYPE_STRING);

        $writer = new Xlsx($spreadsheet);
        $fileName = 'template_import_hik_users.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Helper อ่านค่าคอลัมน์จาก Excel ตามชื่อหัวตารางหรือตำแหน่งคอลัมน์สำรอง
     */
    private function getCellValue(array $row, array $colMap, array $possibleNames, ?string $fallbackCol): ?string
    {
        foreach ($possibleNames as $name) {
            if (isset($colMap[$name])) {
                $val = trim((string) ($row[$colMap[$name]] ?? ''));
                return $val !== '' ? $val : null;
            }
        }

        if ($fallbackCol && isset($row[$fallbackCol])) {
            $val = trim((string) $row[$fallbackCol]);
            return $val !== '' ? $val : null;
        }

        return null;
    }
}
