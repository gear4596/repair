<?php
require_once '../assets/config/db.php';

// ดึงรายชื่อช่างเตรียมไว้สำหรับ Select Box
$mechanics = $pdo->query("SELECT * FROM mechanics ORDER BY name ASC")->fetchAll();
$from = $_GET['from'] ?? '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        $license_plate = $_POST['license_plate'];
        $vin = $_POST['vin'];
        $model_year = $_POST['model_year'];
        $mileage = $_POST['mileage'];
        $owner_name = $_POST['owner_name'];
        $phone = $_POST['phone'];
        $job_type = $_POST['job_type'];
        $symptoms = $_POST['symptoms'];
        $mechanic_ids = isset($_POST['mechanic_ids']) ? $_POST['mechanic_ids'] : [];
        $mechanic_id = !empty($mechanic_ids) ? $mechanic_ids[0] : null; // Primary mechanic for display
        $repair_code = $_POST['repair_code'] ?? '';
        $est_d = isset($_POST['estimate_day']) ? (int) $_POST['estimate_day'] : 0;
        $est_h = isset($_POST['estimate_hour']) ? (int) $_POST['estimate_hour'] : 1;
        $est_m = isset($_POST['estimate_min']) ? (int) $_POST['estimate_min'] : 0;
        $estimate_time = ($est_d * 1440) + ($est_h * 60) + $est_m;

        // Validation: Require Standard Time
        // if ($estimate_time <= 0) {
        //     echo "<script>alert('กรุณาระบุเวลามาตรฐาน (Standard Time) อย่างน้อย 1 นาที'); window.history.back();</script>";
        //     exit;
        // }

        // 1. ค้นหารถจากทะเบียน
        $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE license_plate = ?");
        $stmt->execute([$license_plate]);
        $vehicle = $stmt->fetch();

        if ($vehicle) {
            $vehicle_id = $vehicle['id'];
            // อัปเดตข้อมูลรถเดิม
            $update_sql = "UPDATE vehicles SET mileage = ?, model_year = ?, owner_name = ?, phone = ?, vin = ? WHERE id = ?";
            $pdo->prepare($update_sql)->execute([$mileage, $model_year, $owner_name, $phone, $vin, $vehicle_id]);
        } else {
            // เพิ่มรถใหม่
            $insert_sql = "INSERT INTO vehicles (license_plate, vin, model_year, mileage, owner_name, phone) VALUES (?, ?, ?, ?, ?, ?)";
            $pdo->prepare($insert_sql)->execute([$license_plate, $vin, $model_year, $mileage, $owner_name, $phone]);
            $vehicle_id = $pdo->lastInsertId();
        }

        // 2. สร้างใบงาน (Job)
        // Calculate next Job ID
        $max_id_stmt = $pdo->query("SELECT MAX(id) as max_id FROM jobs");
        $max_id_row = $max_id_stmt->fetch();
        $next_id = ($max_id_row && $max_id_row['max_id']) ? ($max_id_row['max_id'] + 1) : 1;

        // Always start as 'Waiting' - timer only starts when user explicitly changes to 'Fixing'
        $status = 'Waiting';
        $start_time = null;

        $job_sql = "INSERT INTO jobs (id, vehicle_id, mechanic_id, job_type, symptoms, status, received_at, started_at, last_session_start, repair_code, estimate_time) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?)";
        $pdo->prepare($job_sql)->execute([$next_id, $vehicle_id, $mechanic_id, $job_type, $symptoms, $status, $start_time, $start_time, $repair_code, $estimate_time]);
        $job_id = $next_id;

        // 3. Create PLACEHOLDER logs for selected mechanics (timer hasn't started yet)
        // Use placeholder date (year 1000) so time calculation ignores them
        // When status changes to 'Fixing', update.php will set real started_at timestamps
        if (!empty($mechanic_ids)) {
            $placeholder_ts = '1000-01-01 00:00:00';
            $log_sql = "INSERT INTO job_mechanic_logs (job_id, mechanic_id, started_at) VALUES (?, ?, ?)";
            $log_stmt = $pdo->prepare($log_sql);
            foreach ($mechanic_ids as $mid) {
                $log_stmt->execute([$job_id, $mid, $placeholder_ts]);
            }
        }

        // System Log
        require_once '../assets/lib/logger.php';
        session_start();
        $uid = $_SESSION['user_id'] ?? null;
        log_event($pdo, $uid, 'CREATE_JOB', "Created job #$job_id for Vehicle $license_plate");

        $pdo->commit();

        // Redirect to the URL: ../jobs/update.php?id=NEW_JOB_ID
        header("Location: ../jobs/update.php?id=" . $job_id . "&msg=created");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "เกิดข้อผิดพลาด: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เปิดใบงานซ่อม | BYD Pride Auto</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background-color: #f1f5f9;
            background-image:
                radial-gradient(at 0% 0%, hsla(215, 90%, 92%, 1) 0, transparent 55%),
                radial-gradient(at 100% 0%, hsla(210, 90%, 92%, 1) 0, transparent 55%);
        }

        .material-symbols-rounded {
            font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>

<body class="text-slate-800 antialiased min-h-screen py-10 px-4">

    <div class="max-w-2xl mx-auto">
        <!-- Header -->
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold text-slate-800 tracking-tight flex items-center gap-2">
                    <span
                        class="bg-gradient-to-br from-indigo-500 to-purple-600 text-white w-10 h-10 rounded-xl flex items-center justify-center shadow-lg shadow-indigo-200">
                        <span class="material-symbols-rounded">add_circle</span>
                    </span>
                    เปิดใบงานซ่อมใหม่
                </h1>
                <p class="text-slate-500 text-sm font-medium mt-1 ml-13">ลงทะเบียนรถและรายละเอียดอาการ</p>
            </div>
            <a href="<?= $from === 'admin' ? '../admin/dashboard.php' : '../index.php' ?>"
                class="bg-white text-slate-500 hover:text-slate-700 hover:bg-slate-50 border border-slate-200 font-semibold py-2.5 px-5 rounded-xl transition-all shadow-sm flex items-center gap-2 text-sm">
                <i class="fas fa-times"></i> ยกเลิก
            </a>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 text-red-600 p-4 rounded-xl mb-6 flex items-start gap-3 border border-red-100">
                <i class="fas fa-exclamation-circle mt-1"></i>
                <div>
                    <strong class="font-bold">เกิดข้อผิดพลาด!</strong>
                    <p class="text-sm mt-1"><?= $error ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Main Form Card -->
        <form method="POST"
            class="bg-white rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)] border border-slate-100 overflow-hidden relative">

            <!-- Progress / Status Bar (Decorative) -->
            <div class="h-1.5 bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500 w-full"></div>

            <div class="p-8 space-y-8">

                <!-- Section 1: Vehicle Info -->
                <div class="space-y-4">
                    <h3
                        class="text-base font-bold text-slate-800 flex items-center gap-2 pb-2 border-b border-slate-100">
                        <span class="material-symbols-rounded text-indigo-500">directions_car</span>
                        ข้อมูลรถยนต์
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="bg-indigo-50/50 p-4 rounded-2xl border border-indigo-100 md:col-span-2">
                            <label
                                class="block text-xs font-bold text-indigo-600 uppercase tracking-wider mb-2">ทะเบียนรถ
                                <span class="text-red-500">*</span></label>
                            <input type="text" name="license_plate" required placeholder="เช่น 1กข 1234"
                                class="w-full bg-white text-center font-bold text-2xl text-slate-800 placeholder:text-slate-300 border-2 border-indigo-200 rounded-xl focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all py-3 uppercase tracking-widest">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-600 mb-1.5">เลขที่ใบสั่งซ่อม
                                (RO)</label>
                            <input type="text" name="repair_code" placeholder="ระบุเลขที่ (ถ้ามี)"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all text-sm bg-slate-50 focus:bg-white text-slate-700 font-medium">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-600 mb-1.5">รุ่น / ปีรถ</label>
                            <input type="text" name="model_year" placeholder="ระบุรุ่นรถ..." list="model_list"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all text-sm bg-slate-50 focus:bg-white text-slate-700 font-medium">
                            <datalist id="model_list">
                                <?php
                                $car_models = $pdo->query("SELECT name FROM car_models ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
                                foreach ($car_models as $model) {
                                    echo '<option value="' . htmlspecialchars($model) . '">';
                                }
                                ?>
                            </datalist>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-600 mb-1.5">เลขตัวถัง (VIN)</label>
                            <input type="text" name="vin" placeholder="ระบุเลขตัวถัง 17 หลัก" maxlength="17"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all text-sm bg-slate-50 focus:bg-white text-slate-700 font-medium uppercase font-mono">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-600 mb-1.5">เลขไมล์ (km)</label>
                            <input type="number" name="mileage" placeholder="0" min="0" step="1"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all text-sm bg-slate-50 focus:bg-white text-slate-700 font-medium">
                        </div>
                    </div>
                </div>

                <!-- Section 2: Owner Info -->
                <div class="space-y-4">
                    <h3
                        class="text-base font-bold text-slate-800 flex items-center gap-2 pb-2 border-b border-slate-100">
                        <span class="material-symbols-rounded text-indigo-500">person</span>
                        ข้อมูลเจ้าของรถ
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-slate-600 mb-1.5">ชื่อ-นามสกุล</label>
                            <input type="text" name="owner_name" placeholder="ระบุชื่อลูกค้า"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all text-sm bg-slate-50 focus:bg-white text-slate-700 font-medium">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-600 mb-1.5">เบอร์โทรศัพท์</label>
                            <input type="tel" name="phone" placeholder="08X-XXX-XXXX"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all text-sm bg-slate-50 focus:bg-white text-slate-700 font-medium">
                        </div>
                    </div>
                </div>

                <!-- Section 3: Service Detail -->
                <div class="space-y-4">
                    <h3
                        class="text-base font-bold text-slate-800 flex items-center gap-2 pb-2 border-b border-slate-100">
                        <span class="material-symbols-rounded text-indigo-500">build_circle</span>
                        รายละเอียดงานซ่อม
                    </h3>

                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1.5">อาการที่แจ้ง / รายการซ่อม <span
                                class="text-red-500">*</span></label>
                        <textarea name="symptoms" rows="3" required placeholder="ระบุอาการหรือสิ่งที่ต้องซ่อม..."
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all text-sm bg-slate-50 focus:bg-white text-slate-700 font-medium resize-none"></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Job Type -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-600 mb-1.5">ประเภทงาน</label>
                            <div class="relative">
                                <select name="job_type"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all text-sm bg-slate-50 focus:bg-white text-slate-700 font-medium appearance-none cursor-pointer">
                                    <?php
                                    // Fetch types from DB
                                    try {
                                        $types = $pdo->query("SELECT name FROM job_types ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
                                    } catch (Exception $e) {
                                        $types = [];
                                    }

                                    foreach ($types as $t) {
                                        echo '<option value="' . htmlspecialchars($t) . '">' . htmlspecialchars($t) . '</option>';
                                    }
                                    ?>
                                </select>
                                <div
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                                    <i class="fas fa-chevron-down text-xs"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Estimate Time -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-600 mb-1.5">เวลามาตรฐาน (Standard
                                Time)</label>
                            <div class="flex gap-2">
                                <div class="relative flex-1">
                                    <input type="number" name="estimate_day" value="0" min="0"
                                        class="w-full px-3 py-2.5 pl-3 pr-8 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 outline-none text-sm text-center font-bold">
                                    <span class="absolute right-3 top-2.5 text-xs text-slate-400 font-medium">วัน</span>
                                </div>
                                <div class="relative flex-1">
                                    <input type="number" name="estimate_hour" value="0" min="0" max="23"
                                        class="w-full px-3 py-2.5 pl-3 pr-8 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 outline-none text-sm text-center font-bold">
                                    <span class="absolute right-3 top-2.5 text-xs text-slate-400 font-medium">ชม.</span>
                                </div>
                                <div class="relative flex-1">
                                    <input type="number" name="estimate_min" value="0" min="0" max="59"
                                        class="w-full px-3 py-2.5 pl-3 pr-8 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 outline-none text-sm text-center font-bold">
                                    <span
                                        class="absolute right-3 top-2.5 text-xs text-slate-400 font-medium">นาที</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Mechanic Selection -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-2.5">ช่างผู้รับผิดชอบ <span
                                class="text-xs font-normal text-slate-400 ml-1">(เลือกได้หลายคน)</span></label>
                        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-3">
                            <?php foreach ($mechanics as $m): ?>
                                <label class="cursor-pointer group relative">
                                    <input type="checkbox" name="mechanic_ids[]" value="<?= $m['id'] ?>"
                                        class="peer sr-only">
                                    <div
                                        class="p-3 rounded-xl border-2 border-slate-100 bg-slate-50 hover:bg-white hover:border-indigo-100 transition-all flex flex-col items-center gap-2 text-center peer-checked:border-emerald-500 peer-checked:bg-emerald-50/50 peer-checked:shadow-sm">
                                        <div class="relative">
                                            <img src="<?= $m['avatar'] ? '../uploads/mechanics/' . $m['avatar'] : 'https://ui-avatars.com/api/?name=' . urlencode($m['name']) . '&background=random' ?>"
                                                class="w-10 h-10 rounded-full object-cover shadow-sm">
                                            <div
                                                class="absolute -top-1 -right-1 bg-emerald-500 text-white rounded-full w-4 h-4 flex items-center justify-center opacity-0 scale-0 peer-checked:opacity-100 peer-checked:scale-100 transition-all duration-300 shadow-sm border border-white">
                                                <i class="fas fa-check text-[8px]"></i>
                                            </div>
                                        </div>
                                        <div class="w-full">
                                            <div
                                                class="text-[11px] font-bold text-slate-600 truncate peer-checked:text-emerald-700">
                                                <?= htmlspecialchars($m['name']) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Checkmark Icon Overlay (Hidden by default, shown via peer-checked logic in CSS above) -->
                                    <div
                                        class="absolute top-2 right-2 text-emerald-500 opacity-0 scale-50 peer-checked:opacity-100 peer-checked:scale-100 transition-all">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>

                <!-- Submit Button -->
                <button type="submit"
                    class="w-full py-4 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-lg rounded-2xl shadow-lg shadow-indigo-200 transition-all transform hover:-translate-y-0.5 active:translate-y-0 border-none flex items-center justify-center gap-2">
                    <span class="material-symbols-rounded">save</span>
                    บันทึกและเปิดใบงาน
                </button>

            </div>
        </form>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.querySelector('form').addEventListener('submit', function (e) {
            e.preventDefault();

            // Basic Validation
            const plate = document.querySelector('input[name="license_plate"]').value.trim();
            const symptom = document.querySelector('textarea[name="symptoms"]').value.trim();

            if (!plate || !symptom) {
                Swal.fire({
                    icon: 'warning',
                    title: 'ข้อมูลไม่ครบถ้วน',
                    text: 'กรุณาระบุทะเบียนรถและอาการเสีย',
                    customClass: { popup: 'rounded-2xl', confirmButton: 'rounded-xl' }
                });
                return;
            }

            Swal.fire({
                title: 'ยืนยันการเปิดใบงาน?',
                text: "ข้อมูลจะถูกบันทึกและพร้อมเริ่มงานทันที",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ยืนยัน, บันทึกเลย',
                cancelButtonText: 'ตรวจสอบก่อน',
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl',
                    cancelButton: 'rounded-xl'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit();
                }
            });
        });
    </script>
</body>

</html>