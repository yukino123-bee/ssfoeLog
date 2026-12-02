<?php 
$title = "View Request Details";
$body_class = "bg-optimum-gray font-sans relative text-slate-950";
require_once APP_PATH . '/views/layouts/header.php'; 
?>
    <?php require_once APP_PATH . '/views/layouts/client_navbar.php'; ?>

    <!-- Fixed Back Button -->
    <a href="<?php echo base_url('client'); ?>" 
       class="fixed top-24 left-6 z-50 w-12 h-12 md:w-14 md:h-14 bg-white/80 backdrop-blur-md shadow-2xl border border-white flex items-center justify-center text-slate-800 hover:text-optimum-red rounded-full transition-all duration-300 hover:scale-110 active:scale-95 group">
        <i class="fas fa-arrow-left group-hover:-translate-x-1 transition-transform"></i>
    </a>

    <main class="min-h-screen py-20 relative z-10">
        <div class="container mx-auto px-6">
            <!-- Header -->
            <div class="max-w-3xl mx-auto text-center mb-16">
                <p class="text-[11px] font-black text-optimum-red uppercase tracking-super-wide mb-4">Comprehensive View</p>
                <h1 class="text-4xl md:text-7xl font-black text-optimum-dark tracking-tight uppercase mb-6">
                    Request <span class="text-transparent" style="-webkit-text-stroke: 1px #111111;">Details</span>
                </h1>
                <p class="text-lg font-bold opacity-60">
                    Enter your email address or mobile number and reference number to view your application details.
                </p>
            </div>

            <!-- Search Form -->
            <div class="max-w-xl mx-auto mb-16 px-4">
                <div class="bg-white shadow-2xl border border-gray-100 p-6 md:p-10">
                    <div class="flex items-center gap-4 mb-8">
                        <div class="w-12 h-12 bg-optimum-red flex items-center justify-center text-white text-lg flex-shrink-0">
                            <i class="fas fa-search"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-black text-optimum-dark uppercase tracking-wide">Find your application</h2>
                            <p class="text-sm text-slate-500">Both fields are required.</p>
                        </div>
                    </div>

                    <form id="details-form" method="POST" action="" class="flex flex-col gap-6" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo escape_output(generate_csrf_token(), 'attr'); ?>">

                        <div>
                            <label for="details-contact" class="block text-xs font-black text-slate-600 uppercase tracking-widest mb-2">Email address or mobile number</label>
                            <input type="text" id="details-contact" name="contact_or_email" required autocomplete="username"<?php echo (!empty($reference) && empty($contact_or_email)) ? ' autofocus' : ''; ?>
                                   placeholder="e.g. juan@example.com or 09171234567"
                                   value="<?php echo escape_output($contact_or_email ?? '', 'attr'); ?>"
                                   class="w-full bg-slate-50 border border-slate-200 px-4 py-4 text-base font-semibold text-optimum-dark placeholder:text-slate-400 placeholder:font-normal focus:outline-none focus:border-optimum-red focus:bg-white transition-colors">
                            <p class="mt-2 text-xs text-slate-500">Use either the email address or mobile number you entered when applying.</p>
                        </div>

                        <div>
                            <label for="details-reference" class="block text-xs font-black text-slate-600 uppercase tracking-widest mb-2">Reference number</label>
                            <input type="text" id="details-reference" name="reference" required maxlength="10" pattern="[A-Fa-f0-9]{10}" autocomplete="off"
                                   placeholder="e.g. A1B2C3D4E5"
                                   value="<?php echo escape_output($reference ?? '', 'attr'); ?>"
                                   class="w-full bg-slate-50 border border-slate-200 px-4 py-4 text-base font-semibold uppercase tracking-widest text-optimum-dark placeholder:text-slate-400 placeholder:font-normal placeholder:normal-case placeholder:tracking-normal focus:outline-none focus:border-optimum-red focus:bg-white transition-colors">
                            <p class="mt-2 text-xs text-slate-500">10 characters (letters A-F and numbers 0-9).</p>
                        </div>

                        <button type="submit"
                                class="w-full px-8 py-4 bg-optimum-dark text-white font-black uppercase tracking-[0.2em] hover:bg-optimum-red transition-colors shadow-lg">
                            View details
                        </button>
                    </form>

                    <div class="mt-8 flex gap-3 bg-slate-50 border border-slate-100 p-4 text-sm text-slate-600">
                        <i class="fas fa-info-circle text-optimum-red mt-0.5"></i>
                        <p>Your reference number was shown on the confirmation page right after you submitted your request, and it is included in any status-update email we send you. Lost it? Contact us from the <a href="<?php echo escape_output(base_url('client#contact'), 'attr'); ?>" class="font-bold text-optimum-red hover:underline">contact form</a>.</p>
                    </div>
                </div>
            </div>

            <!-- Results Section -->
            <?php if (isset($searched) && $searched): ?>
            <div class="max-w-5xl mx-auto">
                <div class="flex items-center justify-between mb-10 pb-4 border-b border-slate-100">
                    <h2 class="text-2xl font-bold text-slate-900">Application Details</h2>
                    <span class="px-5 py-2 bg-slate-100 text-slate-600 text-sm font-bold rounded-full">
                        <?php echo count($requests ?? []); ?> Found
                    </span>
                </div>

                <?php if (empty($requests)): ?>
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-xl p-10 text-center">
                        <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-300 text-3xl">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <h3 class="text-xl font-bold text-slate-800 mb-2">No Requests Found</h3>
                        <p class="text-slate-500">We couldn't find any applications matching that email/mobile number and reference number.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-8">
                        <?php foreach ($requests as $req): 
                            $details = json_decode($req['details'], true) ?: [];
                            $icon = '📄';
                            if($req['request_type'] == 'educational') $icon = '🎓';
                            elseif($req['request_type'] == 'medical') $icon = '🏥';
                            elseif($req['request_type'] == 'burial') $icon = '🕊️';
                            elseif($req['request_type'] == 'employment') $icon = '💼';
                            elseif($req['request_type'] == 'transportation') $icon = '🚌';
                        ?>
                        <div class="bg-white rounded-2xl border border-slate-100 shadow-xl overflow-hidden">
                            <!-- Header Info -->
                            <div class="bg-slate-50 p-6 md:p-8 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="flex items-center space-x-4">
                                    <div class="w-12 h-12 bg-white rounded-xl shadow-sm flex items-center justify-center text-2xl border border-slate-100">
                                        <?php echo $icon; ?>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-3">
                                            <h3 class="text-lg font-bold text-slate-900">#<?php echo str_pad($req['id'], 4, '0', STR_PAD_LEFT); ?></h3>
                                            <span class="px-3 py-1 rounded-full text-xs font-black tracking-widest uppercase text-white 
                                                <?php echo strtolower($req['status']) == 'approved' ? 'bg-emerald-500' : 
                                                        (strtolower($req['status']) == 'rejected' ? 'bg-rose-500' : 
                                                        (strtolower($req['status']) == 'completed' ? 'bg-blue-500' : 'bg-amber-500')); ?>">
                                                <?php echo $req['status']; ?>
                                            </span>
                                        </div>
                                        <p class="text-sm font-medium text-slate-500 mt-1">Applied on <?php echo date('F j, Y', strtotime($req['created_at'])); ?></p>
                                    </div>
                                </div>
                                <div class="text-left md:text-right">
                                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Reference Number</p>
                                    <p class="text-base font-black text-slate-800 tracking-wider"><?php echo htmlspecialchars($req['reference_number']); ?></p>
                                    <a href="<?php echo escape_output(base_url('client/application-pdf?request_id=' . (int) $req['id']), 'attr'); ?>" class="inline-block mt-2 mr-3 text-xs font-bold text-optimum-red hover:underline"><i class="fas fa-file-pdf mr-1"></i>Download application (PDF)</a>
                                    <?php if (($req['status'] ?? '') === 'approved'): ?>
                                        <a href="<?php echo escape_output(base_url('client/proof?id=' . (int) $req['id']), 'attr'); ?>" class="inline-block mt-2 text-xs font-bold text-optimum-red hover:underline">View proof of approval</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Detailed Information -->
                            <div class="p-6 md:p-8">
                                <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-6 pb-2 border-b border-slate-100">Applicant Information</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                                    <div>
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Full Name</p>
                                        <p class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($req['fullname']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Email Address</p>
                                        <p class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($req['email']); ?></p>
                                    </div>
                                </div>

                                <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-6 pb-2 border-b border-slate-100">Program Specific Details</h4>
                                <?php if (!empty($details)): ?>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
                                        <?php foreach ($details as $key => $value): 
                                            // Skip empty or purely technical fields
                                            if ($value === '' || $value === null || in_array($key, ['csrf_token', 'agree'])) continue;
                                            // Make key readable
                                            $readable_key = ucwords(str_replace(['_', '-'], ' ', preg_replace('/(?<!^)[A-Z]/', ' $0', $key)));
                                        ?>
                                            <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                                                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1"><?php echo htmlspecialchars($readable_key); ?></p>
                                                <?php if (strpos($key, 'path') !== false || strpos($key, 'file') !== false): ?>
                                                    <a href="<?php echo escape_output(base_url('client/document?request_id=' . (int) $req['id'] . '&field=' . rawurlencode($key)), 'attr'); ?>" target="_blank" rel="noopener" class="text-sm font-bold text-optimum-red hover:text-optimum-dark transition-colors flex items-center gap-2">
                                                        <i class="fas fa-file-download"></i> View Document
                                                    </a>
                                                <?php else: ?>
                                                    <p class="text-sm font-semibold text-slate-800 break-words"><?php echo htmlspecialchars($value); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-sm text-slate-500 italic">No specific details recorded for this application.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </main>
    
    <style>
        .tracking-super-wide { letter-spacing: 0.3em; }
        #details-form .error-message {
            margin-top: 0.5rem;
            color: #dc2626;
            font-size: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }
        #details-form input.error {
            border-color: #dc2626;
            background-color: #fef2f2;
        }
    </style>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
