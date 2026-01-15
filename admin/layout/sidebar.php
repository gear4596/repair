<!-- Sidebar: Dark Slate Theme -->
<aside
  class="fixed left-0 top-0 z-50 flex h-screen w-64 flex-col bg-slate-900 text-white transition-transform duration-300 lg:static lg:translate-x-0 shadow-2xl"
  :class="sidebarToggle ? 'translate-x-0' : '-translate-x-full'">
  <!-- Header -->
  <div class="flex items-center gap-3 px-6 py-8 border-b border-slate-800/50">
    <div class="bg-gradient-to-tr from-indigo-500 to-purple-500 p-2.5 rounded-xl shadow-lg shadow-indigo-500/20">
      <span class="material-symbols-rounded text-white">handyman</span>
    </div>
    <span
      class="font-bold text-lg tracking-wide bg-gradient-to-r from-white to-slate-400 bg-clip-text text-transparent">BYD
      Pride Auto | ADMIN</span>
  </div>

  <!-- Nav -->
  <nav class="flex-1 py-6 px-4 space-y-2 overflow-y-auto">

    <!-- Dashboard -->
    <a href="dashboard.php"
      class="group flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-200 ease-in-out hover:scale-[1.02] <?php echo strpos($_SERVER['PHP_SELF'], 'dashboard.php') ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-500/30' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
      <span class="material-symbols-rounded group-hover:animate-pulse">dashboard</span>
      <span class="font-medium">ภาพรวมระบบ</span>
    </a>

    <!-- Fix Jobs (Create) -->
    <a href="../jobs/create.php?from=admin"
      class="group flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-200 ease-in-out hover:scale-[1.02] <?php echo strpos($_SERVER['PHP_SELF'], 'create.php') ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-500/30' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
      <span class="material-symbols-rounded group-hover:rotate-12 transition-transform">add_circle</span>
      <span class="font-medium">เปิดงานซ่อม</span>
    </a>

    <!-- Mechanics -->
    <a href="settings.php?tab=mechanics"
      class="group flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-200 ease-in-out hover:scale-[1.02] <?php echo (strpos($_SERVER['REQUEST_URI'], 'settings.php?tab=mechanics') !== false || (strpos($_SERVER['REQUEST_URI'], 'settings.php') !== false && !strpos($_SERVER['REQUEST_URI'], 'tab='))) ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-500/30' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
      <span class="material-symbols-rounded group-hover:spin-slow">engineering</span>
      <span class="font-medium">รายชื่อช่าง</span>
    </a>

    <!-- Car Models -->
    <a href="settings.php?tab=models"
      class="group flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-200 ease-in-out hover:scale-[1.02] <?php echo strpos($_SERVER['REQUEST_URI'], 'settings.php?tab=models') !== false ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-500/30' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
      <span class="material-symbols-rounded group-hover:translate-x-1 transition-transform">directions_car</span>
      <span class="font-medium">รุ่นรถ (Car Models)</span>
    </a>

    <!-- Job Types -->
    <a href="settings.php?tab=types"
      class="group flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-200 ease-in-out hover:scale-[1.02] <?php echo strpos($_SERVER['REQUEST_URI'], 'settings.php?tab=types') !== false ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-500/30' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
      <span class="material-symbols-rounded group-hover:rotate-12 transition-transform">sell</span>
      <span class="font-medium">ประเภทงาน (Job Types)</span>
    </a>
    <!-- System Logs -->
    <a href="logs.php"
      class="group flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-200 ease-in-out hover:scale-[1.02] <?php echo strpos($_SERVER['PHP_SELF'], 'logs.php') ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-500/30' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
      <span class="material-symbols-rounded group-hover:text-indigo-400">history</span>
      <span class="font-medium">ประวัติการใช้งาน (Logs)</span>
    </a>
  </nav>

  <!-- Logout -->
  <div class="p-4 border-t border-slate-800/50">
    <a href="../logout.php"
      class="group flex items-center gap-3 text-slate-400 hover:text-rose-400 transition-colors w-full px-4 py-2 hover:bg-slate-800/50 rounded-lg">
      <span class="material-symbols-rounded">logout</span>
      <span class="font-medium">ออกจากระบบ</span>
    </a>
  </div>
</aside>