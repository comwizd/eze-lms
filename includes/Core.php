<?php
namespace EZE_LMS;

if ( ! defined( 'ABSPATH' ) ) exit;


class Core {
    public function run() {
        $this->register_services();
        $this->init_hooks();
        
        add_filter('use_block_editor_for_post_type', function ($use, $post_type) {
            $disable_for = [
                'course',
                'eze_quiz',
                'eze_flashcard',
            ];
        
            if (in_array($post_type, $disable_for, true)) {
                return false; // Disable Gutenberg
            }
        
            return $use;
        }, 10, 2);
        
        add_filter('template_include', function ($template) {

            if (is_singular('course')) {
        
                $custom = EZE_LMS_PATH . 'templates/single-course.php';
        
                if (file_exists($custom)) {
                    return $custom;
                }
            }
        
            return $template;
        });
        
        add_filter('template_include', function ($template) {

            if (get_query_var('eze_view') === 'course_details') {
                return EZE_LMS_PATH . 'templates/course-details.php';
            }
        
            return $template;
        });
        
        add_action('init', function () {
          add_rewrite_rule(
            '^my-courses/([^/]+)/?$',
            'index.php?course=$matches[1]&eze_view=course_details',
            'top'
          );
        });
        
        add_filter('query_vars', function ($vars) {
          $vars[] = 'eze_view';
          return $vars;
        });
    }

    protected function register_services() {
        // Load main services
        new PostTypes();
        new Assets();
        new WooSync();

        // CRITICAL: Course outline assignment
        new Course_Builder();

        new Quiz_Manager();
        new Quiz_Settings();
        new Flashcard_Manager();
        new Frontend();
        new REST_API();
        new User_Profile();
        new AdminReports();
        new Course_Meta();
        
        Course_Meta::init();

    }

    protected function init_hooks() {
        register_activation_hook( EZE_LMS_DIR . 'eze-lms.php', array( $this, 'activate' ) );
        register_deactivation_hook( EZE_LMS_DIR . 'eze-lms.php', array( $this, 'deactivate' ) );
    }

    public function activate() {
        // ensure CPT registered before flush
        PostTypes::register();
        $this->create_attempts_table();
        flush_rewrite_rules();
    }

    public function deactivate() {
        flush_rewrite_rules();
    }

    protected function create_attempts_table() {
        global $wpdb;
        $table = $wpdb->prefix . 'eze_lms_quiz_attempts';
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NULL,
            quiz_id bigint(20) unsigned NOT NULL,
            started_at datetime NOT NULL,
            finished_at datetime NULL,
            score float DEFAULT 0,
            max_score float DEFAULT 0,
            data longtext NULL,
            PRIMARY KEY (id)
        ) $charset;";
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }
}
