Markdown
# ระบบลงเวลาปฏิบัติงาน (PBH Check-in System)

ระบบบริหารจัดการข้อมูลบุคลากรและตรวจสอบเวลาปฏิบัติงาน พัฒนาด้วย **Laravel 13** เชื่อมต่อฐานข้อมูล **PostgreSQL** (`pbh_checkin_users`) และรองรับการนำเข้า/ส่งออกข้อมูล Excel ด้วย **PhpSpreadsheet**

---

## โครงสร้างเทคโนโลยี (Tech Stack)

* **Framework:** Laravel 13 (รองรับ PHP 8.3+ สำหรับ Production และ PHP 8.4 สำหรับ Development)
* **Database:** PostgreSQL (`pbh_checkin_users`)
* **Frontend:** Blade Template, Tailwind CSS (Vite), Lucide Icons
* **Libraries:** `phpoffice/phpspreadsheet` (ต้องเปิดใช้งาน PHP Extensions: `gd`, `zip`, `pdo_pgsql`, `pgsql`)
* **Production Server:** Ubuntu 24.04 LTS, Apache 2.4 (`mod_rewrite`, `mod_fcgid` / `proxy_fcgi`)

---

## การติดตั้งบนเครื่องพัฒนา (Local Development)

1. **โคลนโปรเจกต์และติดตั้ง Dependencies**
   ```bash
   git clone [https://github.com/lycanknu-oss/checkin-app.git](https://github.com/lycanknu-oss/checkin-app.git)
   cd checkin-app
   composer install
   npm install
ตั้งค่าไฟล์สภาพแวดล้อม (.env)

Bash
cp .env.example .env
php artisan key:generate
แก้ไขข้อมูลการเชื่อมต่อฐานข้อมูล PostgreSQL ใน .env:

ข้อมูลโค้ด
DB_CONNECTION=pgsql
DB_HOST=10.0.0.134
DB_PORT=5432
DB_DATABASE=pbh_checkin_users
DB_USERNAME=postgres
DB_PASSWORD=your_password
รันเซิร์ฟเวอร์พัฒนา

Bash
npm run dev
php artisan serve
ขั้นตอน Build และแยกไฟล์ขึ้น Production Server (Ubuntu + Apache)
เพื่อความปลอดภัย ระบบจะแยกโค้ดหลัก (checkin-app) ไว้นอก Public Web Root และนำเฉพาะไฟล์ใน public ไปให้บริการผ่าน Apache Alias (/pb-checkin)

1. เตรียมไฟล์จากเครื่องพัฒนา (Windows PowerShell)
คอมไพล์ Asset (Vite) และจัดเตรียมโฟลเดอร์ vendor สำหรับ PHP 8.3 (ตัด Dev Dependencies และ .git ออก):

PowerShell
# 1. คอมไพล์ CSS/JS และล้างแคชเครื่อง Dev
npm run build
composer install --no-dev --optimize-autoloader
php artisan optimize:clear

# 2. แยกโฟลเดอร์ checkin-app (สำหรับวางนอก Web Root)
robocopy "D:\AppData\checkin-app" "D:\deploy\checkin-app" /E /XD .git .github .vscode node_modules public tests storage\logs storage\framework\cache\data storage\framework\sessions storage\framework\views /XF .gitignore .gitattributes .editorconfig package.json package-lock.json vite.config.js phpunit.xml *.log

# 3. สร้างโครงสร้างโฟลเดอร์ว่างใน storage
New-Item -ItemType Directory -Force -Path "D:\deploy\checkin-app\storage\logs","D:\deploy\checkin-app\storage\framework\cache\data","D:\deploy\checkin-app\storage\framework\sessions","D:\deploy\checkin-app\storage\framework\views","D:\deploy\checkin-app\storage\app\public"

# 4. แยกโฟลเดอร์ public
robocopy "D:\AppData\checkin-app\public" "D:\deploy\public" /E /XF hot
2. ปรับพาธใน D:\deploy\public\index.php
แก้ไขพาธให้ชี้ไปยังโฟลเดอร์ ../checkin-app ที่อยู่ระดับเดียวกันบน Server:

PHP
if (file_exists($maintenance = __DIR__.'/../checkin-app/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../checkin-app/vendor/autoload.php';

$app = require_once __DIR__.'/../checkin-app/bootstrap/app.php';
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
การตั้งค่าบน Ubuntu Server (/var/www/html/pb-checkin)
1. โครงสร้างโฟลเดอร์บน Server
Plaintext
/var/www/html/pb-checkin/
├── checkin-app/   <-- โค้ดหลักของ Laravel (ซ่อนจากผู้ใช้งานภายนอก)
└── public/        <-- ไฟล์สาธารณะ (index.php, build/, assets/)
2. ตั้งค่า .env สำหรับ Production
แก้ไขไฟล์ /var/www/html/pb-checkin/checkin-app/.env:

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
3. ตั้งค่าสิทธิ์ (Permissions) และ Symlink
Bash
chown -R www-data:www-data /var/www/html/pb-checkin/checkin-app/storage /var/www/html/pb-checkin/checkin-app/bootstrap/cache
chmod -R 775 /var/www/html/pb-checkin/checkin-app/storage /var/www/html/pb-checkin/checkin-app/bootstrap/cache

# เชื่อมต่อโฟลเดอร์ไฟล์แนบ
ln -s /var/www/html/pb-checkin/checkin-app/storage/app/public /var/www/html/pb-checkin/public/storage
4. ตั้งค่า Apache Alias (/etc/apache2/conf-available/pb-checkin.conf)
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
เปิดใช้งาน Config และรีสตาร์ต Apache:

Bash
a2enconf pb-checkin
systemctl restart apache2
php /var/www/html/pb-checkin/checkin-app/artisan config:clear
การแก้ไขปัญหาที่พบบ่อย (Troubleshooting)
PostgreSQL Error duplicate key value violates unique constraint "emp_employee_pkey1":
เกิดจาก Sequence ของ emp_id ไม่อัปเดตหลังการนำเข้าข้อมูลตั้งต้น ให้รันคำสั่งรีเซ็ตใน PostgreSQL:

SQL
SELECT setval(
    pg_get_serial_sequence('"public"."emp_employee"', 'emp_id'),
    COALESCE((SELECT MAX("emp_id") FROM "public"."emp_employee"), 0) + 1,
    false
);
นำเข้าไฟล์ Excel ไม่ได้ / แจ้งขาด Extension:
ตรวจสอบใน php.ini บน Server ว่าได้เปิดใช้งาน extension=gd, extension=zip และ extension=pdo_pgsql เรียบร้อยแล้ว
