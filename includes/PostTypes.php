<?php
    namespace EZE_LMS;
    
    if ( ! defined( 'ABSPATH' ) ) exit;
    
    class PostTypes {
        public function __construct() {
            add_action( 'init', array( $this, 'register' ) );
            add_action( 'save_post_course', array( $this, 'sync_course_to_woo' ), 10, 3 );
        }
    
        public static function register() {
            $menu_slug = 'eze-lms';
    
            // Course CPT
            register_post_type( 'course', array(
                'labels' => array( 'name'=>'Courses','singular_name'=>'Course', 'edit_item'          => __( 'Edit Course', 'textdomain' ), 'add_new_item'=> __( 'Add New Course', 'textdomain' ), ),
                'public' => true,
                'has_archive' => true,
                'supports' => array( 'title','editor','thumbnail','excerpt' ),
                'show_in_rest' => true,
                'show_in_menu' => $menu_slug,
            ) );
    
            // Quizzes
            $qz_labels = array(
                'name'               => _x( 'Quizzes', 'Post Type General Name', 'textdomain' ),
                'singular_name'      => _x( 'Quiz', 'Post Type Singular Name', 'textdomain' ),
                'menu_name'          => __( 'Quizzes', 'textdomain' ),
                'parent_item_colon'  => __( 'Parent Quizzes:', 'textdomain' ),
                'all_items'          => __( 'Quizzes', 'textdomain' ),
                'view_item'          => __( 'View Quiz', 'textdomain' ),
                'add_new_item'       => __( 'Add New Quiz', 'textdomain' ),
                'add_new'            => __( 'Add New', 'textdomain' ),
                'edit_item'          => __( 'Edit Quiz', 'textdomain' ),
                'update_item'        => __( 'Update Quiz', 'textdomain' ),
                'search_items'       => __( 'Search Quizzes', 'textdomain' ),
                'not_found'          => __( 'Quiz Not found', 'textdomain' ),
                'not_found_in_trash' => __( 'Quiz Not found in Trash', 'textdomain' ),
            );
            
            register_post_type( 'eze_quiz', array(
                'labels'=> $qz_labels,
                'public'=>false,'show_ui'=>true,'supports'=>array('title'),'show_in_rest'=>true,'show_in_menu'=>$menu_slug,
            ));
    
            // Flashcards
            $fc_labels = array(
                'name'               => _x( 'Flashcards', 'Post Type General Name', 'textdomain' ),
                'singular_name'      => _x( 'Flashcard', 'Post Type Singular Name', 'textdomain' ),
                'menu_name'          => __( 'Flashcards', 'textdomain' ),
                'parent_item_colon'  => __( 'Parent Flashcards:', 'textdomain' ),
                'all_items'          => __( 'Flashcards', 'textdomain' ),
                'view_item'          => __( 'View Flashcard', 'textdomain' ),
                'add_new_item'       => __( 'Add New Flashcard', 'textdomain' ),
                'add_new'            => __( 'Add New', 'textdomain' ),
                'edit_item'          => __( 'Edit Flashcard', 'textdomain' ),
                'update_item'        => __( 'Update Flashcard', 'textdomain' ),
                'search_items'       => __( 'Search Flashcards', 'textdomain' ),
                'not_found'          => __( 'Flashcard Not found', 'textdomain' ),
                'not_found_in_trash' => __( 'Flashcard Not found in Trash', 'textdomain' ),
            );
            
            register_post_type( 'eze_flashcard', array(
                'labels'=> $fc_labels,
                'public'=>false,'show_ui'=>true,'supports'=>array('title'),'show_in_rest'=>true,'show_in_menu'=>$menu_slug,
            ));
    
            // Create admin top-level menu
            add_action( 'admin_menu', function() use ( $menu_slug ) {
                add_menu_page( 'EZE LMS', 'EZE LMS', 'manage_options', $menu_slug, function(){
                    echo '<div class="wrap"><h1>EZE LMS</h1><p>Manage Courses, Quizzes and Flashcards from the side menu.</p></div>';
                }, 'dashicons-welcome-learn-more', 56 );
                add_submenu_page( $menu_slug, 'Reports', 'Reports', 'manage_options', 'eze-lms-reports', array( new AdminReports(), 'render_reports' ) );
            });
        }
    
        public function sync_course_to_woo( $post_id, $post, $update ) {
            if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
            if ( wp_is_post_revision( $post_id ) ) return;
            if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    
            $price = isset($_POST['eze_course_price']) ? sanitize_text_field($_POST['eze_course_price']) : get_post_meta($post_id,'eze_course_price',true);
            update_post_meta($post_id,'eze_course_price',$price);
    
            // delegate to WooSync service
            $woo = new WooSync();
            $woo->sync_course_product($post_id);
        }
    }
?>