Markdown
<div align="center">

  <!-- Banner Header -->
  <img src="https://capsule-render.vercel.app/api?type=waving&color=0:064e3b,50:059669,100:10b981&height=180&section=header&text=PBH%20Check-in%20System&fontSize=42&fontColor=ffffff&fontAlignY=38&desc=ระบบบริหารจัดการข้อมูลบุคลากรและตรวจสอบเวลาปฏิบัติงาน&descSize=18&descAlignY=62" width="100%" alt="PBH Check-in System Banner" />

  <br/>

  <!-- Tech Stack Badges (Pill Style) -->
  <p>
    <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13" /></a>
    <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.3%20%7C%208.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+" /></a>
    <a href="https://www.postgresql.org"><img src="https://img.shields.io/badge/PostgreSQL-16-4169E1?style=for-the-badge&logo=postgresql&logoColor=white" alt="PostgreSQL" /></a>
    <a href="https://tailwindcss.com"><img src="https://img.shields.io/badge/Tailwind_CSS-Vite-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS" /></a>
    <a href="https://ubuntu.com"><img src="https://img.shields.io/badge/Ubuntu-24.04_LTS-E95420?style=for-the-badge&logo=ubuntu&logoColor=white" alt="Ubuntu 24.04" /></a>
    <a href="https://httpd.apache.org"><img src="https://img.shields.io/badge/Apache-2.4.58-D22128?style=for-the-badge&logo=apache&logoColor=white" alt="Apache 2.4" /></a>
  </p>

  <!-- Quick Navigation Menu -->
  <p>
    <a href="#-เทคโนโลยีหลัก-tech-stack"><strong>เทคโนโลยีหลัก</strong></a> •
    <a href="#-การติดตั้งบนเครื่องพัฒนา-local-dev"><strong>การติดตั้ง (Local)</strong></a> •
    <a href="#-การคอมไพล์และแยกไฟล์ขึ้น-production"><strong>การแยก Asset ขึ้น Host</strong></a> •
    <a href="#-การตั้งค่า-ubuntu-server--apache"><strong>ตั้งค่า Server</strong></a> •
    <a href="#-การแก้ไขปัญหาที่พบบ่อย-troubleshooting"><strong>แก้ปัญหา (FAQ)</strong></a>
  </p>

</div>

---

## 🚀 เทคโนโลยีหลัก (Tech Stack)

| หมวดหมู่ | เทคโนโลยี / เครื่องมือ | รายละเอียดการทำงาน |
| :--- | :--- | :--- |
| **Backend Framework** | `Laravel 13` | รองรับ PHP 8.4 (Dev) และปรับจูน Compatibility ให้รันบน PHP 8.3 (Host) |
| **Database** | `PostgreSQL` (`pbh_checkin_users`) | จัดเก็บข้อมูลบุคลากร (`emp_employee`) และฟังก์ชันจับคู่ `sync_employee_hik_ids()` |
| **Excel Processing** | `phpoffice/phpspreadsheet` | นำเข้าข้อมูลบุคลากรแบบ Upsert และส่งออกรายงาน (ต้องเปิด `ext-gd`, `ext-zip`) |
| **Frontend UI** | `Blade` + `Tailwind CSS` + `Lucide` | จัดการข้อมูลบุคลากรผ่าน Modal UI ภายในหน้าเดียว ลดการโหลดหน้าใหม่ |
| **Web Server** | `Ubuntu 24.04` + `Apache 2.4` | แยกโฟลเดอร์ Code ออกจาก Public Root พร้อม `Alias` และ `FallbackResource` |

---

## 💻 การติดตั้งบนเครื่องพัฒนา (Local Dev)

> [!TIP]
> ตรวจสอบให้แน่ใจว่าในไฟล์ `php.ini` บนเครื่องพัฒนาได้เปิดใช้งาน `extension=pdo_pgsql`, `extension=pgsql`, `extension=gd` และ `extension=zip` เรียบร้อยแล้ว

<table>
<tr>
<td width="50%" valign="top">

### 1️⃣ โคลนโปรเจกต์และติดตั้งแพ็กเกจ
```bash
git clone [https://github.com/lycanknu-oss/checkin-app.git](https://github.com/lycanknu-oss/checkin-app.git)
cd checkin-app
composer install
npm install
2️⃣ ตั้งค่า .env และรันเซิร์ฟเวอร์
Bash
cp .env.example .env
php artisan key:generate
npm run dev
php artisan serve
📦 การคอมไพล์และแยกไฟล์ขึ้น Production
เพื่อความปลอดภัยสูงสุด ระบบจะแยกซอร์สโค้ดหลัก (checkin-app) ไว้นอก Web Root และนำเฉพาะไฟล์ที่ Build แล้วใน public ไปให้บริการ

โครงสร้างโฟลเดอร์เป้าหมายบน Server
Plaintext
/var/www/html/pb-checkin/
├── 🔒 checkin-app/       <-- โค้ดหลักของ Laravel (ซ่อนจากภายนอก 100%)
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── vendor/           <-- คอมไพล์แบบ --no-dev สำหรับ PHP 8.3
│   └── .env
└── 🌐 public/            <-- โฟลเดอร์สาธารณะที่ผูกกับ Apache Alias (/pb-checkin)
    ├── build/            <-- ไฟล์ CSS/JS ที่คอมไพล์จาก Vite
    ├── storage -> ...    <-- Symlink ชี้ไปยัง storage/app/public
    └── index.php
คำสั่ง Build และคัดลอกแยกโฟลเดอร์ (Windows PowerShell)
PowerShell
# 1. คอมไพล์ Asset (Vite) และจัดเตรียม Vendor สำหรับ PHP 8.3
npm run build
composer install --no-dev --optimize-autoloader
php artisan optimize:clear

# 2. แยกโฟลเดอร์ checkin-app (ตัด .git, node_modules และไฟล์ทดสอบออก)
robocopy "D:\AppData\checkin-app" "D:\deploy\checkin-app" /E /XD .git .github .vscode node_modules public tests storage\logs storage\framework\cache\data storage\framework\sessions storage\framework\views /XF .gitignore .gitattributes .editorconfig package.json package-lock.json vite.config.js phpunit.xml *.log

# 3. สร้างโฟลเดอร์ว่างที่จำเป็นใน storage
New-Item -ItemType Directory -Force -Path "D:\deploy\checkin-app\storage\logs","D:\deploy\checkin-app\storage\framework\cache\data","D:\deploy\checkin-app\storage\framework\sessions","D:\deploy\checkin-app\storage\framework\views","D:\deploy\checkin-app\storage\app\public"

# 4. แยกโฟลเดอร์ public
robocopy "D:\AppData\checkin-app\public" "D:\deploy\public" /E /XF hot
ปรับแก้พาธใน D:\deploy\public\index.php
[!IMPORTANT]
ต้องปรับพาธทั้ง 3 จุดใน index.php ให้ชี้ไปยังโฟลเดอร์ ../checkin-app ที่อยู่ระดับเดียวกันบน Server

PHP
if (file_exists($maintenance = __DIR__.'/../checkin-app/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../checkin-app/vendor/autoload.php';

$app = require_once __DIR__.'/../checkin-app/bootstrap/app.php';$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
⚙️ การตั้งค่า Ubuntu Server & Apache
ข้อมูลโค้ด
APP_NAME="ระบบลงเวลาปฏิบัติงาน"
APP_ENV=production
APP_KEY=base64:YOUR_APP_KEY
APP_DEBUG=false
APP_TIMEZONE=Asia/Bangkok
APP_URL=[https://10.0.0.134/pb-checkin](https://10.0.0.134/pb-checkin)

DB_CONNECTION=pgsql
DB_HOST=10.0.0.134
DB_PORT=5432
DB_DATABASE=pbh_checkin_users
DB_USERNAME=postgres
DB_PASSWORD=your_password

SESSION_DRIVER=file
CACHE_STORE=file
SESSION_SECURE_COOKIE=true
Bash
# กำหนดเจ้าของโฟลเดอร์ให้ Apache (www-data) เขียน Log และ Cache ได้
chown -R www-data:www-data /var/www/html/pb-checkin/checkin-app/storage /var/www/html/pb-checkin/checkin-app/bootstrap/cache
chmod -R 775 /var/www/html/pb-checkin/checkin-app/storage /var/www/html/pb-checkin/checkin-app/bootstrap/cache

# สร้าง Symlink สำหรับเปิดดูไฟล์แนบ
ln -s /var/www/html/pb-checkin/checkin-app/storage/app/public /var/www/html/pb-checkin/public/storage
ใช้ FallbackResource เพื่อป้องกันปัญหา Redirect Loop (AH00124) เมื่อรันผ่าน Sub-path /pb-checkin:

Apache
Alias /pb-checkin /var/www/html/pb-checkin/public

<Directory /var/www/html/pb-checkin/public>
    Options -Indexes +FollowSymLinks
    AllowOverride None
    Require all granted

    DirectoryIndex index.php
    FallbackResource /pb-checkin/index.php
</Directory>
เปิดใช้งาน Configuration และรีสตาร์ต Apache:

Bash
a2enconf pb-checkin
systemctl restart apache2
php /var/www/html/pb-checkin/checkin-app/artisan config:clear
🛠️ การแก้ไขปัญหาที่พบบ่อย (Troubleshooting)
[!WARNING]
Error: SQLSTATE[23505]: Unique violation: duplicate key value violates unique constraint "emp_employee_pkey1"
เกิดจาก Sequence ของคอลัมน์ emp_id ไม่อัปเดตหลังการ Import ข้อมูลตั้งต้น ให้รันคำสั่ง SQL นี้ใน PostgreSQL:

SQL
SELECT setval(
    pg_get_serial_sequence('"public"."emp_employee"', 'emp_id'),
    COALESCE((SELECT MAX("emp_id") FROM "public"."emp_employee"), 0) + 1,
    false
);
[!NOTE]
Error: Class "ZipArchive" not found หรือนำเข้าไฟล์ Excel ไม่ได้
ตรวจสอบไฟล์ php.ini บนเครื่อง Server (/etc/php/8.3/fpm/php.ini หรือ cli/php.ini) ว่าเปิดใช้งาน extension=gd, extension=zip และ extension=pdo_pgsql แล้วสั่ง systemctl restart php8.3-fpm

อัปเดตไฟล์ README.md ขึ้น GitHub ได้ทันทีด้วยคำสั่ง:

PowerShell
git add README.md
git commit -m "docs: enhance README layout with badges, callouts, and deployment guide"
git push
