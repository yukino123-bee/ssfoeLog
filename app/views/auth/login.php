<?php
$title = "Login - " . APP_NAME;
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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Syne:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="<?php echo asset_url('js/tailwind.js'); ?>"></script>
    <link rel="stylesheet" href="<?php echo asset_url('css/all.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/ui-polish.css'); ?>">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { DEFAULT: '#c62828', dark: '#111', rose: '#e11d48' },
                    },
                    fontFamily: {
                        display: ['Syne', 'Plus Jakarta Sans', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <style>
        @keyframes loginFadeUp {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes loginSpin {
            to { transform: rotate(360deg); }
        }
        @keyframes loginCheckPop {
            0% { transform: scale(0); opacity: 0; }
            60% { transform: scale(1.15); }
            100% { transform: scale(1); opacity: 1; }
        }
        .animate-fade-up {
            animation: loginFadeUp 0.65s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            opacity: 0;
        }
        .delay-1 { animation-delay: 0.12s; }
        .delay-2 { animation-delay: 0.22s; }
        .delay-3 { animation-delay: 0.32s; }
        .delay-4 { animation-delay: 0.42s; }
        
        .login-panel-red {
            background: linear-gradient(145deg, #881337 0%, #be123c 100%);
            position: relative;
            overflow: hidden;
        }
        .login-panel-red::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            pointer-events: none;
        }
        @media (prefers-reduced-motion: reduce) {
            .animate-fade-up {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
            }
        }
    </style>
</head>
<body class="min-h-screen font-sans antialiased bg-gray-50 text-gray-900 flex items-center justify-center p-4">
    <?php include APP_PATH . '/views/components/dialog.php'; ?>
    <div class="w-full max-w-[420px] bg-white rounded-[24px] p-8 md:p-10 shadow-[0_8px_30px_rgb(0,0,0,0.04)] relative animate-fade-up border border-gray-200">
        
        <!-- Logo -->
        <div class="flex justify-center mb-8">
            <?php $logo_variant = 'solid'; include APP_PATH . '/views/components/logo.php'; ?>
        </div>

        <!-- Title -->
        <h1 class="text-2xl font-bold text-center text-gray-900 mb-8 tracking-tight">Log In to your account</h1>

        <!-- Form -->
        <form method="POST" action="<?php echo base_url('login'); ?>" class="space-y-5" id="login-form">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

            <!-- Alerts -->
            <?php if (isset($error_message)): ?>
                <div class="rounded-2xl border border-red-200/80 bg-red-50/80 p-4 shadow-sm backdrop-blur-sm flex items-start gap-3 text-sm text-red-900" role="alert">
                    <div class="w-8 h-8 rounded-full bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fas fa-exclamation-triangle text-sm"></i>
                    </div>
                    <div class="flex-1">
                        <h4 class="font-bold text-red-950 text-xs uppercase tracking-wider mb-0.5">Authentication Failed</h4>
                        <p class="text-xs text-red-700 font-medium leading-relaxed"><?php echo htmlspecialchars($error_message); ?></p>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/80 p-4 shadow-sm backdrop-blur-sm flex items-start gap-3 text-sm text-emerald-900">
                    <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fas fa-check-circle text-sm"></i>
                    </div>
                    <div class="flex-1">
                        <h4 class="font-bold text-emerald-950 text-xs uppercase tracking-wider mb-0.5">Success</h4>
                        <p class="text-xs text-emerald-700 font-medium leading-relaxed"><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-semibold text-gray-700 mb-1.5">Email address</label>
                <input type="email" id="email" name="email" required autocomplete="username"
                       class="block px-4 py-3 w-full text-sm text-gray-900 bg-white rounded-xl border border-gray-300 focus:border-[#e11d48] focus:ring-4 focus:ring-[#e11d48]/10 transition-all outline-none"
                       placeholder="hello@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>

            <!-- Password -->
            <div class="mt-5">
                    <label for="password" class="block text-sm font-semibold text-gray-700">Password</label>
                <div class="relative">
                    <input type="password" id="password" name="password" required autocomplete="current-password"
                           class="block px-4 py-3 w-full text-sm text-gray-900 bg-white rounded-xl border border-gray-300 focus:border-[#e11d48] focus:ring-4 focus:ring-[#e11d48]/10 transition-all outline-none pr-10"
                           placeholder="••••••••">
                    <button type="button" id="toggle-password" class="absolute inset-y-0 right-0 flex items-center pr-4 text-gray-400 hover:text-gray-600 transition-colors">
                        <i id="eye-icon" class="fas fa-eye-slash text-sm"></i>
                    </button>
                </div>
            </div>

            <!-- Login Button -->
            <button type="submit" id="login-submit"
                    class="w-full mt-4 rounded-xl bg-[#e11d48] hover:bg-[#be123c] py-3.5 text-center text-[15px] font-bold text-white shadow-md shadow-rose-500/20 transition-all active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed">
                Log In
            </button>



            
        </form>
    </div>

    <script>
    (function () {
        // Password Visibility Toggle
        var passwordInput = document.getElementById('password');
        var toggleBtn = document.getElementById('toggle-password');
        var eyeIcon = document.getElementById('eye-icon');

        toggleBtn.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Toggle icon classes
            if (type === 'password') {
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        });
    })();
    </script>
</body>
</html>
