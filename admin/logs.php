<?php
session_start();
require_once '../assets/config/db.php';
require_once '../assets/lib/auth.php';

checkAdmin();

// Filter Logic
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$where_clauses = ["1=1"];
$params = [];

if ($date_from) {
    $where_clauses[] = "DATE(l.created_at) >= ?";
    $params[] = $date_from;
}
if ($date_to) {
    $where_clauses[] = "DATE(l.created_at) <= ?";
    $params[] = $date_to;
}
if ($search) {
    $where_clauses[] = "(l.action LIKE ? OR l.description LIKE ? OR u.username LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = implode(" AND ", $where_clauses);

// Pagination
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Count Total
$count_stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM system_logs l
    LEFT JOIN users u ON l.user_id = u.id
    WHERE $where_sql
");
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// Fetch Logs
$sql = "
    SELECT l.*, u.username 
    FROM system_logs l
    LEFT JOIN users u ON l.user_id = u.id
    WHERE $where_sql
    ORDER BY l.created_at DESC
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BYD Pride Auto | System Logs</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap');

        body {
            font-family: 'Sarabun', sans-serif;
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

<body x-data="{ sidebarToggle: false }"
    class="bg-slate-50 text-slate-900 antialiased selection:bg-indigo-500 selection:text-white">

    <div class="flex h-screen overflow-hidden">

        <?php include 'layout/sidebar.php'; ?>

        <div class="relative flex flex-col flex-1 overflow-hidden">

            <?php include 'layout/header.php'; ?>

            <main class="flex-1 overflow-y-auto p-4 md:p-8 space-y-8 no-scrollbar scroll-smooth">

                <!-- Title & Filter -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-800 tracking-tight">System Logs</h1>
                        <p class="text-slate-500 text-sm font-medium mt-1">ประวัติการใช้งานและกิจกรรมในระบบ</p>
                    </div>
                </div>

                <!-- Filter Card -->
                <div class="bg-white rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-200 p-6">
                    <form method="GET" class="flex flex-wrap gap-4 items-end">
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1">ค้นหา</label>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                                placeholder="Action, รายละเอียด..."
                                class="px-4 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all w-64">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1">ตั้งแต่วันที่</label>
                            <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>"
                                class="px-4 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1">ถึงวันที่</label>
                            <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>"
                                class="px-4 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all">
                        </div>
                        <button type="submit"
                            class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-xl transition-colors shadow-sm shadow-indigo-200 flex items-center gap-2">
                            <span class="material-symbols-rounded">filter_alt</span> กรองข้อมูล
                        </button>
                        <a href="logs.php"
                            class="px-6 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 font-medium rounded-xl transition-colors">ล้างค่า</a>
                    </form>
                </div>

                <!-- Table -->
                <div
                    class="bg-white rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-200 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr
                                    class="bg-slate-50 border-b border-slate-100 text-xs uppercase text-slate-500 font-bold tracking-wider">
                                    <th class="px-6 py-4">Time</th>
                                    <th class="px-6 py-4">User</th>
                                    <th class="px-6 py-4">Action</th>
                                    <th class="px-6 py-4">Description</th>
                                    <th class="px-6 py-4">IP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                <?php if (count($logs) > 0): ?>
                                    <?php foreach ($logs as $log): ?>
                                        <tr class="hover:bg-slate-50/80 transition-colors">
                                            <td class="px-6 py-4 whitespace-nowrap text-slate-500">
                                                <?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?>
                                            </td>
                                            <td class="px-6 py-4 font-medium text-slate-700">
                                                <?php if ($log['username']): ?>
                                                    <span
                                                        class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-700 px-2 py-1 rounded-md text-xs font-bold">
                                                        <span class="material-symbols-rounded text-[14px]">person</span>
                                                        <?= htmlspecialchars($log['username']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-slate-400 italic">System / Unknown</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span class="px-2 py-1 rounded-md text-xs font-bold border 
                                                    <?=
                                                        strpos($log['action'], 'DELETE') !== false ? 'bg-red-50 text-red-600 border-red-100' :
                                                        (strpos($log['action'], 'CREATE') !== false ? 'bg-emerald-50 text-emerald-600 border-emerald-100' :
                                                            (strpos($log['action'], 'UPDATE') !== false ? 'bg-amber-50 text-amber-600 border-amber-100' :
                                                                'bg-slate-100 text-slate-600 border-slate-200'))
                                                        ?>">
                                                    <?= htmlspecialchars($log['action']) ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-slate-600 max-w-md truncate"
                                                title="<?= htmlspecialchars($log['description']) ?>">
                                                <?= htmlspecialchars($log['description']) ?>
                                            </td>
                                            <td class="px-6 py-4 text-slate-400 font-mono text-xs">
                                                <?= htmlspecialchars($log['ip_address']) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                            ไม่พบข้อมูล Log
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between bg-slate-50/50">
                            <span class="text-sm text-slate-500">
                                หน้าที่
                                <?= $page ?> จาก
                                <?= $total_pages ?> (ทั้งหมด
                                <?= $total_rows ?> รายการ)
                            </span>
                            <div class="flex gap-2">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>"
                                        class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-slate-600 hover:bg-slate-50 shadow-sm transition-colors text-sm">ก่อนหน้า</a>
                                <?php endif; ?>
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>"
                                        class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-slate-600 hover:bg-slate-50 shadow-sm transition-colors text-sm">ถัดไป</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            </main>
        </div>
    </div>
</body>

</html>