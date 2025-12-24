<?php
if (!defined('ABSPATH')) exit;

$title = $module->df_prop('title', '');
$desc  = $module->df_prop('description', '');
$img   = $module->df_prop('image', '');
$btn_t = $module->df_prop('button_text', '');
$btn_u = $module->df_prop('button_url', '#');
?>
<div class="df-feature-card">
  <?php if (!empty($img)) : ?>
    <div class="df-feature-card__media">
      <img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($title); ?>" />
    </div>
  <?php endif; ?>

  <div class="df-feature-card__content">
    <?php if (!empty($title)) : ?>
      <h3 class="df-feature-card__title"><?php echo df_esc($title); ?></h3>
    <?php endif; ?>

    <?php if (!empty($desc)) : ?>
      <p class="df-feature-card__desc"><?php echo df_esc($desc); ?></p>
    <?php endif; ?>

    <?php if (!empty($btn_t)) : ?>
      <a class="df-button" href="<?php echo esc_url($btn_u); ?>">
        <?php echo df_esc($btn_t); ?>
      </a>
    <?php endif; ?>
  </div>
</div>
