<?php
namespace EZE_LMS;

if ( ! defined( 'ABSPATH' ) ) exit;

class Course_Builder {

    public function __construct() {
        add_action( 'add_meta_boxes', [ $this, 'register_metabox' ] );
        add_action( 'save_post_course', [ $this, 'save' ], 10, 2 );
    }

    public function register_metabox() {
        add_meta_box(
            'eze_course_curriculum',
            'Curriculum',
            [ $this, 'render' ],
            'course',
            'normal',
            'high'
        );
    }

    public function render( $post ) {
        wp_nonce_field( 'eze_course_curriculum', 'eze_course_curriculum_nonce' );

        $curriculum = get_post_meta( $post->ID, '_eze_course_curriculum', true );
        if ( ! is_array( $curriculum ) ) {
            $curriculum = [];
        }
        ?>
        <div
            id="eze-course-curriculum"
            data-existing='<?php echo esc_attr( wp_json_encode( $curriculum ) ); ?>'
        >
            <div class="eze-sections"></div>

            <div class="eze-curriculum-footer">
                <button
                    type="button"
                    class="button button-primary"
                    id="eze-add-content"
                >
                    Add Section
                </button>
            </div>

            <input
                type="hidden"
                name="eze_course_curriculum"
                id="eze_course_curriculum_input"
            />
        </div>

        <!-- Curriculum Modal -->
        <div id="eze-curriculum-modal" class="eze-modal hidden">
            <div class="eze-modal-backdrop"></div>

            <div class="eze-modal-content">
                <div class="eze-modal-header">
                    <h3>Add Content</h3>
                    <button type="button" class="eze-modal-close">×</button>
                </div>

                <div class="eze-modal-tabs">
                    <button type="button" data-tab="quiz" class="active">Quizzes</button>
                    <button type="button" data-tab="flashcard">Flashcards</button>
                </div>

                <div class="eze-modal-search">
                    <input
                        type="text"
                        id="eze-modal-search"
                        placeholder="Search…"
                    />
                </div>

                <div class="eze-modal-list"></div>

                <div class="eze-modal-footer">
                    <button
                        type="button"
                        class="button button-primary"
                        id="eze-modal-add"
                    >
                        Add Selected
                    </button>
                    <button
                        type="button"
                        class="button eze-modal-cancel"
                    >
                        Cancel
                    </button>
                </div>
            </div>
        </div>
        <?php
    }

    public function save( $post_id, $post ) {

        if ( $post->post_type !== 'course' ) {
            return;
        }

        if (
            ! isset( $_POST['eze_course_curriculum_nonce'] ) ||
            ! wp_verify_nonce( $_POST['eze_course_curriculum_nonce'], 'eze_course_curriculum' )
        ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( wp_is_post_revision( $post_id ) ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        if ( ! isset( $_POST['eze_course_curriculum'] ) ) {
            delete_post_meta( $post_id, '_eze_course_curriculum' );
            return;
        }

        $raw  = wp_unslash( $_POST['eze_course_curriculum'] );
        $data = json_decode( $raw, true );

        if ( ! is_array( $data ) ) {
            return;
        }

        $clean = [];

        foreach ( $data as $item ) {
            if (
                isset( $item['type'], $item['id'] ) &&
                in_array( $item['type'], [ 'quiz', 'flashcard' ], true )
            ) {
                $clean[] = [
                    'type'  => $item['type'],
                    'id'    => (int) $item['id'],
                    'title' => get_the_title( (int) $item['id'] ),
                ];
            }
        }

        update_post_meta( $post_id, '_eze_course_curriculum', $clean );
    }
}
