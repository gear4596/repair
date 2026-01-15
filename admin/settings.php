<?php
require_once '../assets/config/db.php';
require_once '../assets/lib/auth.php';
require_once '../assets/lib/logger.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
checkAdmin();
$uid = $_SESSION['user_id'] ?? null;

// --- ส่วนจัดการการลบและรีเซ็ตลำดับ ---
if (isset($_GET['delete_mechanic'])) {
    $id = $_GET['delete_mechanic'];
    $check = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE mechanic_id = ?");
    $check->execute([$id]);

    if ($check->fetchColumn() == 0) {
        $delete = $pdo->prepare("DELETE FROM mechanics WHERE id = ?");
        $delete->execute([$id]);

        log_event($pdo, $uid, 'DELETE_MECHANIC', "Deleted mechanic ID $id");

        $pdo->exec("SET @num := 0;");
        $pdo->exec("UPDATE mechanics SET id = (@num := @num + 1);");
        $pdo->exec("ALTER TABLE mechanics AUTO_INCREMENT = 1;");
        header("Location: settings.php?msg=deleted&tab=mechanics");
    } else {
        header("Location: settings.php?error=has_jobs&tab=mechanics");
    }
    exit;
}

// --- ส่วนจัดการการเพิ่มข้อมูล ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_mechanic'])) {
    $name = trim($_POST['mechanic_name']);
    $avatar = null;
    if (!empty($name)) {
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['avatar']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $upload_dir = '../uploads/mechanics/';
                if (!is_dir($upload_dir))
                    mkdir($upload_dir, 0777, true);
                $new_filename = 'mechanic_' . time() . '_' . rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_dir . $new_filename)) {
                    $avatar = $new_filename;
                }
            }
        }
        $pdo->prepare("INSERT INTO mechanics (name, avatar) VALUES (?, ?)")->execute([$name, $avatar]);
        log_event($pdo, $uid, 'CREATE_MECHANIC', "Added mechanic: $name");
        header("Location: settings.php?msg=added&tab=mechanics");
        exit;
    }
}

// --- ส่วนจัดการการแก้ไขข้อมูล ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_mechanic'])) {
    $id = $_POST['edit_id'];
    $name = trim($_POST['edit_name']);
    if (!empty($name) && !empty($id)) {
        $pdo->prepare("UPDATE mechanics SET name = ? WHERE id = ?")->execute([$name, $id]);
        $upload_dir = '../uploads/mechanics/';

        if (isset($_FILES['edit_avatar']) && $_FILES['edit_avatar']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $ext = strtolower(pathinfo($_FILES['edit_avatar']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $new_filename = 'mechanic_' . $id . '_' . time() . '.' . $ext;
                $stmt = $pdo->prepare("SELECT avatar FROM mechanics WHERE id = ?");
                $stmt->execute([$id]);
                $old_avatar = $stmt->fetchColumn();
                if ($old_avatar && file_exists($upload_dir . $old_avatar))
                    unlink($upload_dir . $old_avatar);
                if (move_uploaded_file($_FILES['edit_avatar']['tmp_name'], $upload_dir . $new_filename)) {
                    $pdo->prepare("UPDATE mechanics SET avatar = ? WHERE id = ?")->execute([$new_filename, $id]);
                }
            }
        } elseif (isset($_POST['delete_avatar']) && $_POST['delete_avatar'] == '1') {
            $stmt = $pdo->prepare("SELECT avatar FROM mechanics WHERE id = ?");
            $stmt->execute([$id]);
            $old_avatar = $stmt->fetchColumn();
            if ($old_avatar && file_exists($upload_dir . $old_avatar))
                unlink($upload_dir . $old_avatar);
            $pdo->prepare("UPDATE mechanics SET avatar = NULL WHERE id = ?")->execute([$id]);
        }
        log_event($pdo, $uid, 'UPDATE_MECHANIC', "Updated mechanic ID $id ($name)");
        header("Location: settings.php?msg=updated&tab=mechanics");
        exit;
    }
}

// --- การจัดการรุ่นรถ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_new_model'])) {
    $new_model = trim($_POST['new_car_model']);
    if (!empty($new_model)) {
        $check = $pdo->prepare("SELECT COUNT(*) FROM car_models WHERE name = ?");
        $check->execute([$new_model]);
        if ($check->fetchColumn() == 0) {
            $pdo->prepare("INSERT INTO car_models (name) VALUES (?)")->execute([$new_model]);
            header("Location: settings.php?msg=added&tab=models");
        } else {
            header("Location: settings.php?error=model_exists&tab=models");
        }
    }
    exit;
}

if (isset($_GET['delete_model'])) {
    $model_id = $_GET['delete_model'];
    $pdo->prepare("DELETE FROM car_models WHERE id = ?")->execute([$model_id]);
    header("Location: settings.php?msg=deleted&tab=models");
    exit;
}

// --- การจัดการประเภทงาน (Job Types) ---
// Auto-create table if not exists (Lazy fix for no CLI)
$pdo->exec("CREATE TABLE IF NOT EXISTS job_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");

// Seed if empty
$check_types = $pdo->query("SELECT COUNT(*) FROM job_types")->fetchColumn();
if ($check_types == 0) {
    // Default Thai Job Types
    $defaults = [
        'ซ่อมทั่วไป',
        'เช็คระยะ',
        'ตั้งศูนย์/ถ่วงล้อ',
        'PDI (ตรวจก่อนส่ง)',
        'ตรวจเช็คสภาพ',
        'เคลมประกัน',
        'ระบบไฟฟ้า',
        'ระบบแอร์'
    ];
    foreach ($defaults as $t) {
        $pdo->prepare("INSERT IGNORE INTO job_types (name) VALUES (?)")->execute([$t]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_job_type'])) {
    $new_type = trim($_POST['new_job_type']);
    if (!empty($new_type)) {
        $check = $pdo->prepare("SELECT COUNT(*) FROM job_types WHERE name = ?");
        $check->execute([$new_type]);
        if ($check->fetchColumn() == 0) {
            $pdo->prepare("INSERT INTO job_types (name) VALUES (?)")->execute([$new_type]);
            header("Location: settings.php?msg=added&tab=types");
        } else {
            header("Location: settings.php?error=type_exists&tab=types");
        }
    }
    exit;
}

if (isset($_GET['delete_type'])) {
    $type_id = $_GET['delete_type'];
    $pdo->prepare("DELETE FROM job_types WHERE id = ?")->execute([$type_id]);
    header("Location: settings.php?msg=deleted&tab=types");
    exit;
}

$mechanics = $pdo->query("SELECT * FROM mechanics ORDER BY id ASC")->fetchAll();
$car_models = $pdo->query("SELECT * FROM car_models ORDER BY name ASC")->fetchAll();
$job_types = $pdo->query("SELECT * FROM job_types ORDER BY name ASC")->fetchAll();
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'mechanics';
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BYD Pride Auto | ตั้งค่าระบบ</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap');

        body {
            font-family: 'Sarabun', sans-serif;
            background: linear-gradient(135deg, #c7d2fe 0%, #e9d5ff 50%, #fbcfe8 100%);
            background-attachment: fixed;
            min-height: 100vh;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background:
                radial-gradient(ellipse at 20% 0%, rgba(99, 102, 241, 0.15) 0, transparent 50%),
                radial-gradient(ellipse at 80% 0%, rgba(219, 39, 119, 0.15) 0, transparent 50%),
                radial-gradient(ellipse at 50% 50%, rgba(139, 92, 246, 0.15) 0, transparent 60%),
                radial-gradient(ellipse at 0% 100%, rgba(79, 70, 229, 0.15) 0, transparent 50%),
                radial-gradient(ellipse at 100% 100%, rgba(192, 38, 211, 0.15) 0, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 400 400' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)'/%3E%3C/svg%3E");
            opacity: 0.03;
            pointer-events: none;
            z-index: -1;
        }

        .material-symbols-rounded {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            vertical-align: middle;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>

<body x-data="{ sidebarToggle: false, editModal: false, editId: null, editName: '', hasAvatar: false }"
    class="text-slate-900 antialiased selection:bg-indigo-500 selection:text-white">

    <div class="flex h-screen overflow-hidden">

        <?php include 'layout/sidebar.php'; ?>

        <div class="relative flex flex-col flex-1 overflow-hidden">

            <?php include 'layout/header.php'; ?>

            <?php // Tabs moved to sidebar ?>

            <main class="flex-1 overflow-y-auto p-4 md:p-6 no-scrollbar scroll-smooth">
                <div class="max-w-5xl mx-auto space-y-5">

                    <!-- Page Title -->
                    <div>
                        <h1 class="text-2xl font-bold text-slate-800 tracking-tight flex items-center gap-3">
                            <span
                                class="bg-gradient-to-br from-indigo-500 to-purple-600 text-white w-10 h-10 rounded-xl flex items-center justify-center shadow-lg shadow-indigo-200">
                                <span class="material-symbols-rounded">settings</span>
                            </span>
                            ตั้งค่าระบบ
                        </h1>
                        <p class="text-slate-500 text-xs font-medium mt-1 ml-13">จัดการข้อมูลช่างและรุ่นรถยนต์</p>
                    </div>

                    <?php if ($active_tab == 'mechanics'): ?>
                        <!-- Mechanics Section -->
                        <div id="mechanics" class="space-y-6">

                            <!-- Add Mechanic Card -->
                            <div
                                class="bg-white rounded-2xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)] border border-slate-100 p-5">
                                <h3 class="text-base font-bold text-slate-800 mb-3 flex items-center gap-2">
                                    <span
                                        class="bg-emerald-100 text-emerald-600 w-8 h-8 rounded-lg flex items-center justify-center">
                                        <span class="material-symbols-rounded text-[18px]">person_add</span>
                                    </span>
                                    เพิ่มช่างใหม่
                                </h3>
                                <form method="POST" enctype="multipart/form-data" class="flex flex-wrap gap-4 items-end">
                                    <div class="flex-1 min-w-[200px]">
                                        <label class="block text-sm font-medium text-slate-600 mb-1.5">ชื่อ-นามสกุล</label>
                                        <input type="text" name="mechanic_name" required placeholder="ระบุชื่อช่าง..."
                                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all bg-slate-50 focus:bg-white">
                                    </div>
                                    <div class="min-w-[180px]">
                                        <label class="block text-sm font-medium text-slate-600 mb-1.5">รูปโปรไฟล์</label>
                                        <input type="file" name="avatar" accept="image/*"
                                            class="w-full text-sm text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-600 hover:file:bg-indigo-100 transition-all cursor-pointer">
                                    </div>
                                    <button type="submit" name="add_mechanic"
                                        class="px-6 py-2.5 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-emerald-200 flex items-center gap-2">
                                        <span class="material-symbols-rounded text-[18px]">add</span>
                                        เพิ่มช่าง
                                    </button>
                                </form>
                            </div>

                            <!-- Mechanics Grid -->
                            <div
                                class="bg-white rounded-2xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)] border border-slate-100 p-5">
                                <h3 class="text-base font-bold text-slate-800 mb-4 flex items-center gap-2">
                                    <span
                                        class="bg-indigo-100 text-indigo-600 w-8 h-8 rounded-lg flex items-center justify-center">
                                        <span class="material-symbols-rounded text-[18px]">groups</span>
                                    </span>
                                    ทีมช่างทั้งหมด
                                    <span
                                        class="ml-auto bg-slate-100 text-slate-600 px-3 py-1 rounded-full text-sm font-bold"><?= count($mechanics) ?>
                                        คน</span>
                                </h3>

                                <?php if (count($mechanics) > 0): ?>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                                        <?php foreach ($mechanics as $m): ?>
                                            <div
                                                class="group bg-gradient-to-b from-slate-50 to-white border border-slate-100 rounded-2xl p-5 text-center hover:shadow-xl hover:shadow-indigo-100/50 hover:border-indigo-200 transition-all duration-300 hover:-translate-y-1">
                                                <div class="relative inline-block mb-3">
                                                    <img src="<?= $m['avatar'] ? '../uploads/mechanics/' . $m['avatar'] : 'https://ui-avatars.com/api/?name=' . urlencode($m['name']) . '&background=6366f1&color=fff&size=128' ?>"
                                                        class="w-14 h-14 rounded-full object-cover border-2 border-white shadow-md group-hover:border-indigo-100 transition-all">
                                                    <span
                                                        class="absolute -bottom-1 -right-1 bg-emerald-500 w-5 h-5 rounded-full border-2 border-white flex items-center justify-center">
                                                        <span class="material-symbols-rounded text-white text-[12px]">check</span>
                                                    </span>
                                                </div>
                                                <h4 class="font-bold text-slate-800 text-sm mb-3 truncate">
                                                    <?= htmlspecialchars($m['name']) ?>
                                                </h4>
                                                <div class="flex justify-center gap-2">
                                                    <button
                                                        @click="editModal = true; editId = <?= $m['id'] ?>; editName = '<?= htmlspecialchars($m['name']) ?>'; hasAvatar = <?= $m['avatar'] ? 'true' : 'false' ?>"
                                                        class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white transition-all flex items-center justify-center">
                                                        <span class="material-symbols-rounded text-[16px]">edit</span>
                                                    </button>
                                                    <button onclick="confirmDelete(<?= $m['id'] ?>)"
                                                        class="w-8 h-8 rounded-lg bg-red-50 text-red-500 hover:bg-red-500 hover:text-white transition-all flex items-center justify-center">
                                                        <span class="material-symbols-rounded text-[16px]">delete</span>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-12 text-slate-400">
                                        <span class="material-symbols-rounded text-5xl mb-3">person_off</span>
                                        <p>ยังไม่มีข้อมูลช่าง</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                    <?php elseif ($active_tab == 'models'): ?>
                        <!-- Car Models Section -->
                        <div id="models" class="space-y-6">

                            <!-- Add Model Card -->
                            <div
                                class="bg-white rounded-2xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)] border border-slate-100 p-5">
                                <h3 class="text-base font-bold text-slate-800 mb-3 flex items-center gap-2">
                                    <span
                                        class="bg-amber-100 text-amber-600 w-8 h-8 rounded-lg flex items-center justify-center">
                                        <span class="material-symbols-rounded text-[18px]">add_circle</span>
                                    </span>
                                    เพิ่มรุ่นรถใหม่
                                </h3>
                                <form method="POST" class="flex flex-wrap gap-4 items-end">
                                    <input type="hidden" name="add_new_model" value="1">
                                    <div class="flex-1 min-w-[250px]">
                                        <label class="block text-sm font-medium text-slate-600 mb-1.5">ชื่อรุ่นรถ</label>
                                        <input type="text" name="new_car_model" required
                                            placeholder="เช่น BYD ATTO 3, Tesla Model 3..."
                                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none transition-all bg-slate-50 focus:bg-white">
                                    </div>
                                    <button type="submit"
                                        class="px-6 py-2.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-amber-200 flex items-center gap-2">
                                        <span class="material-symbols-rounded text-[18px]">add</span>
                                        เพิ่มรุ่นรถ
                                    </button>
                                </form>
                            </div>

                            <!-- Models Table -->
                            <div
                                class="bg-white rounded-2xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)] border border-slate-100 overflow-hidden">
                                <div class="p-5 border-b border-slate-100">
                                    <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                                        <span
                                            class="bg-indigo-100 text-indigo-600 w-8 h-8 rounded-lg flex items-center justify-center">
                                            <span class="material-symbols-rounded text-[18px]">directions_car</span>
                                        </span>
                                        รุ่นรถยนต์ทั้งหมด
                                        <span
                                            class="ml-auto bg-slate-100 text-slate-600 px-3 py-1 rounded-full text-sm font-bold"><?= count($car_models) ?>
                                            รายการ</span>
                                    </h3>
                                </div>
                                <table class="w-full">
                                    <thead>
                                        <tr class="bg-slate-50 text-xs uppercase text-slate-500 font-bold tracking-wider">
                                            <th class="px-6 py-4 text-left w-20">ลำดับ</th>
                                            <th class="px-6 py-4 text-left">ชื่อรุ่นรถ</th>
                                            <th class="px-6 py-4 text-right w-24">จัดการ</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php foreach ($car_models as $index => $model): ?>
                                            <tr class="hover:bg-slate-50/80 transition-colors">
                                                <td class="px-6 py-4 text-slate-400 font-mono text-sm">#<?= $index + 1 ?></td>
                                                <td class="px-6 py-3 font-semibold text-slate-700 flex items-center gap-3">
                                                    <span
                                                        class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                                        <span class="material-symbols-rounded text-[14px]">directions_car</span>
                                                    </span>
                                                    <?= htmlspecialchars($model['name']) ?>
                                                </td>
                                                <td class="px-6 py-3 text-right">
                                                    <button onclick="confirmDeleteModel(<?= $model['id'] ?>)" class=" w-8 h-8 rounded-lg bg-red-50 text-red-500
                                                hover:bg-red-500 hover:text-white transition-all inline-flex
                                                items-center justify-center">
                                                        <span class="material-symbols-rounded text-[16px]">delete</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (count($car_models) == 0): ?>
                                            <tr>
                                                <td colspan="3" class="px-6 py-12 text-center text-slate-400">
                                                    ยังไม่มีข้อมูลรุ่นรถ
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php elseif ($active_tab == 'types'): ?>
                    <!-- Job Types Section -->
                    <div id="types" class="space-y-6">

                        <!-- Add Type Card -->
                        <div
                            class="bg-white rounded-2xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)] border border-slate-100 p-5">
                            <h3 class="text-base font-bold text-slate-800 mb-3 flex items-center gap-2">
                                <span class="bg-pink-100 text-pink-600 w-8 h-8 rounded-lg flex items-center justify-center">
                                    <span class="material-symbols-rounded text-[18px]">add_circle</span>
                                </span>
                                เพิ่มประเภทงานใหม่
                            </h3>
                            <form method="POST" class="flex flex-wrap gap-4 items-end">
                                <input type="hidden" name="add_job_type" value="1">
                                <div class="flex-1 min-w-[250px]">
                                    <label class="block text-sm font-medium text-slate-600 mb-1.5">ชื่อประเภทงาน</label>
                                    <input type="text" name="new_job_type" required
                                        placeholder="เช่น เปลี่ยนยาง, ล้างแอร์..."
                                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-pink-500 focus:border-pink-500 outline-none transition-all bg-slate-50 focus:bg-white nice-shadow">
                                </div>
                                <button type="submit"
                                    class="px-6 py-2.5 bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-pink-200 flex items-center gap-2">
                                    <span class="material-symbols-rounded text-[18px]">add</span>
                                    เพิ่ม
                                </button>
                            </form>
                        </div>

                        <!-- Types Table -->
                        <div
                            class="bg-white rounded-2xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)] border border-slate-100 overflow-hidden">
                            <div class="p-5 border-b border-slate-100">
                                <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                                    <span
                                        class="bg-indigo-100 text-indigo-600 w-8 h-8 rounded-lg flex items-center justify-center">
                                        <span class="material-symbols-rounded text-[18px]">label</span>
                                    </span>
                                    ประเภทงานทั้งหมด
                                    <span
                                        class="ml-auto bg-slate-100 text-slate-600 px-3 py-1 rounded-full text-sm font-bold">
                                        <?= count($job_types) ?> รายการ
                                    </span>
                                </h3>
                            </div>
                            <table class="w-full">
                                <thead>
                                    <tr class="bg-slate-50 text-xs uppercase text-slate-500 font-bold tracking-wider">
                                        <th class="px-6 py-4 text-left w-20">ลำดับ</th>
                                        <th class="px-6 py-4 text-left">ชื่อประเภทงาน</th>
                                        <th class="px-6 py-4 text-right w-24">จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <?php foreach ($job_types as $index => $type): ?>
                                        <tr class="hover:bg-slate-50/80 transition-colors">
                                            <td class="px-6 py-4 text-slate-400 font-mono text-sm">#
                                                <?= $index + 1 ?>
                                            </td>
                                            <td class="px-6 py-3 font-semibold text-slate-700 flex items-center gap-3">
                                                <span
                                                    class="w-7 h-7 rounded-lg bg-pink-50 text-pink-600 flex items-center justify-center">
                                                    <span class="material-symbols-rounded text-[14px]">sell</span>
                                                </span>
                                                <?= htmlspecialchars($type['name']) ?>
                                            </td>
                                            <td class="px-6 py-3 text-right">
                                                <button onclick="confirmDeleteType(<?= $type['id'] ?>)"
                                                    class="w-8 h-8 rounded-lg bg-red-50 text-red-500 hover:bg-red-500 hover:text-white transition-all inline-flex items-center justify-center">
                                                    <span class="material-symbols-rounded text-[16px]">delete</span>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (count($job_types) == 0): ?>
                                        <tr>
                                            <td colspan="3" class="px-6 py-12 text-center text-slate-400">
                                                ยังไม่มีข้อมูลประเภทงาน</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
        </div>
        </main>
    </div>
    </div>

    <!-- Edit Modal -->
    <div x-show="editModal" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div @click.outside="editModal = false" class="bg-white rounded-3xl shadow-2xl w-full max-w-md p-8 transform"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100">
            <h3 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-3">
                <span class="bg-indigo-100 text-indigo-600 w-10 h-10 rounded-xl flex items-center justify-center">
                    <span class="material-symbols-rounded">edit</span>
                </span>
                แก้ไขข้อมูลช่าง
            </h3>
            <form method="POST" enctype="multipart/form-data" class="space-y-5">
                <input type="hidden" name="edit_mechanic" value="1">
                <input type="hidden" name="edit_id" x-bind:value="editId">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">ชื่อ-นามสกุล</label>
                    <input type="text" name="edit_name" x-model="editName" required
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">เปลี่ยนรูปโปรไฟล์</label>
                    <input type="file" name="edit_avatar" accept="image/*"
                        class="w-full text-sm text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-600 hover:file:bg-indigo-100 transition-all cursor-pointer">
                </div>

                <div x-show="hasAvatar" class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="delete_avatar" value="1" id="delete_avatar"
                        class="rounded text-red-500 focus:ring-red-500">
                    <label for="delete_avatar" class="text-red-500 cursor-pointer">ลบรูปภาพปัจจุบัน</label>
                </div>

                <div class="flex gap-3 pt-4">
                    <button type="button" @click="editModal = false"
                        class="flex-1 py-3 bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold rounded-xl transition-all">
                        ยกเลิก
                    </button>
                    <button type="submit"
                        class="flex-1 py-3 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-semibold rounded-xl transition-all shadow-lg shadow-indigo-200">
                        บันทึกการแก้ไข
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'ยืนยันการลบช่าง?',
                text: "ข้อมูลนี้จะไม่สามารถกู้คืนได้",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: '<i class="fas fa-trash"></i> ลบเลย',
                cancelButtonText: 'ยกเลิก',
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl',
                    cancelButton: 'rounded-xl'
                }
            }).then((result) => {
                if (result.isConfirmed) window.location.href = `?delete_mechanic=${id}&tab=mechanics`;
            });
        }

        function confirmDeleteModel(id) {
            Swal.fire({
                title: 'ยืนยันลบรุ่นรถ?',
                text: "ข้อมูลนี้จะไม่สามารถกู้คืนได้",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: '<i class="fas fa-trash"></i> ลบเลย',
                cancelButtonText: 'ยกเลิก',
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl',
                    cancelButton: 'rounded-xl'
                }
            }).then((result) => {
                if (result.isConfirmed) window.location.href = `?delete_model=${id}&tab=models`;
            });
        }

        function confirmDeleteType(id) {
            Swal.fire({
                title: 'ยืนยันลบประเภทงาน?',
                text: "ข้อมูลนี้จะไม่สามารถกู้คืนได้",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: '<i class="fas fa-trash"></i> ลบเลย',
                cancelButtonText: 'ยกเลิก',
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl',
                    cancelButton: 'rounded-xl'
                }
            }).then((result) => {
                if (result.isConfirmed) window.location.href = `?delete_type=${id}&tab=types`;
            });
        }

        // Show Alerts
        const params = new URLSearchParams(window.location.search);
        if (params.has('msg')) {
            const msg = params.get('msg');
            let title = 'สำเร็จ!';
            let text = 'ทำรายการเรียบร้อยแล้ว';

            if (msg === 'added') {
                title = 'บันทึกสำเร็จ';
                text = 'เพิ่มข้อมูลเรียบร้อยแล้ว';
            } else if (msg === 'updated') {
                title = 'อัปเดตสำเร็จ';
                text = 'แก้ไขข้อมูลเรียบร้อยแล้ว';
            } else if (msg === 'deleted') {
                title = 'ลบข้อมูลสำเร็จ';
                text = 'ลบรายการข้อมูลเรียบร้อยแล้ว';
            }

            Swal.fire({
                icon: 'success',
                title: title,
                text: text,
                timer: 1500,
                showConfirmButton: false,
                customClass: { popup: 'rounded-2xl' }
            });
            window.history.replaceState({}, document.title, window.location.pathname + (params.get('tab') ? '?tab=' + params.get('tab') : ''));
        }
        if (params.has('error')) {
            const errorText = params.get('error') === 'has_jobs'
                ? 'ไม่สามารถลบได้เนื่องจากช่างมีงานค้างอยู่'
                : (params.get('error') === 'type_exists' ? 'ประเภทงานนี้มีอยู่แล้วในระบบ' : 'รุ่นรถนี้มีอยู่แล้วในระบบ');
            Swal.fire({
                icon: 'error',
                title: 'ผิดพลาด',
                text: errorText,
                customClass: { popup: 'rounded-2xl' }
            });
        }
    </script>
</body>

</html>