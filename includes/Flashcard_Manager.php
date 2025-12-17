<?php
    namespace EZE_LMS;
    if ( ! defined( 'ABSPATH' ) ) exit;
    
    class Flashcard_Manager {
        public function __construct() {
            add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
            add_action( 'save_post_eze_flashcard', array( $this, 'save_flashcard' ) );
            add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        }
    
        public function enqueue_admin_assets(){
            $screen = get_current_screen();
            if($screen && $screen->post_type === 'eze_flashcard'){
                wp_enqueue_media();
                wp_enqueue_script( 'eze-flashcard-admin', EZE_LMS_URL . 'assets/js/eze-flashcard-admin.js', array(), EZE_LMS_VERSION, true );
                wp_localize_script( 'eze-flashcard-admin', 'EZE_FLASH_ADMIN', array(
                    'nonce' => wp_create_nonce( 'eze_flashcard_admin' ),
                ));
                wp_enqueue_style( 'eze-admin', EZE_LMS_URL . 'assets/css/admin.css', array(), EZE_LMS_VERSION );
            }
        }
    
        public function add_meta_boxes() {
            add_meta_box( 'eze_flashcard_builder', 'Flashcard Deck Builder', array( $this, 'render_builder' ), 'eze_flashcard', 'normal', 'high' );
        }
    
        public function render_builder( $post ) {
            wp_nonce_field( 'eze_save_flashcard', 'eze_flashcard_nonce' );
    
            $cards = get_post_meta( $post->ID, '_eze_flashcard_cards', true );
            if ( ! $cards || ! is_array( $cards ) ) $cards = array();
            $deck_shuffle = get_post_meta( $post->ID, '_eze_deck_shuffle', true ) ? '1' : '1'; // default shuffle
            ?>
            <div id="eze-flashcard-builder" data-existing='<?php echo esc_attr( wp_json_encode( $cards ) ); ?>' data-deck-shuffle="<?php echo esc_attr($deck_shuffle); ?>">
                <!-- JS app will mount here -->
            </div>
            <input type="hidden" name="_eze_flashcard_cards" id="_eze_flashcard_cards" value="<?php echo esc_attr( wp_json_encode( $cards ) ); ?>" />
            <p>
                <label>Shuffle mode:
                    <select name="eze_deck_shuffle">
                        <option value="1" <?php selected( get_post_meta($post->ID,'_eze_deck_shuffle',true), '1' ); ?>>Shuffle each session</option>
                        <option value="0" <?php selected( get_post_meta($post->ID,'_eze_deck_shuffle',true), '0' ); ?>>Sequential</option>
                    </select>
                </label>
            </p>
            <?php
        }
    
        public function save_flashcard( $post_id ) {
            if ( ! isset( $_POST['eze_flashcard_nonce'] ) || ! wp_verify_nonce( $_POST['eze_flashcard_nonce'], 'eze_save_flashcard' ) ) return;
            if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
            if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    
            $raw = isset( $_POST['_eze_flashcard_cards'] ) ? wp_unslash( $_POST['_eze_flashcard_cards'] ) : '[]';
            $cards = json_decode( $raw, true );
            if ( json_last_error() !== JSON_ERROR_NONE ) $cards = array();
    
            // sanitize each card minimally: allow rich HTML for front/back via wp_kses_post but keep attachment IDs numeric
            $safe = array();
            foreach ( $cards as $c ) {
                $safe[] = array(
                    'front' => wp_kses_post( $c['front'] ?? '' ),
                    'back'  => wp_kses_post( $c['back'] ?? '' ),
                    'image_id' => isset($c['image_id']) ? intval($c['image_id']) : 0,
                    'audio_id' => isset($c['audio_id']) ? intval($c['audio_id']) : 0,
                );
            }
            update_post_meta( $post_id, '_eze_flashcard_cards', $safe );
    
            $shuffle = isset( $_POST['eze_deck_shuffle'] ) ? ( $_POST['eze_deck_shuffle'] ? '1' : '0' ) : '1';
            update_post_meta( $post_id, '_eze_deck_shuffle', $shuffle );
        }
    }
?>