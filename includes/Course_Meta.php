<?php
namespace EZE_LMS;

if (!defined('ABSPATH')) exit;

class Course_Meta {

  public static function init() {
    add_action('add_meta_boxes', [__CLASS__, 'add_meta_box']);
    add_action('save_post_course', [__CLASS__, 'save_meta'], 10, 2);
  }

  public static function add_meta_box() {
    add_meta_box(
      'eze_course_meta',
      'Course Settings',
      [__CLASS__, 'render'],
      'course',
      'side',
      'default'
    );
  }

  public static function render($post) {
      wp_nonce_field('eze_course_meta', 'eze_course_meta_nonce');
    
      $regular  = get_post_meta($post->ID, '_eze_price_regular', true);
      $sale     = get_post_meta($post->ID, '_eze_price_sale', true);
    
      $duration_value = get_post_meta($post->ID, '_eze_duration_value', true);
      $duration_unit  = get_post_meta($post->ID, '_eze_duration_unit', true);
    
      $language = get_post_meta($post->ID, '_eze_language', true);
      $skill    = get_post_meta($post->ID, '_eze_skill_level', true);
      ?>
    
      <div class="eze-course-settings">
    
        <!-- Pricing -->
        <div class="eze-settings-row">
          <label>Regular price</label>
          <input type="number" step="0.01" name="eze_price_regular" value="<?php echo esc_attr($regular); ?>">
          <p class="description">Set a regular price. Leave blank for Free.</p>
        </div>
    
        <div class="eze-settings-row">
          <label>Sale price</label>
          <input type="number" step="0.01" name="eze_price_sale" value="<?php echo esc_attr($sale); ?>">
        </div>
    
        <hr>
    
        <!-- Duration -->
        <div class="eze-settings-row">
          <label>Duration</label>
          <div class="eze-inline-fields">
            <input
              type="number"
              min="0"
              name="eze_duration_value"
              value="<?php echo esc_attr($duration_value); ?>"
              style="width:90px"
            >
    
            <select name="eze_duration_unit" style="width: 156px;">
              <?php
              $units = [
                'minute' => 'Minute(s)',
                'hour'   => 'Hour(s)',
                'day'    => 'Day(s)',
                'week'   => 'Week(s)',
              ];
              foreach ($units as $key => $label) {
                echo '<option value="' . esc_attr($key) . '" ' .
                  selected($duration_unit, $key, false) . '>' .
                  esc_html($label) . '</option>';
              }
              ?>
            </select>
          </div>
        </div>
    
        <!-- Language -->
        <div class="eze-settings-row">
          <label>Language</label>
          <select name="eze_language">
            <?php
            $languages = ['English', 'Spanish', 'French', 'German'];
            echo '<option value="">Select language</option>';
            foreach ($languages as $lang) {
              echo '<option value="' . esc_attr($lang) . '" ' .
                selected($language, $lang, false) . '>' .
                esc_html($lang) . '</option>';
            }
            ?>
          </select>
        </div>
    
        <!-- Skill Level -->
        <div class="eze-settings-row">
          <label>Skill Level</label>
          <select name="eze_skill_level">
            <option value="">Select level</option>
            <option value="Beginner" <?php selected($skill,'Beginner'); ?>>Beginner</option>
            <option value="Intermediate" <?php selected($skill,'Intermediate'); ?>>Intermediate</option>
            <option value="Advanced" <?php selected($skill,'Advanced'); ?>>Advanced</option>
          </select>
        </div>
    
      </div>
      <?php
    }



  public static function save_meta($post_id, $post) {
    if (!isset($_POST['eze_course_meta_nonce']) ||
        !wp_verify_nonce($_POST['eze_course_meta_nonce'], 'eze_course_meta')) {
      return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    
    
    foreach ([
      'price_regular',
      'price_sale',
      'duration_value',
      'duration_unit',
      'language',
      'skill_level'
    ] as $field) {
    
      if (isset($_POST["eze_{$field}"])) {
        update_post_meta(
          $post_id,
          "_eze_{$field}",
          sanitize_text_field($_POST["eze_{$field}"])
        );
      }
    }

    WooSync::sync_course_product($post_id);
  }
}
