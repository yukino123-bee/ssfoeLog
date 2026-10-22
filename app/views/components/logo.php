<?php
/**
 * Logo Mark Component (SSFO seal, public/assets/images/ssfo-logo.png)
 * Usage: <?php $logo_variant = 'light'; include APP_PATH . '/views/components/logo.php'; ?>
 * Optional: $logo_variant (light|gradient|solid, default light) - controls size/effects
 *   light    - client navbar / footer
 *   gradient - admin sidebar (dark background)
 *   solid    - login card (large)
 */
$logo_variants = [
    'light' => 'w-12 h-12 drop-shadow-sm group-hover:scale-105 transition-transform',
    'gradient' => 'w-11 h-11 drop-shadow-md group-hover:scale-105 transition-transform duration-300',
    'solid' => 'w-20 h-20 drop-shadow-lg',
];
$logo_class = $logo_variants[$logo_variant ?? 'light'] ?? $logo_variants['light'];
?>
<img src="<?php echo escape_output(asset_url('images/ssfo-logo.png'), 'attr'); ?>"
     alt="SSFO - Support Services Facilitator's Office seal"
     width="96" height="96"
     class="<?php echo $logo_class; ?> rounded-full object-contain flex-shrink-0">
