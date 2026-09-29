<?php
if (!defined('ABSPATH')) exit;

$image = trim((string) $module->df_prop('image', ''));
$video = trim((string) $module->df_prop('video', ''));
$video_url = trim((string) $module->df_prop('video_url', ''));
$alt = trim((string) $module->df_prop('alt_text', 'Hover Video Slide'));
?>
<div class="df-bhvc-child-preview">
  <?php if ($image !== '') : ?>
    <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($alt); ?>" loading="lazy" />
  <?php else : ?>
    <span>Add slide image</span>
  <?php endif; ?>
  <?php if ($video_url !== '' || $video !== '') : ?>
    <small>Hover video configured</small>
  <?php endif; ?>
</div>
