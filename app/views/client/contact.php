<?php
$title = $title ?? "Contact Us - " . APP_NAME;
$body_class = "bg-slate-50 font-sans relative text-slate-900 antialiased";
$adminContact = get_admin_contact_info();
require_once APP_PATH . '/views/layouts/header.php';
?>
    <?php require_once APP_PATH . '/views/layouts/client_navbar.php'; ?>

    <!-- Fixed Back Button -->
    <a href="<?php echo base_url('client'); ?>" aria-label="Back to home"
       class="fixed top-24 left-6 z-50 w-11 h-11 bg-white border border-slate-200 shadow-sm flex items-center justify-center text-slate-700 hover:text-[#b91c1c] hover:border-slate-300 rounded-full transition-colors">
        <i class="fas fa-arrow-left text-sm"></i>
    </a>

    <!-- Contact Section -->
    <main class="min-h-screen py-16 md:py-24 px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">

            <!-- Left Column: Live Office Contact Info -->
            <div class="lg:col-span-5 space-y-8 pt-2">
                <div>
                    <p class="text-xs font-bold text-[#b91c1c] tracking-wide mb-2">Contact SSFO</p>
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">
                        Get in touch with our office
                    </h1>
                    <p class="mt-3 text-sm text-slate-600 leading-relaxed">
                        Have questions about an assistance program, required documents, or your application status? Send us a message or reach our facilitator directly.
                    </p>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl divide-y divide-slate-100 overflow-hidden">
                    <div class="p-5 flex items-start gap-4">
                        <span class="w-10 h-10 rounded-lg bg-rose-50 text-[#b91c1c] flex items-center justify-center shrink-0">
                            <i class="fas fa-envelope text-sm"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-500">Email address</p>
                            <a href="mailto:<?php echo htmlspecialchars($adminContact['email']); ?>"
                               class="mt-0.5 block text-sm sm:text-base font-bold text-slate-900 hover:text-[#b91c1c] transition-colors break-all">
                                <?php echo htmlspecialchars($adminContact['email']); ?>
                            </a>
                        </div>
                    </div>

                    <div class="p-5 flex items-start gap-4">
                        <span class="w-10 h-10 rounded-lg bg-rose-50 text-[#b91c1c] flex items-center justify-center shrink-0">
                            <i class="fas fa-phone text-sm"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-500">Phone number</p>
                            <?php if ($adminContact['phone'] !== 'Not set'): ?>
                                <a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', $adminContact['phone'])); ?>"
                                   class="mt-0.5 block text-sm sm:text-base font-bold text-slate-900 hover:text-[#b91c1c] transition-colors tabular-nums">
                                    <?php echo htmlspecialchars($adminContact['phone']); ?>
                                </a>
                            <?php else: ?>
                                <p class="mt-0.5 text-sm font-semibold text-slate-400">Not available</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="p-5 flex items-start gap-4">
                        <span class="w-10 h-10 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                            <i class="fas fa-user-tie text-sm"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-500">Office Facilitator</p>
                            <p class="mt-0.5 text-sm font-bold text-slate-900">
                                <?php echo htmlspecialchars($adminContact['fullname']); ?>
                            </p>
                            <p class="text-xs text-slate-500 mt-0.5">
                                <?php echo htmlspecialchars($adminContact['office']); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Contact Form -->
            <div class="lg:col-span-7">
                <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                    <div class="px-6 sm:px-8 py-5 border-b border-slate-200 bg-slate-50/70">
                        <h2 class="text-base font-bold text-slate-900">Send a message</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Your inquiry goes directly to the SSFO Facilitator's inbox.</p>
                    </div>

                    <div class="p-6 sm:p-8">
                        <?php if (!empty($_SESSION['success_message'])): ?>
                            <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3.5 rounded-lg flex items-start gap-3 text-sm" role="status">
                                <i class="fas fa-check-circle text-emerald-600 mt-0.5 shrink-0"></i>
                                <span><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($_SESSION['error_message'])): ?>
                            <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3.5 rounded-lg flex items-start gap-3 text-sm" role="alert">
                                <i class="fas fa-exclamation-circle text-rose-600 mt-0.5 shrink-0"></i>
                                <span><?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></span>
                            </div>
                        <?php endif; ?>

                        <form id="contact-form" action="<?php echo base_url('client/contact/submit'); ?>" method="POST" class="space-y-5">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <label for="contact-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Full name</label>
                                    <input type="text" id="contact-name" name="name" required maxlength="150"
                                           placeholder="e.g. Juan Dela Cruz"
                                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                                </div>
                                <div>
                                    <label for="contact-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email address</label>
                                    <input type="email" id="contact-email" name="email" required maxlength="254"
                                           placeholder="e.g. juan@example.com"
                                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                                </div>
                            </div>

                            <div>
                                <label for="contact-subject" class="block text-xs font-semibold text-slate-700 mb-1.5">Subject <span class="font-normal text-slate-400">(optional)</span></label>
                                <input type="text" id="contact-subject" name="subject" maxlength="200"
                                       placeholder="What is your inquiry about?"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                            </div>

                            <div>
                                <label for="contact-message" class="block text-xs font-semibold text-slate-700 mb-1.5">Message</label>
                                <textarea id="contact-message" name="message" required rows="5" maxlength="5000"
                                          placeholder="Write your question or concern here..."
                                          class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all resize-y"></textarea>
                            </div>

                            <div class="pt-1 flex items-center justify-end">
                                <button type="submit" id="contact-submit"
                                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-sm font-semibold transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                                    <i class="fas fa-paper-plane text-xs" id="contact-submit-icon"></i>
                                    <span id="contact-submit-label">Send message</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <script>
    (function () {
        var form = document.getElementById('contact-form');
        if (!form) return;
        form.addEventListener('submit', function () {
            var btn = document.getElementById('contact-submit');
            var label = document.getElementById('contact-submit-label');
            var icon = document.getElementById('contact-submit-icon');
            if (btn) btn.disabled = true;
            if (label) label.textContent = 'Sending...';
            if (icon) { icon.classList.remove('fa-paper-plane'); icon.classList.add('fa-circle-notch', 'fa-spin'); }
        });
    })();
    </script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
