<?php
// Notification Logic: "Number of jobs created since last view"
$last_notif_check = isset($_COOKIE['admin_last_notif_check'])
  ? $_COOKIE['admin_last_notif_check']
  : date('Y-m-d H:i:s', strtotime('-1 days')); // Default to 24 hours ago if no cookie

// Fetch NEW jobs count (for Badge)
$new_jobs_stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM jobs 
    WHERE received_at > ?
");
$new_jobs_stmt->execute([$last_notif_check]);
$notification_count = $new_jobs_stmt->fetchColumn();

// Fetch Recent Jobs for Dropdown (Still show recent ones regardless of read status, or just new ones?)
// User request implies "Show new jobs". But usually a notification list shows history too.
// Let's show top 10 most recent, but highlight new ones visually if needed.
// For now, let's keep the query fetching recent jobs to populate the list.
$recent_jobs_stmt = $pdo->query("
    SELECT j.id, j.received_at, j.status, v.license_plate, v.model_year
    FROM jobs j
    JOIN vehicles v ON j.vehicle_id = v.id
    ORDER BY j.received_at DESC
    LIMIT 10
");
$recent_jobs = $recent_jobs_stmt->fetchAll();
?>
<header
  class="bg-gradient-to-r from-violet-600/90 via-fuchsia-600/90 to-pink-500/90 border-b border-white/10 h-16 flex items-center justify-between px-4 lg:px-8 shrink-0 sticky top-0 z-40 transition-all duration-300 shadow-lg backdrop-blur-sm">

  <div class="flex items-center gap-4">
    <!-- Hamburger for Mobile -->
    <button @click.stop="sidebarToggle = !sidebarToggle"
      class="lg:hidden text-white hover:text-white transition-all p-2 rounded-lg hover:bg-white/20 bg-white/10 shadow-lg backdrop-blur-sm">
      <span class="material-symbols-rounded text-[24px] drop-shadow-md">menu</span>
    </button>

    <!-- Search Bar -->
    <div class="relative hidden sm:block group">
      <form action="all_jobs.php" method="GET">
        <span
          class="material-symbols-rounded absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-violet-600 transition-colors text-[22px]">search</span>
        <input type="text" name="search" placeholder="ค้นหางานซ่อม..."
          value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>"
          class="pl-10 pr-4 py-2 bg-white/95 border-none rounded-full text-sm outline-none w-64 transition-all focus:w-80 placeholder-slate-400 text-slate-700 font-medium shadow-[0_2px_10px_-2px_rgba(0,0,0,0.1)] focus:ring-2 focus:ring-white/50" />
      </form>
    </div>
  </div>

  <div class="flex items-center gap-6">
    <!-- Notification -->
    <div class="relative" x-data="{ notifOpen: false }">
      <button @click="notifOpen = !notifOpen"
        class="relative text-white hover:text-white transition-all p-2.5 rounded-full hover:bg-white/30 bg-white/10 shadow-lg backdrop-blur-sm group">
        <span
          class="material-symbols-rounded group-hover:animate-swing origin-top text-[24px] drop-shadow-md">notifications</span>
        <?php if ($notification_count > 0): ?>
          <span
            class="notification-badge absolute -top-1 -right-1 min-w-[20px] h-5 bg-rose-500 rounded-full border-2 border-white shadow-lg flex items-center justify-center text-white text-xs font-bold px-1.5 transition-all duration-200">
            <?= $notification_count ?>
          </span>
        <?php endif; ?>
      </button>

      <!-- Notification Dropdown -->
      <div x-show="notifOpen" @click.away="notifOpen = false" x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute right-0 top-full mt-2 w-80 bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden"
        style="display: none;">

        <!-- Header -->
        <div class="bg-gradient-to-r from-violet-600 to-fuchsia-600 px-4 py-3">
          <h3 class="text-white font-bold text-sm">งานใหม่ (24 ชั่วโมงล่าสุด)</h3>
        </div>

        <!-- Notification List -->
        <div class="max-h-96 overflow-y-auto">
          <?php if (empty($recent_jobs)): ?>
            <div class="p-8 text-center text-slate-400">
              <span class="material-symbols-rounded text-5xl opacity-30">notifications_off</span>
              <p class="mt-2 text-sm">ไม่มีงานใหม่</p>
            </div>
          <?php else: ?>
            <?php foreach ($recent_jobs as $job):
              $date_display = date('d/m/y', strtotime($job['received_at']));
              $status_colors = [
                'Waiting' => 'bg-amber-100 text-amber-700',
                'Fixing' => 'bg-blue-100 text-blue-700',
                'Paused' => 'bg-red-100 text-red-700',
                'Done' => 'bg-emerald-100 text-emerald-700'
              ];
              $status_labels = [
                'Waiting' => 'รอคิว',
                'Fixing' => 'กำลังซ่อม',
                'Paused' => 'พักงาน',
                'Done' => 'เสร็จสิ้น'
              ];
              ?>
              <a href="../jobs/update.php?id=<?= $job['id'] ?>&from=dashboard"
                class="block px-4 py-3 hover:bg-slate-50 transition-colors border-b border-slate-100 last:border-0">
                <div class="flex items-start gap-3">
                  <div
                    class="w-10 h-10 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600 shrink-0">
                    <span class="material-symbols-rounded text-[20px]">build</span>
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-slate-800 truncate">งานใหม่
                      #<?= str_pad($job['id'], 5, '0', STR_PAD_LEFT) ?></p>
                    <p class="text-xs text-slate-600 mt-0.5"><?= htmlspecialchars($job['license_plate']) ?> -
                      <?= htmlspecialchars($job['model_year']) ?>
                    </p>
                    <div class="flex items-center gap-2 mt-1">
                      <span
                        class="px-2 py-0.5 rounded-full text-[10px] font-semibold <?= $status_colors[$job['status']] ?>">
                        <?= $status_labels[$job['status']] ?>
                      </span>
                      <span class="text-[10px] text-slate-400"><?= $date_display ?></span>
                    </div>
                  </div>
                </div>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- Footer -->
        <?php if (!empty($recent_jobs)): ?>
          <div class="bg-slate-50 px-4 py-2 border-t">
            <a href="all_jobs.php"
              class="text-xs text-indigo-600 hover:text-indigo-700 font-semibold flex items-center justify-center gap-1">
              ดูทั้งหมด
              <span class="material-symbols-rounded text-[16px]">arrow_forward</span>
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- User Profile -->
    <div class="flex items-center gap-3 pl-6 border-l border-white/30">
      <div class="text-right hidden md:block">
        <p class="text-sm font-bold text-white tracking-tight">
          <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>
        </p>
        <p class="text-xs text-white/70 font-medium">ผู้ดูแลระบบสูงสุด</p>
      </div>
      <div
        class="w-11 h-11 bg-white rounded-full flex items-center justify-center text-violet-600 font-bold border-2 border-white/50 shadow-lg ring-2 ring-white/20 transition-all hover:scale-110 hover:shadow-xl cursor-pointer text-lg">
        <?php echo substr($_SESSION['username'] ?? 'A', 0, 2); ?>
      </div>
    </div>
  </div>
</header>

<script>
  // ===== REAL-TIME NOTIFICATION SYSTEM =====

  // Helper to get cookie
  function getCookie(name) {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) return parts.pop().split(';').shift();
    return null;
  }

  // Helper to set cookie
  function setCookie(name, value, days) {
    let expires = "";
    if (days) {
      const date = new Date();
      date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
      expires = "; expires=" + date.toUTCString();
    }
    document.cookie = name + "=" + (value || "") + expires + "; path=/";
  }

  // Initial Check Time from Cookie, or default
  let lastCheckTime = decodeURIComponent(getCookie('admin_last_notif_check') || '<?php echo date('Y-m-d H:i:s', strtotime('-1 days')); ?>');

  // Toast Notification Display
  function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `fixed top-20 right-4 z-50 px-6 py-4 rounded-xl shadow-2xl transform translate-x-0 transition-all duration-500 ease-out ${type === 'success' ? 'bg-gradient-to-r from-emerald-500 to-teal-500' :
      type === 'error' ? 'bg-gradient-to-r from-red-500 to-pink-500' :
        'bg-gradient-to-r from-violet-600 to-fuchsia-600'
      } text-white flex items-center gap-3 min-w-[300px] animate-slide-in`;

    toast.innerHTML = `
      <span class="material-symbols-rounded text-2xl">notifications_active</span>
      <div class="flex-1">
        <p class="font-bold text-sm">งานใหม่เข้าระบบ!</p>
        <p class="text-xs opacity-90">${message}</p>
      </div>
      <button onclick="this.parentElement.remove()" class="hover:bg-white/20 p-1 rounded-lg transition-colors">
        <span class="material-symbols-rounded text-lg">close</span>
      </button>
    `;

    document.body.appendChild(toast);

    // Auto remove after 5 seconds
    setTimeout(() => {
      toast.style.transform = 'translateX(400px)';
      toast.style.opacity = '0';
      setTimeout(() => toast.remove(), 500);
    }, 5000);

    // Play notification sound (optional)
    playNotificationSound();
  }

  // Optional: Play notification sound
  function playNotificationSound() {
    try {
      const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBSuBzvLZiTYHGGS57+idizcIEl2+7OyRSgsLVKzp56tWGAg+md3z0H4yBiiB0fPaizsIGGe+8N6USRQLVK7q7KVRFAg+muDzz3wvBSh/y/LdiTQHGGi87+yRTwsIUavp56xVFwhGoeD0yXkwBSh/zvPeijoIF2m98d+STwsHUKzo5q1UGAY+neDzynkxBSh/zvPdizsIG2k=');
      audio.volume = 0.3;
      audio.play().catch(() => { }); // Ignore if blocked by browser
    } catch (e) {
      // Silent fail
    }
  }

  // Update notification badge
  function updateNotificationBadge(count) {
    const badge = document.querySelector('.notification-badge');
    const badgeContainer = document.querySelector('.relative.text-white'); // The button

    if (badge) {
      if (count > 0) {
        badge.textContent = count > 9 ? '9+' : count;
        badge.style.display = 'flex';
        badge.style.opacity = '1';
        badge.style.transform = 'scale(1)';
      } else {
        badge.style.opacity = '0';
        badge.style.transform = 'scale(0)';
        setTimeout(() => badge.style.display = 'none', 200);
      }
    } else if (count > 0 && badgeContainer) {
      // Create badge if it doesn't exist but we have count
      const newBadge = document.createElement('span');
      newBadge.className = 'notification-badge absolute -top-1 -right-1 min-w-[20px] h-5 bg-rose-500 rounded-full border-2 border-white shadow-lg flex items-center justify-center text-white text-xs font-bold px-1.5 transition-all duration-200';
      newBadge.textContent = count > 9 ? '9+' : count;
      badgeContainer.appendChild(newBadge);
    }
  }

  // Check for new jobs
  async function checkNewJobs() {
    try {
      // Use the last check time from cookie
      const currentCheckTime = decodeURIComponent(getCookie('admin_last_notif_check') || '<?php echo date('Y-m-d H:i:s', strtotime('-1 days')); ?>');

      const response = await fetch(`api/check_new_jobs.php?last_check=${encodeURIComponent(currentCheckTime)}`);
      const data = await response.json();

      if (data.success) {
        // Always update badge with server count
        // Note: data.new_count is count > last_check
        updateNotificationBadge(data.new_count);
      }

    } catch (error) {
      console.error('Error checking new jobs:', error);
    }
  }

  // Refresh notification dropdown content
  function refreshNotificationList() {
    // Reload the page silently to get new notifications
    // Or use AJAX to update the dropdown content
    setTimeout(() => {
      window.location.reload();
    }, 1000);
  }

  // Start polling every 30 seconds
  document.addEventListener('DOMContentLoaded', function () {
    const notifBadge = document.querySelector('.notification-badge');
    const notifButton = document.querySelector('[x-data*="notifOpen"]');

    // Initial badge state check can rely on PHP rendered state
    // But in case of cached page/back button, re-verify:
    const lastViewed = decodeURIComponent(getCookie('admin_last_notif_check') || '');

    // Mark as read when dropdown opens
    if (notifButton && notifButton.querySelector('button')) {
      // Note: The x-data is on a div wrapping the button, but my selector above selects the div.
      // Wait, the structure is: <div x-data...><button @click...>
      // So I need to attach to the button.
    }

    // Fix selector: notifButton currently selects the BUTTON based on earlier code? 
    // No, current code: <div x-data="{ notifOpen: false }"> <button @click...
    const notifClickable = document.querySelector('[x-data*="notifOpen"] button');

    if (notifClickable) {
      notifClickable.addEventListener('click', function () {
        // Update Cookie to NOW
        const now = new Date();
        // Format YYYY-MM-DD HH:mm:ss
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        const timestamp = `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;

        setCookie('admin_last_notif_check', timestamp, 365); // Save for 1 year
        lastCheckTime = timestamp;

        // Reset Badge UI immediately
        const badge = document.querySelector('.notification-badge');
        if (badge) {
          badge.style.opacity = '0';
          badge.style.transform = 'scale(0)';
          setTimeout(() => {
            badge.style.display = 'none';
            badge.textContent = '0';
          }, 200);
        }
      });
    }

    // Start real-time polling
    setInterval(checkNewJobs, 5000); // Check every 5 seconds
  });
</script>

<style>
  @keyframes slide-in {
    from {
      transform: translateX(400px);
      opacity: 0;
    }

    to {
      transform: translateX(0);
      opacity: 1;
    }
  }

  .animate-slide-in {
    animation: slide-in 0.5s ease-out;
  }
</style>