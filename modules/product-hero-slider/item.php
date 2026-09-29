<?php
if (!defined('ABSPATH')) exit;

$title = trim((string) $module->df_prop('product_title', 'Hero Slide'));
$headline = trim((string) $module->df_prop('headline', ''));
?>
<div class="df-phs-child-preview">
  <strong><?php echo esc_html($title !== '' ? $title : 'Hero Slide'); ?></strong>
  <?php if ($headline !== '') : ?>
    <span><?php echo esc_html($headline); ?></span>
  <?php endif; ?>
</div>
