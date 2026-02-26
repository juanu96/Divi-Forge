<?php
if (!defined('ABSPATH')) exit;

$title = trim((string) $module->df_prop('title', 'Tour title'));
$description = (string) $module->df_prop('description', '');
$image = (string) $module->df_prop('image', '');

$uid = function_exists('wp_unique_id') ? wp_unique_id('df_tour_acc_item_') : ('df_tour_acc_item_' . mt_rand());
$panel_id = $uid . '_panel';
$btn_id = $uid . '_btn';
?>
<div class="df-tour-acc__item">
  <button
    class="df-tour-acc__trigger"
    type="button"
    id="<?php echo esc_attr($btn_id); ?>"
    aria-controls="<?php echo esc_attr($panel_id); ?>"
    aria-expanded="false"
  >
    <span class="df-tour-acc__media">
      <?php if ($image !== ''): ?>
        <img class="df-tour-acc__img" src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy">
      <?php else: ?>
        <span class="df-tour-acc__img df-tour-acc__img--placeholder" aria-hidden="true"></span>
      <?php endif; ?>

      <span class="df-tour-acc__overlay">
        <span class="df-tour-acc__trigger-text"><?php echo esc_html($title); ?></span>
        <span class="df-tour-acc__chev" aria-hidden="true"></span>
      </span>
    </span>
  </button>

  <div
    class="df-tour-acc__panel"
    id="<?php echo esc_attr($panel_id); ?>"
    role="region"
    aria-labelledby="<?php echo esc_attr($btn_id); ?>"
    aria-hidden="true"
    hidden
  >
    <div class="df-tour-acc__panel-inner">
      <div class="df-tour-card">
        <h3 class="df-tour-card__title"><?php echo esc_html($title); ?></h3>
        <?php if ($description !== ''): ?>
          <div class="df-tour-card__desc">
            <?php echo wp_kses_post($description); ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
