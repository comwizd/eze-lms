<?php
namespace EZE_LMS;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Assets {

    public function __construct() {
        add_action( 'admin_enqueue_scripts', [ $this, 'admin_assets' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'frontend_assets' ] );
    }

    /* ---------------------------------------------------------
     * Admin Assets
     * ------------------------------------------------------- */
    public function admin_assets( $hook ) {
        
        
      if ($hook === 'post.php' || $hook === 'post-new.php') {
        $screen = get_current_screen();
        if ($screen && $screen->post_type === 'course') {
          wp_enqueue_style(
            'eze-course-meta',
            EZE_LMS_URL . 'assets/css/admin-course-meta.css',
            [],
            '1.0'
          );
        }
      }





        // Only load on post edit screens
        if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
            return;
        }

        $screen = get_current_screen();
        if ( ! $screen ) {
            return;
        }

        /* ---------------------------------------------
         * COURSE EDITOR (Curriculum Builder)
         * ------------------------------------------- */
        if ( $screen->post_type === 'course' ) {

            // Admin styles (curriculum + modal)
            wp_enqueue_style(
                'eze-lms-admin',
                EZE_LMS_URL . 'assets/css/admin.css',
                [],
                EZE_LMS_VERSION
            );

            // Ensure REST + editor are available
            wp_enqueue_editor();
            wp_enqueue_media();

            // Course builder JS
            wp_enqueue_script(
                'eze-course-builder',
                EZE_LMS_URL . 'assets/js/eze-course-builder.js',
                [],
                EZE_LMS_VERSION,
                true
            );

            // 🔑 CRITICAL: REST nonce + root
            wp_localize_script(
                'eze-course-builder',
                'EZE_LMS_REST',
                [
                    'root'  => esc_url_raw( rest_url() ),
                    'nonce' => wp_create_nonce( 'wp_rest' ),
                ]
            );
        }

        /* ---------------------------------------------
         * QUIZ EDITOR
         * ------------------------------------------- */
        if ( $screen->post_type === 'eze_quiz' ) {

            wp_enqueue_style(
                'eze-lms-admin',
                EZE_LMS_URL . 'assets/css/admin.css',
                [],
                EZE_LMS_VERSION
            );

            wp_enqueue_editor();
            wp_enqueue_media();

            wp_enqueue_script(
                'eze-quiz-builder',
                EZE_LMS_URL . 'assets/js/eze-quiz-builder.js',
                [],
                EZE_LMS_VERSION,
                true
            );
        }

        /* ---------------------------------------------
         * FLASHCARD EDITOR
         * ------------------------------------------- */
        if ( $screen->post_type === 'eze_flashcard' ) {

            wp_enqueue_style(
                'eze-lms-admin',
                EZE_LMS_URL . 'assets/css/admin.css',
                [],
                EZE_LMS_VERSION
            );

            wp_enqueue_editor();
            wp_enqueue_media();

            wp_enqueue_script(
                'eze-flashcard-admin',
                EZE_LMS_URL . 'assets/js/eze-flashcard-admin.js',
                [],
                EZE_LMS_VERSION,
                true
            );
        }
    }

    /* ---------------------------------------------------------
     * Frontend Assets
     * ------------------------------------------------------- */
    public function frontend_assets() {
        
        
      if (is_singular('course')) {
        wp_enqueue_style(
          'eze-course-frontend',
          EZE_LMS_URL . 'assets/css/frontend.css',
          [],
          '1.0'
        );
        
        wp_enqueue_script(
          'eze-course-frontend',
          EZE_LMS_URL . 'assets/js/frontend.js',
          [],
          '1.0',
          true
        );
      }


        // Flashcard player (frontend)
        wp_enqueue_script(
            'eze-flashcards',
            EZE_LMS_URL . 'assets/js/flashcards.js',
            [],
            EZE_LMS_VERSION,
            true
        );

        wp_localize_script(
            'eze-flashcards',
            'EZE_LMS_FRONTEND',
            [
                'root'  => esc_url_raw( rest_url() ),
                'nonce' => wp_create_nonce( 'wp_rest' ),
            ]
        );
    }
}
