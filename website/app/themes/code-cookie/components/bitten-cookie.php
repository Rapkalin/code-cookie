<?php

/**
 * The bitten cookie of the error pages. Also printed by website/app/php-error.php,
 * where WordPress may not be loaded: keep it free of WordPress functions.
 *
 * @package code-cookie
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="cc-error__art" aria-hidden="true">
    <svg class="cc-error__cookie" viewBox="0 0 32 32" focusable="false">
        <circle cx="16" cy="16" r="13" class="cc-error__dough"></circle>
        <circle cx="27.5" cy="7.5" r="7" class="cc-error__bite"></circle>
        <circle cx="7" cy="22.5" r="5.5" class="cc-error__bite"></circle>
        <circle cx="11" cy="12" r="2.2" class="cc-error__bite"></circle>
        <circle cx="19" cy="18" r="2.4" class="cc-error__bite"></circle>
        <circle cx="13.5" cy="20" r="1.5" class="cc-error__bite"></circle>
    </svg>
    <svg class="cc-error__crumbs" viewBox="0 0 54 34" focusable="false">
        <circle cx="6" cy="22" r="3"></circle>
        <circle cx="20" cy="28" r="2"></circle>
        <circle cx="33" cy="18" r="2.6"></circle>
        <circle cx="46" cy="26" r="1.7"></circle>
    </svg>
</div>
