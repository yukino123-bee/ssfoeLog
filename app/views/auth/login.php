<?php
$title = "Admin Sign In - " . APP_NAME;
$flashError = $error_message ?? null;
if (!$flashError && isset($_SESSION['error_message'])) {
    $flashError = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}
$flashSuccess = null;
if (isset($_SESSION['success_message'])) {
    $flashSuccess = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?></title>
    <?php include APP_PATH . '/views/layouts/favicon.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="<?php echo asset_url('js/tailwind.js'); ?>"></script>
    <link rel="stylesheet" href="<?php echo asset_url('css/all.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/ui-polish.css'); ?>">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            DEFAULT: '#b91c1c',
                            hover: '#991b1b',
                            deep: '#7f1d1d',
                            rose: '#be123c',
                        },
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <style>
        .login-canvas {
            background-color: #f4f5f7;
            background-image:
                radial-gradient(circle at 50% 0%, rgba(185, 28, 28, 0.06) 0%, transparent 55%),
                radial-gradient(rgba(15, 23, 42, 0.055) 1px, transparent 1px);
            background-size: 100% 100%, 24px 24px;
        }
        .login-card {
            box-shadow:
                0 22px 48px -16px rgba(15, 23, 42, 0.12),
                0 4px 14px -2px rgba(15, 23, 42, 0.05);
        }
        @keyframes cardEnter {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-card-enter {
            animation: cardEnter 0.45s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        @media (prefers-reduced-motion: reduce) {
            .animate-card-enter {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
            }
        }
    </style>
</head>
<body class="min-h-screen font-sans antialiased login-canvas text-slate-900 flex flex-col items-center justify-center p-4 sm:p-6">
    <?php include APP_PATH . '/views/components/dialog.php'; ?>

    <div class="w-full max-w-[430px] animate-card-enter">
        <!-- Centered Login Card -->
        <div class="bg-white rounded-2xl border border-slate-200/90 login-card overflow-hidden">
            <!-- Top Crimson Accent Strip -->
            <div class="h-1.5 w-full bg-gradient-to-r from-[#7f1d1d] via-[#b91c1c] to-[#be123c]"></div>

            <div class="p-8 sm:p-10">
                <!-- Seal & Title -->
                <div class="flex flex-col items-center text-center mb-8">
                    <div class="p-2 rounded-full bg-red-50/80 ring-1 ring-red-100 shadow-sm mb-4">
                        <?php $logo_variant = 'solid'; include APP_PATH . '/views/components/logo.php'; ?>
                    </div>
                    <h1 class="text-[22px] sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                        Sign in to Admin Console
                    </h1>
                    <p class="mt-1.5 text-[13px] text-slate-500 font-medium">
                        Support Services Facilitator's Office &middot; Communifund
                    </p>
                </div>

                <!-- Form -->
                <form method="POST" action="<?php echo base_url('login'); ?>" class="space-y-5" id="login-form">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                    <!-- Alerts -->
                    <?php if ($flashError): ?>
                        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3.5 flex items-start gap-3 text-sm text-red-900" role="alert">
                            <i class="fas fa-exclamation-circle text-red-600 mt-0.5 flex-shrink-0"></i>
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-red-950 text-[13px]">Unable to sign in</p>
                                <p class="text-xs text-red-700 mt-0.5 leading-relaxed"><?php echo htmlspecialchars($flashError); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($flashSuccess): ?>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 flex items-start gap-3 text-sm text-emerald-900" role="status">
                            <i class="fas fa-check-circle text-emerald-600 mt-0.5 flex-shrink-0"></i>
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-emerald-950 text-[13px]">Done</p>
                                <p class="text-xs text-emerald-700 mt-0.5 leading-relaxed"><?php echo htmlspecialchars($flashSuccess); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email address</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <i class="fas fa-envelope text-xs"></i>
                            </span>
                            <input type="email" id="email" name="email" required autofocus autocomplete="username"
                                   class="block w-full pl-10 pr-4 py-3 text-sm text-slate-900 bg-slate-50/50 rounded-xl border border-slate-300 placeholder:text-slate-400 hover:border-slate-400 focus:bg-white focus:border-brand focus:ring-4 focus:ring-red-600/10 transition-all outline-none"
                                   placeholder="staff@ssfo.gov.ph" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-sm font-semibold text-slate-700">Password</label>
                            <span id="caps-lock-warning" class="hidden text-xs font-medium text-amber-700 items-center gap-1">
                                <i class="fas fa-exclamation-triangle text-[11px]"></i>
                                Caps Lock is on
                            </span>
                        </div>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <i class="fas fa-lock text-xs"></i>
                            </span>
                            <input type="password" id="password" name="password" required autocomplete="current-password"
                                   class="block w-full pl-10 pr-11 py-3 text-sm text-slate-900 bg-slate-50/50 rounded-xl border border-slate-300 placeholder:text-slate-400 hover:border-slate-400 focus:bg-white focus:border-brand focus:ring-4 focus:ring-red-600/10 transition-all outline-none"
                                   placeholder="Enter your password">
                            <button type="button" id="toggle-password"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 hover:text-slate-700 transition-colors focus-visible:outline-none focus-visible:text-brand rounded-r-xl">
                                <i id="eye-icon" class="fas fa-eye-slash text-sm"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-1">
                        <button type="submit" id="login-submit"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-brand hover:bg-brand-hover active:scale-[0.99] py-3.5 px-4 text-[15px] font-semibold text-white shadow-md shadow-red-900/15 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-brand disabled:opacity-60 disabled:cursor-not-allowed">
                            <span id="login-submit-label">Sign In</span>
                            <i id="login-submit-spinner" class="fas fa-circle-notch fa-spin text-sm hidden" aria-hidden="true"></i>
                        </button>
                    </div>
                </form>

                <!-- Footer inside card -->
                <div class="mt-7 pt-5 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fas fa-shield-alt text-slate-400 text-[11px]"></i>
                        Authorized personnel only
                    </span>
                    <a href="<?php echo base_url(''); ?>"
                       class="font-medium text-slate-500 hover:text-brand transition-colors focus-visible:outline-none focus-visible:underline">
                        Public portal
                    </a>
                </div>
            </div>
        </div>

        <!-- Subtle bottom caption -->
        <p class="mt-5 text-center text-xs text-slate-400">
            &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars(APP_NAME); ?>
        </p>
    </div>

    <script>
    (function () {
        var form = document.getElementById('login-form');
        var passwordInput = document.getElementById('password');
        var toggleBtn = document.getElementById('toggle-password');
        var eyeIcon = document.getElementById('eye-icon');
        var capsWarning = document.getElementById('caps-lock-warning');
        var submitBtn = document.getElementById('login-submit');
        var submitLabel = document.getElementById('login-submit-label');
        var submitSpinner = document.getElementById('login-submit-spinner');

        toggleBtn.addEventListener('click', function () {
            var isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            toggleBtn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
            toggleBtn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');

            if (isPassword) {
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            } else {
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            }
        });

        function checkCapsLock(event) {
            if (typeof event.getModifierState === 'function') {
                var isCaps = event.getModifierState('CapsLock');
                capsWarning.classList.toggle('hidden', !isCaps);
                capsWarning.classList.toggle('inline-flex', isCaps);
            }
        }
        passwordInput.addEventListener('keyup', checkCapsLock);
        passwordInput.addEventListener('keydown', checkCapsLock);

        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitLabel.textContent = 'Signing in...';
            submitSpinner.classList.remove('hidden');
        });
    })();
    </script>
</body>
</html>
