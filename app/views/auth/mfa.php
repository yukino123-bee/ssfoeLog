<?php
$title = "Confirm New Device - " . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?></title>
    <?php include APP_PATH . '/views/layouts/favicon.php'; ?>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Syne:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="<?php echo asset_url('js/tailwind.js'); ?>"></script>
    <link rel="stylesheet" href="<?php echo asset_url('css/all.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/ui-polish.css'); ?>">
</head>
<body class="min-h-screen font-sans antialiased bg-gray-50 text-gray-900 flex items-center justify-center p-4">
    <?php include APP_PATH . '/views/components/dialog.php'; ?>
    <div class="w-full max-w-[420px] bg-white rounded-[24px] p-8 md:p-10 shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-200">
        <div class="flex justify-center mb-6">
            <?php $logo_variant = 'solid'; include APP_PATH . '/views/components/logo.php'; ?>
        </div>

        <h1 class="text-xl font-bold text-gray-900 text-center">Confirm this device</h1>
        <p class="mt-2 mb-6 text-sm text-gray-500 text-center">We do not recognise this browser. We sent a 6-digit code to <strong><?php echo htmlspecialchars($maskedEmail); ?></strong>. Type it below to finish signing in.</p>

        <form method="POST" action="<?php echo base_url('login/mfa'); ?>" class="space-y-5">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">

            <?php if (isset($error_message)): ?>
                <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-xs text-red-800 font-medium" role="alert">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            <?php if (isset($info_message)): ?>
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-800 font-medium">
                    <?php echo htmlspecialchars($info_message); ?>
                </div>
            <?php endif; ?>

            <div>
                <label for="code" class="block text-sm font-semibold text-gray-700 mb-1.5">Code from your email</label>
                <input type="text" id="code" name="code" required autofocus autocomplete="one-time-code" inputmode="numeric" maxlength="7"
                       class="block px-4 py-3 w-full text-center text-lg tracking-[0.3em] text-gray-900 bg-white rounded-xl border border-gray-300 focus:border-[#e11d48] focus:ring-4 focus:ring-[#e11d48]/10 outline-none"
                       placeholder="123456">
                <p class="mt-2 text-xs text-gray-400">The code works for 10 minutes. Check your spam folder if you do not see it.</p>
            </div>

            <label class="flex items-start gap-3 text-sm text-gray-600">
                <input type="checkbox" name="remember_device" value="1" checked class="mt-0.5 rounded border-gray-300">
                <span>Remember this browser for 30 days. <span class="text-gray-400">Untick this on a shared or public computer.</span></span>
            </label>

            <button type="submit" class="w-full rounded-xl bg-[#e11d48] hover:bg-[#be123c] py-3.5 text-[15px] font-bold text-white shadow-md shadow-rose-500/20 transition-all active:scale-[0.98]">
                Confirm and sign in
            </button>
        </form>
        <form method="POST" action="<?php echo base_url('login/mfa'); ?>" class="mt-4 text-center">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">
            <input type="hidden" name="action" value="resend">
            <button type="submit" class="text-sm text-gray-500 hover:text-gray-800 underline">Send me a new code</button>
            <span class="text-gray-300 mx-2">|</span>
            <a href="<?php echo base_url('login'); ?>" class="text-sm text-gray-500 hover:text-gray-800 underline">Back to sign in</a>
        </form>
    </div>
</body>
</html>
