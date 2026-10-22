<?php
$title = $title ?? "Contact Us - " . APP_NAME;
$body_class = "bg-optimum-gray font-sans relative text-slate-950";
require_once APP_PATH . '/views/layouts/header.php';
?>
    <?php require_once APP_PATH . '/views/layouts/client_navbar.php'; ?>

    <!-- Fixed Back Button -->
    <a href="<?php echo base_url('client'); ?>" aria-label="Back to home"
       class="fixed top-24 left-6 z-50 w-12 h-12 md:w-14 md:h-14 bg-white/80 backdrop-blur-md shadow-2xl border border-white flex items-center justify-center text-slate-800 hover:text-optimum-red rounded-full transition-all duration-300 hover:scale-110 active:scale-95 group">
        <i class="fas fa-arrow-left group-hover:-translate-x-1 transition-transform"></i>
    </a>

        <!-- Contact Section -->
        <main class="min-h-screen py-20 md:py-28 px-4 md:px-8 relative z-10">
            <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-2 gap-12 md:gap-20">
                <div class="space-y-10">
                    <div>
                        <p class="text-[11px] font-black text-optimum-red uppercase tracking-super-wide mb-4">Contact Us</p>
                        <h2 class="text-4xl md:text-5xl font-black text-optimum-dark tracking-tight uppercase">Get in Touch</h2>
                    </div>
                    <div class="space-y-6">
                        <div class="flex items-start space-x-6">
                            <div class="w-12 h-12 bg-white flex flex-shrink-0 items-center justify-center shadow-lg text-optimum-red transition-transform hover:scale-110"><i class="fas fa-envelope"></i></div>
                            <div>
                                <p class="text-[10px] font-black uppercase tracking-widest opacity-40 mb-1">Email Address</p>
                                <p class="text-base md:text-lg font-black text-optimum-dark break-all">support@communifund.gov</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-6">
                            <div class="w-12 h-12 bg-white flex flex-shrink-0 items-center justify-center shadow-lg text-optimum-red transition-transform hover:scale-110"><i class="fas fa-phone"></i></div>
                            <div>
                                <p class="text-[10px] font-black uppercase tracking-widest opacity-40 mb-1">Phone Number</p>
                                <p class="text-base md:text-lg font-black text-optimum-dark">+63 918 743 9096</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-6 md:p-12 shadow-2xl relative w-[95%] md:w-full mx-auto">
                    <div class="absolute -top-4 -right-4 w-12 h-12 bg-optimum-red flex items-center justify-center text-white text-xl shadow-lg">
                        <i class="fas fa-envelope"></i>
                    </div>

                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="mb-6 bg-emerald-50 border border-emerald-100 text-emerald-800 px-4 py-3 rounded-lg flex items-center space-x-3 animate-fade-in">
                            <i class="fas fa-check-circle"></i>
                            <span class="text-sm font-bold"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="mb-6 bg-rose-50 border border-rose-100 text-rose-800 px-4 py-3 rounded-lg flex items-center space-x-3 animate-fade-in">
                            <i class="fas fa-exclamation-circle"></i>
                            <span class="text-sm font-bold"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></span>
                        </div>
                    <?php endif; ?>

                    <form action="<?php echo base_url('client/contact/submit'); ?>" method="POST" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <input type="text" name="name" required placeholder="FULL NAME (FIRST NAME/MIDDLE NAME/LAST NAME)" class="w-full bg-optimum-gray px-6 py-4 text-[10px] font-black uppercase tracking-widest focus:outline-none border-l-2 border-transparent focus:border-optimum-red transition-all">
                            <input type="email" name="email" required placeholder="EMAIL ADDRESS" class="w-full bg-optimum-gray px-6 py-4 text-[10px] font-black uppercase tracking-widest focus:outline-none border-l-2 border-transparent focus:border-optimum-red transition-all">
                        </div>
                        <input type="text" name="subject" placeholder="SUBJECT" class="w-full bg-optimum-gray px-6 py-4 text-[10px] font-black uppercase tracking-widest focus:outline-none border-l-2 border-transparent focus:border-optimum-red transition-all">
                        <textarea name="message" required rows="4" placeholder="MESSAGE" class="w-full bg-optimum-gray px-6 py-4 text-[10px] font-black uppercase tracking-widest focus:outline-none border-l-2 border-transparent focus:border-optimum-red transition-all"></textarea>
                        <button type="submit" class="w-full py-5 bg-optimum-dark text-white font-black uppercase tracking-[0.2em] hover:bg-optimum-red transition-colors shadow-lg active:scale-95">SEND MESSAGE</button>
                    </form>

                    <!-- QR Code Post Section -->
                    <div class="mt-12 pt-12 border-t border-slate-100 text-center">
                        <p class="text-[11px] font-black text-optimum-red uppercase tracking-super-wide mb-4">Post & Share</p>
                        <h3 class="text-xl font-black text-optimum-dark tracking-tight uppercase mb-6">Apply via QR Code</h3>
                        <div class="inline-block p-4 bg-white shadow-xl border border-slate-100 rounded-2xl mb-4 group hover:scale-105 transition-transform duration-500">
                            <?php 
                                $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
                                $current_url = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_url('client');
                                $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($current_url);
                            ?>
                            <img src="<?php echo $qr_url; ?>" alt="Application QR Code" class="w-48 h-48 mx-auto">
                        </div>
                        <p class="text-xs font-bold opacity-40 uppercase tracking-widest">Scan to apply on your mobile device</p>
                    </div>
                </div>
            </div>
        </main>

    <style>
        .tracking-super-wide { letter-spacing: 0.3em; }
    </style>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
