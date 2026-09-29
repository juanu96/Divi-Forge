<?php
if (!defined('ABSPATH')) exit;

$title = trim((string) $module->df_prop('admin_title', 'History Item'));
$date = trim((string) $module->df_prop('date', ''));
?>
<div class="df-hc-child-preview">
  <strong><?php echo esc_html($title !== '' ? $title : 'History Item'); ?></strong>
  <?php if ($date !== '') : ?>
    <span><?php echo esc_html($date); ?></span>
  <?php endif; ?>
</div>
