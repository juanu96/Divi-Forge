<?php
if (!defined('ABSPATH')) exit;

$title = trim((string) $module->df_prop('title', 'Flavor Item'));
$video = trim((string) $module->df_prop('video_url', ''));
?>
<div class="df-pyf-child-preview">
  <strong><?php echo esc_html($title !== '' ? $title : 'Flavor Item'); ?></strong>
  <?php if ($video !== '') : ?>
    <span><?php echo esc_html__('Active video configured', 'divi-forge'); ?></span>
  <?php endif; ?>
</div>
