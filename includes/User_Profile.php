<?php
    namespace EZE_LMS;
    if ( ! defined( 'ABSPATH' ) ) exit;
    
    class User_Profile {
        public function __construct(){
            // Provide a template override pattern: theme can include 'eze-lms/profile.php'
            add_filter( 'template_include', array( $this, 'maybe_override_profile_template' ) );
        }
    
        public function maybe_override_profile_template( $template ){
            if ( is_page() && function_exists('get_queried_object') ) {
                $page = get_queried_object();
                if ( $page && $page->post_name === 'eze-profile' ) {
                    $theme_template = get_stylesheet_directory() . '/eze-lms/profile.php';
                    if ( file_exists( $theme_template ) ) return $theme_template;
                    // fallback to plugin template
                    return EZE_LMS_DIR . 'templates/profile.php';
                }
            }
            return $template;
        }
    }
?>