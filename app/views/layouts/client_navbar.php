<nav class="h-20 bg-white/80 backdrop-blur-md border-b border-gray-100 px-8 flex items-center justify-between sticky top-0 z-[100] transition-all duration-300">
    <!-- Logo -->
    <div class="flex items-center space-x-2">
        <a href="<?php echo base_url('client'); ?>" class="flex items-center space-x-4 group">
            <?php $logo_variant = 'light'; include APP_PATH . '/views/components/logo.php'; ?>
            <div class="leading-none">
                <span class="text-xl font-black tracking-tighter text-gray-900 block">Communifund</span>
                <span class="text-[13px] font-bold text-gray-800 tracking-tight -mt-1 block">Assistance System</span>
            </div>
        </a>
    </div>

    <!-- Spacer -->
    <div class="flex-1"></div>

    <!-- Actions -->
    <div class="flex items-center space-x-12 text-optimum-dark">
        <div class="hidden lg:flex items-center space-x-6 mr-6 flex-wrap justify-end">
            <a href="<?php echo base_url('client'); ?>" class="text-[13px] font-black text-optimum-dark hover:text-optimum-red transition-all tracking-tight uppercase relative group">
                Home
                <span class="absolute -bottom-1 left-0 w-0 h-0.5 bg-optimum-red transition-all group-hover:w-full"></span>
            </a>
            <a href="<?php echo base_url('client/track'); ?>" class="text-[13px] font-black text-optimum-dark hover:text-optimum-red transition-all tracking-tight uppercase relative group">
                Track Status
                <span class="absolute -bottom-1 left-0 w-0 h-0.5 bg-optimum-red transition-all group-hover:w-full"></span>
            </a>
            <a href="<?php echo base_url('client/details'); ?>" class="text-[13px] font-black text-optimum-dark hover:text-optimum-red transition-all tracking-tight uppercase relative group">
                View Details
                <span class="absolute -bottom-1 left-0 w-0 h-0.5 bg-optimum-red transition-all group-hover:w-full"></span>
            </a>
            <a href="<?php echo base_url('client/contact'); ?>" class="text-[13px] font-black text-optimum-dark hover:text-optimum-red transition-all tracking-tight uppercase relative group">
                Contact Us
                <span class="absolute -bottom-1 left-0 w-0 h-0.5 bg-optimum-red transition-all group-hover:w-full"></span>
            </a>

            <!-- Notification Bell -->
            <div class="relative flex items-center">
                <button id="client-notification-bell" class="w-9 h-9 flex items-center justify-center relative text-optimum-dark hover:text-optimum-red transition-all group">
                    <i class="fas fa-bell text-lg"></i>
                    <span id="client-notification-badge" class="absolute top-1 right-1 w-2 h-2 bg-optimum-red rounded-full border-2 border-white group-hover:scale-125 transition-transform hidden"></span>
                </button>

                <!-- Notifications Dropdown -->
                <div id="client-notification-dropdown" class="absolute right-0 top-12 mt-2 w-80 sm:w-96 bg-white rounded-xl shadow-[0_10px_40px_-10px_rgba(0,0,0,0.15)] border border-gray-100 overflow-hidden hidden animate-in fade-in slide-in-from-top-4 duration-200 z-[100]">
                    <div class="p-4 border-b border-gray-100 flex items-center justify-between bg-white">
                        <h3 class="text-xs font-bold text-gray-900 uppercase tracking-widest">Announcements</h3>
                    </div>
                    <div id="client-notification-items" class="max-h-[350px] overflow-y-auto divide-y divide-gray-50">
                        <!-- Items populated via JS -->
                        <div class="p-8 text-center">
                            <i class="fas fa-circle-notch fa-spin text-gray-300 text-xl mb-2"></i>
                            <p class="text-xs font-medium text-gray-400">Loading...</p>
                        </div>
                    </div>
                </div>
            </div>

            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const bell = document.getElementById('client-notification-bell');
                const dropdown = document.getElementById('client-notification-dropdown');
                const badge = document.getElementById('client-notification-badge');
                const itemsContainer = document.getElementById('client-notification-items');

                function fetchClientNotifications() {
                    fetch('<?php echo base_url('client/announcements/ajax'); ?>')
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                // Update items
                                if (data.notifications.length === 0) {
                                    itemsContainer.innerHTML = `
                                        <div class="p-10 text-center">
                                            <p class="text-xs font-bold text-gray-400 italic">No announcements yet</p>
                                        </div>
                                    `;
                                    badge.classList.add('hidden');
                                } else {
                                    badge.classList.remove('hidden'); // Show badge if there are announcements
                                    itemsContainer.innerHTML = data.notifications.map(n => `
                                        <div class="p-4 hover:bg-gray-50 transition-colors cursor-default group">
                                            <div class="flex items-start space-x-3">
                                                <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-500 flex items-center justify-center text-xs shrink-0">
                                                    <i class="fas fa-bullhorn"></i>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-[10px] font-black text-rose-500 uppercase tracking-widest mb-0.5">${n.title}</p>
                                                    <p class="text-xs font-medium text-gray-700 leading-tight mb-1">${n.content}</p>
                                                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">${n.time}</p>
                                                </div>
                                            </div>
                                        </div>
                                    `).join('');
                                }
                            }
                        });
                }

                // Initial fetch
                fetchClientNotifications();

                // Toggle dropdown
                if(bell) {
                    bell.addEventListener('click', function(e) {
                        e.stopPropagation();
                        dropdown.classList.toggle('hidden');
                        if (!dropdown.classList.contains('hidden')) {
                            fetchClientNotifications();
                        }
                    });
                }

                // Close dropdown on click outside
                document.addEventListener('click', function() {
                    if(dropdown) dropdown.classList.add('hidden');
                });

                if(dropdown) {
                    dropdown.addEventListener('click', function(e) {
                        e.stopPropagation();
                    });
                }
            });
            </script>
        </div>
    </div>
</nav>

<!-- Bottom Navigation for Mobile -->
<?php
$mobileUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isHomeActive = ($mobileUri === '/' || $mobileUri === '/client' || $mobileUri === '/client/');
$isTrackActive = str_starts_with($mobileUri, '/client/track');
$isDetailsActive = str_starts_with($mobileUri, '/client/details');
?>
<nav aria-label="Mobile navigation" class="lg:hidden fixed bottom-0 left-0 right-0 bg-white/95 backdrop-blur-md border-t border-gray-200/80 z-[100] grid grid-cols-4 items-center h-16 pb-safe shadow-[0_-4px_16px_rgba(15,23,42,0.06)]">
    <!-- Home -->
    <a href="<?php echo base_url('client'); ?>" class="flex flex-col items-center justify-center h-full gap-1 transition-colors <?php echo $isHomeActive ? 'text-optimum-red' : 'text-slate-500 hover:text-optimum-red'; ?>">
        <i class="fas fa-home text-[18px]"></i>
        <span class="text-[11px] leading-none font-bold">Home</span>
    </a>

    <!-- Track -->
    <a href="<?php echo base_url('client/track'); ?>" class="flex flex-col items-center justify-center h-full gap-1 transition-colors <?php echo $isTrackActive ? 'text-optimum-red' : 'text-slate-500 hover:text-optimum-red'; ?>">
        <i class="fas fa-search text-[18px]"></i>
        <span class="text-[11px] leading-none font-bold">Track</span>
    </a>

    <!-- View Details -->
    <a href="<?php echo base_url('client/details'); ?>" class="flex flex-col items-center justify-center h-full gap-1 transition-colors <?php echo $isDetailsActive ? 'text-optimum-red' : 'text-slate-500 hover:text-optimum-red'; ?>">
        <i class="fas fa-file-alt text-[18px]"></i>
        <span class="text-[11px] leading-none font-bold">Details</span>
    </a>

    <!-- Menu -->
    <button type="button" id="client-mobile-toggle" class="flex flex-col items-center justify-center h-full gap-1 text-slate-500 hover:text-optimum-red transition-colors">
        <i class="fas fa-bars text-[18px]"></i>
        <span class="text-[11px] leading-none font-bold">Menu</span>
    </button>
</nav>

<!-- Mobile Menu Overlay -->
<div id="mobile-menu-overlay" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[60] hidden transition-opacity duration-300 opacity-0"></div>

<!-- Mobile Menu Drawer -->
<div id="mobile-menu" class="fixed top-0 right-0 h-full w-72 bg-white border-l border-gray-100 z-[70] translate-x-full transition-transform duration-500 ease-in-out shadow-2xl">
    <div class="p-6 flex flex-col h-full">
        <!-- Header -->
        <div class="flex items-center justify-between mb-8 pb-4 border-b border-gray-100">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Menu</h2>
                <p class="text-xs text-slate-500 mt-0.5">Communifund Assistance System</p>
            </div>
            <button id="close-mobile-menu" class="text-slate-400 hover:text-slate-900 text-2xl transition-colors">&times;</button>
        </div>
        
        <!-- Links -->
        <nav class="flex flex-col space-y-2 flex-1 overflow-y-auto">
            <a href="<?php echo base_url('client'); ?>#services" class="mobile-nav-link flex items-center justify-between py-4 px-4 rounded-xl hover:bg-slate-50 transition-colors group">
                <div class="flex items-center space-x-4">
                    <div class="w-10 h-10 bg-slate-50 rounded-xl flex items-center justify-center text-slate-600 group-hover:bg-rose-50 group-hover:text-rose-500 transition-colors">
                        <i class="fas fa-layer-group text-sm"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-700">How It Works</span>
                </div>
                <i class="fas fa-chevron-right text-slate-300 text-xs group-hover:text-slate-600 transition-colors"></i>
            </a>
            
            <a href="<?php echo base_url('client'); ?>#programs" class="mobile-nav-link flex items-center justify-between py-4 px-4 rounded-xl hover:bg-slate-50 transition-colors group">
                <div class="flex items-center space-x-4">
                    <div class="w-10 h-10 bg-slate-50 rounded-xl flex items-center justify-center text-slate-600 group-hover:bg-rose-50 group-hover:text-rose-500 transition-colors">
                        <i class="fas fa-th-large text-sm"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-700">Programs</span>
                </div>
                <i class="fas fa-chevron-right text-slate-300 text-xs group-hover:text-slate-600 transition-colors"></i>
            </a>
            
            <a href="<?php echo base_url('client/track'); ?>" class="mobile-nav-link flex items-center justify-between py-4 px-4 rounded-xl hover:bg-slate-50 transition-colors group">
                <div class="flex items-center space-x-4">
                    <div class="w-10 h-10 bg-slate-50 rounded-xl flex items-center justify-center text-slate-600 group-hover:bg-rose-50 group-hover:text-rose-500 transition-colors">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-700">Track Status</span>
                </div>
                <i class="fas fa-chevron-right text-slate-300 text-xs group-hover:text-slate-600 transition-colors"></i>
            </a>

            <a href="<?php echo base_url('client/details'); ?>" class="mobile-nav-link flex items-center justify-between py-4 px-4 rounded-xl hover:bg-slate-50 transition-colors group">
                <div class="flex items-center space-x-4">
                    <div class="w-10 h-10 bg-slate-50 rounded-xl flex items-center justify-center text-slate-600 group-hover:bg-rose-50 group-hover:text-rose-500 transition-colors">
                        <i class="fas fa-file-alt text-sm"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-700">View Details</span>
                </div>
                <i class="fas fa-chevron-right text-slate-300 text-xs group-hover:text-slate-600 transition-colors"></i>
            </a>

            <a href="<?php echo base_url('client/contact'); ?>" class="mobile-nav-link flex items-center justify-between py-4 px-4 rounded-xl hover:bg-slate-50 transition-colors group">
                <div class="flex items-center space-x-4">
                    <div class="w-10 h-10 bg-slate-50 rounded-xl flex items-center justify-center text-slate-600 group-hover:bg-rose-50 group-hover:text-rose-500 transition-colors">
                        <i class="fas fa-phone-alt text-sm"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-700">Contact Us</span>
                </div>
                <i class="fas fa-chevron-right text-slate-300 text-xs group-hover:text-slate-600 transition-colors"></i>
            </a>
        </nav>

        <!-- Footer in Drawer -->
        <div class="pt-6 border-t border-gray-100 mt-auto">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider text-center">Powered by Communifund</p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.getElementById('client-mobile-toggle');
    const close = document.getElementById('close-mobile-menu');
    const menu = document.getElementById('mobile-menu');
    const overlay = document.getElementById('mobile-menu-overlay');
    const links = document.querySelectorAll('.mobile-nav-link');

    function openMenu() {
        menu.classList.remove('translate-x-full');
        overlay.classList.remove('hidden');
        setTimeout(() => overlay.classList.add('opacity-100'), 10);
        document.body.style.overflow = 'hidden';
    }

    function closeMenu() {
        menu.classList.add('translate-x-full');
        overlay.classList.remove('opacity-100');
        setTimeout(() => {
            if (menu.classList.contains('translate-x-full')) {
                overlay.classList.add('hidden');
            }
        }, 500);
        document.body.style.overflow = '';
    }

    if (toggle) toggle.addEventListener('click', openMenu);
    if (close) close.addEventListener('click', closeMenu);
    if (overlay) overlay.addEventListener('click', closeMenu);
    
    links.forEach(link => {
        link.addEventListener('click', closeMenu);
    });
});
</script>
