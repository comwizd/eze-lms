<?php
namespace EZE_LMS;

if ( ! defined( 'ABSPATH' ) ) exit;

class Quiz_Manager {
    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_eze_quiz', array( $this, 'save_quiz_meta' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
    }

    public function enqueue_admin_scripts() {
        $screen = get_current_screen();
        if ( $screen && $screen->post_type === 'eze_quiz' ) {
            // enqueued by Assets::admin_assets
        }
    }

    public function add_meta_boxes() {
        add_meta_box( 'eze_quiz_builder', 'Quiz Builder', array( $this, 'render_builder' ), 'eze_quiz', 'normal', 'high' );
    }

    public function render_builder( $post ) {
        wp_nonce_field( 'eze_save_quiz', 'eze_quiz_nonce' );

        $data = get_post_meta( $post->ID, '_eze_quiz_data', true );
        if ( ! is_array( $data ) ) $data = array();

        $duration = intval( get_post_meta( $post->ID, '_eze_quiz_duration', true ) ?: 0 );
        $retry_limit = intval( get_post_meta( $post->ID, '_eze_quiz_retry_limit', true ) ?: 0 );
        ?>
        <div id="eze-quiz-builder-app"
             data-existing='<?php echo esc_attr( wp_json_encode( $data ) ); ?>'
             data-duration="<?php echo esc_attr($duration); ?>">
        </div>

        <input type="hidden" name="eze_quiz_data" id="eze_quiz_data" value="<?php echo esc_attr( wp_json_encode( $data ) ); ?>" />

        <?php
    }

    public function save_quiz_meta( $post_id ) {
        if ( ! isset( $_POST['eze_quiz_nonce'] ) || ! wp_verify_nonce( $_POST['eze_quiz_nonce'], 'eze_save_quiz' ) ) return;
        if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;

        // quiz JSON
        $data_raw = isset( $_POST['eze_quiz_data'] ) ? wp_unslash( $_POST['eze_quiz_data'] ) : '[]';
        $data = json_decode( $data_raw, true );
        if ( json_last_error() !== JSON_ERROR_NONE || ! is_array($data) ) return;

        // lightweight sanitation
        $safe = array();
        foreach ( $data as $q ) {
            if ( ! is_array($q) ) continue;
            $type = isset($q['type']) ? sanitize_text_field($q['type']) : 'single';
            $question = isset($q['question']) ? wp_kses_post($q['question']) : '';
            $options = isset($q['options']) && is_array($q['options']) ? array_map('sanitize_text_field', $q['options']) : array();
            $correct = $q['correct'] ?? '';
            if ($type === 'multi' && is_array($correct)) {
                $correct = array_map('sanitize_text_field', $correct);
            } else {
                $correct = sanitize_text_field((string)$correct);
            }
            $explanation = isset($q['explanation']) ? wp_kses_post($q['explanation']) : '';
            $points = isset($q['points']) ? floatval($q['points']) : 1;

            $safe[] = array(
                'type' => $type,
                'question' => $question,
                'options' => $options,
                'correct' => $correct,
                'hint' => isset($q['hint']) ? wp_kses_post($q['hint']) : '',
                'explanation' => $explanation,
                'points' => $points,
            );

        }
        update_post_meta( $post_id, '_eze_quiz_data', $safe );

        // duration + retry limit
        $duration = isset($_POST['eze_quiz_duration']) ? intval($_POST['eze_quiz_duration']) : 0;
        update_post_meta( $post_id, '_eze_quiz_duration', $duration );

        $retry_limit = isset( $_POST['eze_quiz_retry_limit'] ) ? intval( $_POST['eze_quiz_retry_limit'] ) : 0;
        update_post_meta( $post_id, '_eze_quiz_retry_limit', $retry_limit );

        // IMPORTANT: We intentionally DO NOT store _eze_quiz_course anymore.
        delete_post_meta( $post_id, '_eze_quiz_course' );
    }
}
