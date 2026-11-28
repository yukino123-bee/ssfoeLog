<!-- Sidebar -->
<aside class="fixed left-0 top-0 h-screen w-72 bg-white text-slate-600 flex flex-col border-r border-slate-200/80 z-50 transition-transform lg:translate-x-0 -translate-x-full duration-300 shadow-[4px_0_24px_-12px_rgba(15,23,42,0.08)]" id="admin-sidebar">
    <!-- Brand Logo -->
    <a href="<?php echo base_url('admin/dashboard'); ?>" class="flex items-center space-x-3 px-6 h-16 border-b border-slate-100 group shrink-0">
        <?php $logo_variant = 'gradient'; include APP_PATH . '/views/components/logo.php'; ?>
        <div class="flex flex-col">
            <span class="text-[16px] font-extrabold text-slate-900 leading-none tracking-tight font-sans">Communifund</span>
            <span class="text-[10px] font-bold text-rose-600 uppercase tracking-widest mt-1">Admin Console</span>
        </div>
    </a>
    <!-- Navigation -->
    <div class="flex-1 overflow-y-auto p-3 sm:p-4 pr-2 custom-scrollbar">
        <?php
            // Fetch unread requests for sidebar badge
            require_once APP_PATH . '/models/Request.php';

            $sidebarRequestModel = new Request();
            $pendingRequestCount = $sidebarRequestModel->getPendingCount();

            $uri = $_SERVER['REQUEST_URI'];
            function nav_class(string $segment, string $uri): string {
                $active = strpos($uri, $segment) !== false;
                return $active
                    ? 'flex items-center space-x-3 px-3.5 py-2.5 rounded-xl bg-rose-50 text-rose-700 font-semibold ring-1 ring-inset ring-rose-200/70 transition-all group'
                    : 'flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-slate-600 font-medium hover:bg-slate-50 hover:text-slate-900 transition-all duration-200 group';
            }
        ?>

        <!-- MAIN MENU -->
        <div class="mb-6">
            <h3 class="px-3.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2.5">Main Menu</h3>
            <div class="space-y-1">
                <a href="<?php echo base_url('admin/dashboard'); ?>" class="<?php echo nav_class('dashboard', $uri); ?>">
                    <i class="fas fa-home text-sm w-5 text-center opacity-80 group-hover:opacity-100 transition-opacity"></i>
                    <span class="text-sm">Dashboard</span>
                </a>
                <a href="<?php echo base_url('admin/requests'); ?>" class="<?php
                    $isAllRequests = strpos($uri, '/admin/requests') !== false && strpos($uri, 'type=') === false && strpos($uri, '/view') === false && strpos($uri, 'pdf-builder') === false;
                    echo $isAllRequests
                        ? 'flex items-center space-x-3 px-3.5 py-2.5 rounded-xl bg-rose-50 text-rose-700 font-semibold ring-1 ring-inset ring-rose-200/70 transition-all group'
                        : 'flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-slate-600 font-medium hover:bg-slate-50 hover:text-slate-900 transition-all duration-200 group';
                ?>">
                    <i class="fas fa-list-alt text-sm w-5 text-center opacity-80 group-hover:opacity-100 transition-opacity"></i>
                    <span class="text-sm flex-1">All Requests</span>
                    <?php if ($pendingRequestCount > 0): ?>
                        <span class="bg-rose-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center shadow-sm">
                            <?php echo $pendingRequestCount; ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a href="<?php echo base_url('admin/reports'); ?>" class="<?php echo nav_class('reports', $uri); ?>">
                    <i class="fas fa-chart-bar text-sm w-5 text-center opacity-80 group-hover:opacity-100 transition-opacity"></i>
                    <span class="text-sm">Reports</span>
                </a>
                <a href="<?php echo base_url('admin/requests/pdf-builder'); ?>" class="<?php echo nav_class('pdf-builder', $uri); ?>">
                    <i class="fas fa-file-pdf text-sm w-5 text-center opacity-80 group-hover:opacity-100 transition-opacity"></i>
                    <span class="text-sm">Residents PDF Export</span>
                </a>
                <a href="<?php echo base_url('admin/programs'); ?>" class="<?php echo nav_class('programs', $uri); ?>">
                    <i class="fas fa-line-chart text-sm w-5 text-center opacity-80 group-hover:opacity-100 transition-opacity"></i>
                    <span class="text-sm">Programs</span>
                </a>
                <a href="<?php echo base_url('admin/announcements'); ?>" class="<?php echo nav_class('announcements', $uri); ?>">
                    <i class="fas fa-bullhorn text-sm w-5 text-center opacity-80 group-hover:opacity-100 transition-opacity"></i>
                    <span class="text-sm">Announcements</span>
                </a>
                <a href="<?php echo base_url('admin/inquiries'); ?>" class="<?php echo nav_class('inquiries', $uri); ?>">
                    <i class="fas fa-inbox text-sm w-5 text-center opacity-80 group-hover:opacity-100 transition-opacity"></i>
                    <span class="text-sm">Inbox</span>
                </a>
            </div>
        </div>

        <!-- SYSTEM -->
        <div class="mb-6">
            <h3 class="px-3.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2.5">System</h3>
            <div class="space-y-1">
                <a href="<?php echo base_url('admin/system-status'); ?>" class="<?php echo nav_class('system-status', $uri); ?>">
                    <i class="fas fa-server text-sm w-5 text-center opacity-80 group-hover:opacity-100 transition-opacity"></i>
                    <span class="text-sm">Website Settings</span>
                </a>
                <a href="<?php echo base_url('admin/backups'); ?>" class="<?php echo nav_class('backups', $uri); ?>">
                    <i class="fas fa-database text-sm w-5 text-center opacity-80 group-hover:opacity-100 transition-opacity"></i>
                    <span class="text-sm">Backup &amp; Restore</span>
                </a>
                <a href="<?php echo base_url('admin/security'); ?>" class="<?php echo nav_class('security', $uri); ?>">
                    <i class="fas fa-user-shield text-sm w-5 text-center opacity-80 group-hover:opacity-100 transition-opacity"></i>
                    <span class="text-sm">Account Security</span>
                </a>
                <form method="POST" action="<?php echo base_url('logout'); ?>" class="pt-4 mt-4 border-t border-slate-100">
                    <input type="hidden" name="csrf_token" value="<?php echo escape_output(generate_csrf_token(), 'attr'); ?>">
                    <button type="submit" class="w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-slate-600 font-medium hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 transition-all duration-200 group border border-slate-200/80">
                    <i class="fas fa-sign-out-alt text-sm w-5 text-center opacity-80 group-hover:opacity-100 transition-opacity"></i>
                    <span class="text-sm">Log Out</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</aside>


<!-- Overlay for mobile -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden backdrop-blur-sm"></div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const toggle = document.getElementById('mobile-toggle');
        const sidebar = document.getElementById('admin-sidebar');
        const overlay = document.getElementById('sidebar-overlay');

        if (toggle && sidebar && overlay) {
            toggle.addEventListener('click', () => {
                sidebar.classList.toggle('-translate-x-full');
                overlay.classList.toggle('hidden');
            });

            overlay.addEventListener('click', () => {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            });
        }
    });
</script>
