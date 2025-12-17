<?php
namespace EZE_LMS;

if ( ! defined( 'ABSPATH' ) ) exit;

class Quiz_Settings {

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'register_metabox' ) );
        add_action( 'save_post_eze_quiz', array( $this, 'save' ) );
    }

    public function register_metabox() {
        add_meta_box(
            'eze_quiz_settings',
            'Quiz Settings',
            array( $this, 'render' ),
            'eze_quiz',
            'normal',
            'default'
        );
    }

    public function render( $post ) {
        wp_nonce_field( 'eze_quiz_settings', 'eze_quiz_settings_nonce' );

        $duration      = get_post_meta( $post->ID, '_eze_quiz_duration', true );
        $retry_limit   = get_post_meta( $post->ID, '_eze_quiz_retry_limit', true );
        $passing_grade = get_post_meta( $post->ID, '_eze_quiz_passing_grade', true );
        $review        = get_post_meta( $post->ID, '_eze_quiz_review', true );
        $show_correct  = get_post_meta( $post->ID, '_eze_quiz_show_correct', true );
        $pagination    = get_post_meta( $post->ID, '_eze_quiz_pagination', true );

        ?>
        <table class="form-table">
            <tr>
                <th><label>Quiz Duration</label></th>
                <td>
                    <input type="number" name="eze_duration" value="<?php echo esc_attr($duration); ?>" min="0" />
                    <select name="eze_duration_unit">
                        <option value="minutes">Minute(s)</option>
                        <option value="hours">Hour(s)</option>
                        <option value="days">Day(s)</option>
                        <option value="weeks">Week(s)</option>
                    </select>
                    <p class="description">Set to 0 for no limit, greater than 0 for a limit.</p>
                </td>
            </tr>

            <tr>
                <th><label>Retry Limit</label></th>
                <td>
                    <input type="number" name="eze_retry_limit" value="<?php echo esc_attr($retry_limit); ?>" min="0" />
                    <p class="description">How many times can the user re-take this quiz? Set 0 to disable. Set -1 to infinite.</p>
                </td>
            </tr>

            <tr>
                <th><label>Passing Grade (%)</label></th>
                <td>
                    <input type="number" name="eze_passing_grade" value="<?php echo esc_attr($passing_grade ?: 80); ?>" min="0" max="100" />
                    <p class="description">The conditions that must be achieved in order to pass the quiz.</p>
                </td>
            </tr>

            <tr>
                <th><label>Pagination</label></th>
                <td>
                    <input type="number" name="eze_pagination" value="<?php echo esc_attr($pagination ?: 1); ?>" min="1" />
                    <p class="description">The number of displayed questions on each page.</p>
                </td>
            </tr>

            <tr>
                <th><label>Review</label></th>
                <td>
                    <label>
                        <input type="checkbox" name="eze_review" value="1" <?php checked($review, 1); ?> />
                        Allow students to review after finishing
                    </label>
                </td>
            </tr>

            <tr>
                <th><label>Show Correct Answers</label></th>
                <td>
                    <label>
                        <input type="checkbox" name="eze_show_correct" value="1" <?php checked($show_correct, 1); ?> />
                        Show correct answers during review
                    </label>
                </td>
            </tr>
        </table>
        <?php
    }

    public function save( $post_id ) {
        if ( ! isset($_POST['eze_quiz_settings_nonce']) ) return;
        if ( ! wp_verify_nonce($_POST['eze_quiz_settings_nonce'], 'eze_quiz_settings') ) return;
        if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;

        update_post_meta( $post_id, '_eze_quiz_duration', absint($_POST['eze_duration'] ?? 0) );
        update_post_meta( $post_id, '_eze_quiz_retry_limit', absint($_POST['eze_retry_limit'] ?? 0) );
        update_post_meta( $post_id, '_eze_quiz_passing_grade', absint($_POST['eze_passing_grade'] ?? 80) );
        update_post_meta( $post_id, '_eze_quiz_pagination', absint($_POST['eze_pagination'] ?? 1) );
        update_post_meta( $post_id, '_eze_quiz_review', isset($_POST['eze_review']) ? 1 : 0 );
        update_post_meta( $post_id, '_eze_quiz_show_correct', isset($_POST['eze_show_correct']) ? 1 : 0 );
    }
}
