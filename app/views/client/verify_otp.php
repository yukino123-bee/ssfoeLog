<?php 
$title = "Unlock Programs - OTP Verification";
$body_class = "bg-optimum-gray font-sans relative text-slate-950";
require_once APP_PATH . '/views/layouts/header.php'; 

$isUnlocked = client_has_program_apply_access();
$pendingOtp = $_SESSION['pending_otp'] ?? null;
$selectedProgram = $_SESSION['otp_redirect_program'] ?? ($_GET['program'] ?? 'educational');

$programNames = [
    'educational' => 'Educational Assistance',
    'medical' => 'Medical Support',
    'burial' => 'Burial Assistance',
    'employment' => 'Employment Support',
    'transportation' => 'Transportation Assistance'
];
$targetProgramName = $programNames[$selectedProgram] ?? 'Assistance Programs';
?>
    <?php require_once APP_PATH . '/views/layouts/client_navbar.php'; ?>

    <!-- Back to Portal Button -->
    <a href="<?php echo base_url('client'); ?>" 
       class="fixed top-24 left-6 z-50 w-12 h-12 md:w-14 md:h-14 bg-white/80 backdrop-blur-md shadow-2xl border border-white flex items-center justify-center text-slate-800 hover:text-optimum-red rounded-full transition-all duration-300 hover:scale-110 active:scale-95 group"
       title="Return to Home">
        <i class="fas fa-arrow-left group-hover:-translate-x-1 transition-transform"></i>
    </a>

    <main class="min-h-screen py-16 md:py-24 relative z-10">
        <div class="container mx-auto px-4 sm:px-6 max-w-4xl">

            <!-- Page Header -->
            <div class="text-center mb-10">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-rose-50 border border-rose-200/80 rounded-full text-optimum-red text-xs font-black uppercase tracking-wider mb-4">
                    <i class="fas fa-shield-alt"></i> Secure Verification
                </div>
                <h1 class="text-3xl md:text-5xl font-black text-optimum-dark tracking-tight uppercase mb-4">
                    Unlock <span class="text-optimum-red">Assistance Programs</span>
                </h1>
                <p class="text-sm md:text-base font-bold opacity-60 max-w-2xl mx-auto">
                    To prevent fraudulent requests and ensure fair distribution of municipal aid, please complete quick one-time PIN (OTP) verification.
                </p>
            </div>

            <!-- Flash Alerts -->
            <?php if (!empty($_SESSION['error_message'])): ?>
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-600 rounded-r-xl shadow-md flex items-start space-x-3">
                    <i class="fas fa-exclamation-circle text-red-600 text-lg mt-0.5"></i>
                    <div class="text-sm font-bold text-red-900 leading-relaxed">
                        <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($_SESSION['success_message'])): ?>
                <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-600 rounded-r-xl shadow-md flex items-start space-x-3">
                    <i class="fas fa-check-circle text-emerald-600 text-lg mt-0.5"></i>
                    <div class="text-sm font-bold text-emerald-900 leading-relaxed">
                        <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($isUnlocked): ?>
                <!-- ALREADY UNLOCKED STATE -->
                <div class="bg-white rounded-3xl p-8 md:p-12 shadow-2xl border border-emerald-100 text-center mb-10">
                    <div class="w-20 h-20 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center text-3xl mx-auto mb-6 shadow-inner">
                        <i class="fas fa-lock-open"></i>
                    </div>
                    <h2 class="text-2xl md:text-3xl font-black text-slate-900 uppercase tracking-tight mb-3">All Programs Unlocked!</h2>
                    <p class="text-sm md:text-base font-medium text-slate-600 max-w-lg mx-auto mb-8">
                        Your session is verified and active. You can now immediately apply for any Communifund program.
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-left">
                        <a href="<?php echo base_url('client/educational'); ?>" class="p-5 rounded-2xl border border-slate-200 hover:border-optimum-red hover:shadow-lg transition-all group bg-slate-50 hover:bg-white">
                            <div class="text-2xl mb-2">🎓</div>
                            <div class="font-black text-slate-900 text-sm group-hover:text-optimum-red">Educational</div>
                            <div class="text-xs text-slate-500 font-medium">Scholarships & Grants</div>
                        </a>
                        <a href="<?php echo base_url('client/medical'); ?>" class="p-5 rounded-2xl border border-slate-200 hover:border-blue-600 hover:shadow-lg transition-all group bg-slate-50 hover:bg-white">
                            <div class="text-2xl mb-2">🏥</div>
                            <div class="font-black text-slate-900 text-sm group-hover:text-blue-600">Medical Support</div>
                            <div class="text-xs text-slate-500 font-medium">Hospital & Medicine</div>
                        </a>
                        <a href="<?php echo base_url('client/burial'); ?>" class="p-5 rounded-2xl border border-slate-200 hover:border-purple-600 hover:shadow-lg transition-all group bg-slate-50 hover:bg-white">
                            <div class="text-2xl mb-2">🕊️</div>
                            <div class="font-black text-slate-900 text-sm group-hover:text-purple-600">Burial Help</div>
                            <div class="text-xs text-slate-500 font-medium">Funeral Assistance</div>
                        </a>
                        <a href="<?php echo base_url('client/employment'); ?>" class="p-5 rounded-2xl border border-slate-200 hover:border-emerald-600 hover:shadow-lg transition-all group bg-slate-50 hover:bg-white">
                            <div class="text-2xl mb-2">💼</div>
                            <div class="font-black text-slate-900 text-sm group-hover:text-emerald-600">Employment</div>
                            <div class="text-xs text-slate-500 font-medium">Job Assistance</div>
                        </a>
                        <a href="<?php echo base_url('client/transportation'); ?>" class="p-5 rounded-2xl border border-slate-200 hover:border-amber-600 hover:shadow-lg transition-all group bg-slate-50 hover:bg-white">
                            <div class="text-2xl mb-2">🚌</div>
                            <div class="font-black text-slate-900 text-sm group-hover:text-amber-600">Transportation</div>
                            <div class="text-xs text-slate-500 font-medium">Emergency Travel</div>
                        </a>
                    </div>
                </div>

            <?php elseif ($pendingOtp): ?>
                <!-- STATE: OTP CODE SUBMISSION -->
                <div class="bg-white rounded-3xl p-6 md:p-12 shadow-2xl border border-slate-100 max-w-xl mx-auto">
                    <div class="text-center mb-8">
                        <div class="w-16 h-16 bg-rose-50 text-optimum-red rounded-full flex items-center justify-center text-2xl mx-auto mb-4">
                            <i class="fas fa-key"></i>
                        </div>
                        <h2 class="text-2xl font-black text-slate-900 uppercase tracking-tight mb-2">Enter Verification Code</h2>
                        <p class="text-xs md:text-sm text-slate-600">
                            We sent a 6-digit one-time code via 
                            <span class="font-bold text-slate-900"><?php echo strtoupper(htmlspecialchars($pendingOtp['channel'])); ?></span> to:
                        </p>
                        <p class="font-mono text-base md:text-lg font-black text-optimum-red mt-1">
                            <?php echo htmlspecialchars($pendingOtp['target']); ?>
                            <?php if (!empty($pendingOtp['network'])): ?>
                                <span class="text-xs font-bold px-2 py-0.5 bg-slate-100 text-slate-700 rounded-full ml-1">
                                    <?php echo htmlspecialchars($pendingOtp['network']); ?>
                                </span>
                            <?php endif; ?>
                        </p>
                    </div>

                    <!-- OTP Input Form -->
                    <form method="POST" action="<?php echo base_url('client/verify'); ?>" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?php echo escape_output(generate_csrf_token(), 'attr'); ?>">

                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 text-center">
                                6-Digit One-Time PIN
                            </label>
                            <input type="text" 
                                   name="otp_code" 
                                   id="otp_code"
                                   required 
                                   maxlength="6" 
                                   pattern="[0-9]{6}" 
                                   inputmode="numeric"
                                   autocomplete="one-time-code"
                                   placeholder="&bull; &bull; &bull; &bull; &bull; &bull;" 
                                   autofocus
                                   class="w-full text-center tracking-[0.5em] text-3xl md:text-4xl font-mono font-black py-4 bg-slate-50 border-2 border-slate-200 rounded-2xl outline-none focus:border-optimum-red focus:bg-white text-slate-900 transition-all">
                        </div>

                        <!-- Countdown -->
                        <div class="text-center text-xs font-bold text-slate-500" id="otp-timer-box">
                            Code expires in <span id="otp-timer" class="text-optimum-red font-mono font-bold">10:00</span>
                        </div>

                        <button type="submit" 
                                class="w-full py-4 bg-optimum-red hover:bg-rose-700 text-white font-black uppercase tracking-[0.15em] rounded-xl shadow-lg transition-transform active:scale-[0.98] text-sm">
                            <i class="fas fa-unlock-alt mr-2"></i> VERIFY & UNLOCK PROGRAMS
                        </button>
                    </form>

                    <!-- Resend / Change actions -->
                    <div class="mt-8 pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs font-bold">
                        <form method="POST" action="<?php echo base_url('client/verify/send'); ?>" class="inline">
                            <input type="hidden" name="csrf_token" value="<?php echo escape_output(generate_csrf_token(), 'attr'); ?>">
                            <input type="hidden" name="channel" value="<?php echo escape_output($pendingOtp['channel'], 'attr'); ?>">
                            <?php if ($pendingOtp['channel'] === 'sms'): ?>
                                <input type="hidden" name="mobile_number" value="<?php echo escape_output($pendingOtp['target'], 'attr'); ?>">
                            <?php else: ?>
                                <input type="hidden" name="email" value="<?php echo escape_output($pendingOtp['target'], 'attr'); ?>">
                            <?php endif; ?>
                            <button type="submit" id="resend-btn" class="text-optimum-red hover:underline inline-flex items-center gap-1">
                                <i class="fas fa-redo-alt"></i> Resend Code
                            </button>
                        </form>

                        <form method="POST" action="<?php echo base_url('client/verify/reset'); ?>" class="inline">
                            <input type="hidden" name="csrf_token" value="<?php echo escape_output(generate_csrf_token(), 'attr'); ?>">
                            <button type="submit" class="text-slate-500 hover:text-slate-800 underline">
                                Change Phone / Email
                            </button>
                        </form>
                    </div>

                    <!-- Local Dev Notice -->
                    <?php if (strtolower((string) app_env('APP_ENV', 'production')) === 'local' && (!defined('SMS_ENABLED') || !SMS_ENABLED || SMS_DRIVER === 'log')): ?>
                        <div class="mt-6 p-3 bg-amber-50 border border-amber-200 rounded-xl text-[11px] text-amber-900 text-center font-medium">
                            <i class="fas fa-info-circle mr-1 text-amber-600"></i>
                            <strong>Testing Note:</strong> In simulated local mode, your OTP is written to <code>storage/logs/otp.log</code>.
                        </div>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <!-- STATE: REQUEST OTP (DUAL TABS: SMS OR GMAIL) -->
                <div class="bg-white rounded-3xl p-6 md:p-12 shadow-2xl border border-slate-100 max-w-xl mx-auto">
                    
                    <div class="text-center mb-6">
                        <div class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Applying for</div>
                        <h2 class="text-xl md:text-2xl font-black text-slate-900 uppercase tracking-tight">
                            <?php echo htmlspecialchars($targetProgramName); ?>
                        </h2>
                    </div>

                    <!-- Mode Toggle Tabs -->
                    <div class="grid grid-cols-2 gap-2 p-1.5 bg-slate-100 rounded-2xl mb-8">
                        <button type="button" id="tab-btn-sms" onclick="switchVerificationTab('sms')" 
                                class="py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition-all bg-white text-optimum-red shadow-sm flex items-center justify-center gap-2">
                            <i class="fas fa-mobile-alt text-sm"></i> Mobile SMS
                        </button>
                        <button type="button" id="tab-btn-email" onclick="switchVerificationTab('email')" 
                                class="py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition-all text-slate-500 hover:text-slate-900 flex items-center justify-center gap-2">
                            <i class="fas fa-envelope text-sm"></i> Gmail / Email
                        </button>
                    </div>

                    <!-- TAB 1: SMS Form -->
                    <form id="form-sms" method="POST" action="<?php echo base_url('client/verify/send'); ?>" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?php echo escape_output(generate_csrf_token(), 'attr'); ?>">
                        <input type="hidden" name="channel" value="sms">
                        <input type="hidden" name="program" value="<?php echo escape_output($selectedProgram, 'attr'); ?>">

                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label for="mobile_number" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Philippine Mobile Number
                                </label>
                                <span class="text-[10px] font-black uppercase tracking-wider text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full border border-rose-100">
                                    Globe &bull; TM &bull; DITO Only
                                </span>
                            </div>

                            <div class="relative">
                                <input type="tel" 
                                       name="mobile_number" 
                                       id="mobile_number" 
                                       required 
                                       maxlength="11" 
                                       minlength="11" 
                                       pattern="09[0-9]{9}" 
                                       placeholder="09171234567"
                                       autocomplete="tel"
                                       class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-200 rounded-2xl outline-none focus:border-optimum-red focus:bg-white text-slate-900 font-mono font-bold text-base transition-all">
                                <div id="carrier-badge" class="absolute right-4 top-1/2 -translate-y-1/2 text-[11px] font-black px-2.5 py-1 rounded-full hidden"></div>
                            </div>

                            <!-- Real-time Network Helper -->
                            <div id="carrier-helper" class="mt-2 text-xs font-medium text-slate-500 flex items-start gap-1.5">
                                <i class="fas fa-info-circle text-slate-400 mt-0.5"></i>
                                <span>Supported mobile networks: <strong>Globe Telecom, TM (Touch Mobile), and DITO</strong>.</span>
                            </div>
                            <div id="carrier-warning" class="mt-2 text-xs font-bold text-rose-600 hidden">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                <span>Smart / TNT / Sun is not supported via SMS. Please switch to the <strong>Gmail / Email</strong> tab above to verify!</span>
                            </div>
                        </div>

                        <button type="submit" 
                                id="btn-submit-sms"
                                class="w-full py-4 bg-optimum-red hover:bg-rose-700 text-white font-black uppercase tracking-[0.15em] rounded-xl shadow-lg transition-transform active:scale-[0.98] text-sm flex items-center justify-center gap-2">
                            <i class="fas fa-paper-plane"></i> SEND SMS VERIFICATION CODE
                        </button>
                    </form>

                    <!-- TAB 2: Email Form -->
                    <form id="form-email" method="POST" action="<?php echo base_url('client/verify/send'); ?>" class="space-y-6 hidden">
                        <input type="hidden" name="csrf_token" value="<?php echo escape_output(generate_csrf_token(), 'attr'); ?>">
                        <input type="hidden" name="channel" value="email">
                        <input type="hidden" name="program" value="<?php echo escape_output($selectedProgram, 'attr'); ?>">

                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Email Address (Gmail / Any Provider)
                                </label>
                                <span class="text-[10px] font-black uppercase tracking-wider text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full border border-blue-100">
                                    Universal Access
                                </span>
                            </div>

                            <input type="email" 
                                   name="email" 
                                   id="email" 
                                   required 
                                   placeholder="username@gmail.com"
                                   autocomplete="email"
                                   class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-200 rounded-2xl outline-none focus:border-optimum-red focus:bg-white text-slate-900 font-bold text-base transition-all">

                            <p class="mt-2 text-xs font-medium text-slate-500">
                                <i class="fas fa-info-circle mr-1 text-slate-400"></i>
                                Recommended for applicants with Smart, TNT, postpaid, or international email accounts.
                            </p>
                        </div>

                        <button type="submit" 
                                class="w-full py-4 bg-optimum-red hover:bg-rose-700 text-white font-black uppercase tracking-[0.15em] rounded-xl shadow-lg transition-transform active:scale-[0.98] text-sm flex items-center justify-center gap-2">
                            <i class="fas fa-paper-plane"></i> SEND EMAIL VERIFICATION CODE
                        </button>
                    </form>

                    <!-- Rate Limit Notice -->
                    <div class="mt-8 pt-6 border-t border-slate-100 flex items-center justify-center gap-2 text-center text-xs font-bold text-slate-400">
                        <i class="fas fa-clock"></i>
                        <span>Limited to 5 requests per 10 minutes to protect community funds.</span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Informational Security Card -->
            <div class="mt-12 max-w-2xl mx-auto bg-white/70 backdrop-blur-sm rounded-2xl p-6 border border-slate-200/80 shadow-sm">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 mb-3 flex items-center gap-2">
                    <i class="fas fa-question-circle text-optimum-red"></i> Why do I need to verify?
                </h3>
                <ul class="text-xs font-medium text-slate-600 space-y-2">
                    <li class="flex items-start gap-2">
                        <span class="text-optimum-red font-bold">&bull;</span>
                        <span><strong>Protects Program Funds:</strong> Ensures municipal financial assistance is reserved for legitimate residents.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-optimum-red font-bold">&bull;</span>
                        <span><strong>Fast Status Updates:</strong> Your verified phone number and email will be used to automatically notify you when your assistance request is approved.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-optimum-red font-bold">&bull;</span>
                        <span><strong>Unlocks All Categories:</strong> A single verification grants full access to Educational, Medical, Burial, Employment, and Transit programs for your session.</span>
                    </li>
                </ul>
            </div>

        </div>
    </main>

    <!-- Client-Side Tab & Network Detection Scripts -->
    <script>
        function switchVerificationTab(channel) {
            const btnSms = document.getElementById('tab-btn-sms');
            const btnEmail = document.getElementById('tab-btn-email');
            const formSms = document.getElementById('form-sms');
            const formEmail = document.getElementById('form-email');

            if (!btnSms || !btnEmail || !formSms || !formEmail) return;

            if (channel === 'sms') {
                btnSms.className = "py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition-all bg-white text-optimum-red shadow-sm flex items-center justify-center gap-2";
                btnEmail.className = "py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition-all text-slate-500 hover:text-slate-900 flex items-center justify-center gap-2";
                formSms.classList.remove('hidden');
                formEmail.classList.add('hidden');
                const mobInput = document.getElementById('mobile_number');
                if (mobInput) mobInput.focus();
            } else {
                btnEmail.className = "py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition-all bg-white text-optimum-red shadow-sm flex items-center justify-center gap-2";
                btnSms.className = "py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition-all text-slate-500 hover:text-slate-900 flex items-center justify-center gap-2";
                formEmail.classList.remove('hidden');
                formSms.classList.add('hidden');
                const emailInput = document.getElementById('email');
                if (emailInput) emailInput.focus();
            }
        }

        // Philippine Network Prefix Detection for Globe, TM, and DITO
        document.addEventListener('DOMContentLoaded', function() {
            const mobileInput = document.getElementById('mobile_number');
            const badge = document.getElementById('carrier-badge');
            const warning = document.getElementById('carrier-warning');
            const helper = document.getElementById('carrier-helper');
            const btnSubmit = document.getElementById('btn-submit-sms');

            const globeTmPrefixes = [
                '0817', '0904', '0905', '0906', '0915', '0916', '0917', '0926', '0927',
                '0935', '0936', '0937', '0945', '0953', '0954', '0955', '0956', '0965',
                '0966', '0967', '0975', '0976', '0977', '0978', '0979', '0995', '0996',
                '0997'
            ];
            const ditoPrefixes = [
                '0895', '0896', '0897', '0898', '0991', '0992', '0993', '0994'
            ];
            const smartTntPrefixes = [
                '0907', '0908', '0909', '0910', '0911', '0912', '0913', '0914', '0918',
                '0919', '0920', '0921', '0928', '0929', '0930', '0938', '0939', '0940',
                '0946', '0947', '0948', '0949', '0950', '0951', '0961', '0963', '0968',
                '0969', '0970', '0971', '0981', '0989', '0998', '0999',
                '0922', '0923', '0924', '0925', '0931', '0932', '0933', '0934', '0941',
                '0942', '0943', '0944', '0973', '0974'
            ];

            if (mobileInput) {
                mobileInput.addEventListener('input', function() {
                    let val = this.value.replace(/[^0-9]/g, '');
                    this.value = val;
                    if (val.length < 4) {
                        if (badge) badge.classList.add('hidden');
                        if (warning) warning.classList.add('hidden');
                        if (helper) helper.classList.remove('hidden');
                        if (btnSubmit) btnSubmit.disabled = false;
                        return;
                    }

                    const prefix = val.substring(0, 4);
                    if (globeTmPrefixes.includes(prefix)) {
                        if (badge) {
                            badge.textContent = 'Globe / TM';
                            badge.className = 'absolute right-4 top-1/2 -translate-y-1/2 text-[10px] font-black px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200';
                            badge.classList.remove('hidden');
                        }
                        if (warning) warning.classList.add('hidden');
                        if (helper) helper.classList.remove('hidden');
                        if (btnSubmit) btnSubmit.disabled = false;
                    } else if (ditoPrefixes.includes(prefix)) {
                        if (badge) {
                            badge.textContent = 'DITO';
                            badge.className = 'absolute right-4 top-1/2 -translate-y-1/2 text-[10px] font-black px-2.5 py-1 rounded-full bg-blue-100 text-blue-800 border border-blue-200';
                            badge.classList.remove('hidden');
                        }
                        if (warning) warning.classList.add('hidden');
                        if (helper) helper.classList.remove('hidden');
                        if (btnSubmit) btnSubmit.disabled = false;
                    } else if (smartTntPrefixes.includes(prefix)) {
                        if (badge) {
                            badge.textContent = 'Smart / TNT';
                            badge.className = 'absolute right-4 top-1/2 -translate-y-1/2 text-[10px] font-black px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 border border-rose-200';
                            badge.classList.remove('hidden');
                        }
                        if (warning) warning.classList.remove('hidden');
                        if (helper) helper.classList.add('hidden');
                        if (btnSubmit) btnSubmit.disabled = true;
                    } else {
                        if (badge) {
                            badge.textContent = 'Other Network';
                            badge.className = 'absolute right-4 top-1/2 -translate-y-1/2 text-[10px] font-black px-2.5 py-1 rounded-full bg-slate-100 text-slate-800 border border-slate-200';
                            badge.classList.remove('hidden');
                        }
                        if (warning) warning.classList.remove('hidden');
                        if (helper) helper.classList.add('hidden');
                        if (btnSubmit) btnSubmit.disabled = true;
                    }
                });
            }

            // Countdown timer for pending OTP
            const timerElem = document.getElementById('otp-timer');
            if (timerElem) {
                let timeLeft = 600; // 10 minutes in seconds
                const timerInterval = setInterval(function() {
                    timeLeft--;
                    if (timeLeft <= 0) {
                        clearInterval(timerInterval);
                        timerElem.textContent = "Expired";
                        return;
                    }
                    const mins = Math.floor(timeLeft / 60);
                    const secs = timeLeft % 60;
                    timerElem.textContent = (mins < 10 ? '0' : '') + mins + ':' + (secs < 10 ? '0' : '') + secs;
                }, 1000);
            }
        });
    </script>

    <?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
</body>
