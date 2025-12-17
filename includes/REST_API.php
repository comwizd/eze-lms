<?php
namespace EZE_LMS;

if (!defined('ABSPATH')) {
    exit;
}

class REST_API {

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    /* ---------------------------------------------------------
     * Register Routes
     * ------------------------------------------------------- */
    public function register_routes() {
    

        /* ---------------------------------------------
         * Search quizzes / flashcards (Curriculum modal)
         * ------------------------------------------- */
        register_rest_route('eze-lms/v1', '/search', [
            'methods'             => 'GET',
            'callback'            => [$this, 'search_content'],
            
            'args' => [
                'type' => [
                    'required' => true,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'q' => [
                    'required' => false,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ]);

        /* ---------------------------------------------
         * Submit quiz attempt (REST-based quizzes)
         * ------------------------------------------- */
        register_rest_route('eze-lms/v1', '/quiz/submit', [
            'methods'             => 'POST',
            'callback'            => [$this, 'submit_quiz'],
            'permission_callback' => function () {
                return is_user_logged_in();
            },
        ]);

        /* ---------------------------------------------
         * Sync flashcard progress
         * ------------------------------------------- */
        register_rest_route('eze-lms/v1', '/flashcard/progress', [
            'methods'             => 'POST',
            'callback'            => [$this, 'save_flashcard_progress'],
            'permission_callback' => function () {
                return is_user_logged_in();
            },
        ]);
    }

    /* ---------------------------------------------------------
     * Search Quizzes / Flashcards
     * Used by Course Builder modal
     * ------------------------------------------------------- */
    public function search_content($request) {

        $type = $request->get_param('type');
        $q    = $request->get_param('q');

        if (!in_array($type, ['quiz', 'flashcard'], true)) {
            return new \WP_Error('invalid_type', 'Invalid content type', ['status' => 400]);
        }

        $post_type = $type === 'quiz'
            ? 'eze_quiz'
            : 'eze_flashcard';

        $posts = get_posts([
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            's'              => $q,
            'posts_per_page' => 20,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ]);

        $results = [];

        foreach ($posts as $p) {
            $results[] = [
                'id'    => $p->ID,
                'title' => $p->post_title,
            ];
        }

        return rest_ensure_response($results);
    }

    /* ---------------------------------------------------------
     * Submit Quiz Attempt
     * - Stores versioned attempts
     * - Final score used for course grade
     * ------------------------------------------------------- */
    public function submit_quiz($request) {

        $user_id = get_current_user_id();
        $params  = $request->get_json_params();

        $quiz_id  = isset($params['quiz_id']) ? absint($params['quiz_id']) : 0;
        $score    = isset($params['score']) ? floatval($params['score']) : 0;
        $max      = isset($params['max']) ? floatval($params['max']) : 0;
        $answers  = isset($params['answers']) ? (array) $params['answers'] : [];

        if (!$quiz_id || !$max) {
            return new \WP_Error('invalid_payload', 'Invalid quiz data', ['status' => 400]);
        }

        /* Optional: validate Woo purchase here */
        if (!$this->user_has_access_to_quiz($user_id, $quiz_id)) {
            return new \WP_Error('no_access', 'You do not have access to this quiz', ['status' => 403]);
        }

        $attempt = [
            'quiz_id' => $quiz_id,
            'score'   => $score,
            'max'     => $max,
            'answers' => $answers,
            'time'    => current_time('mysql'),
        ];

        $attempts = get_user_meta($user_id, '_eze_quiz_attempts', true);
        if (!is_array($attempts)) {
            $attempts = [];
        }

        $attempts[] = $attempt;

        update_user_meta($user_id, '_eze_quiz_attempts', $attempts);

        return rest_ensure_response([
            'success' => true,
            'score'   => $score,
            'max'     => $max,
        ]);
    }

    /* ---------------------------------------------------------
     * Save Flashcard Progress (per deck)
     * ------------------------------------------------------- */
    public function save_flashcard_progress($request) {

        $user_id = get_current_user_id();
        $params  = $request->get_json_params();

        $deck_id  = isset($params['deck_id']) ? absint($params['deck_id']) : 0;
        $progress = isset($params['progress']) ? (array) $params['progress'] : [];

        if (!$deck_id) {
            return new \WP_Error('invalid_deck', 'Invalid deck ID', ['status' => 400]);
        }

        $all_progress = get_user_meta($user_id, '_eze_flashcard_progress', true);
        if (!is_array($all_progress)) {
            $all_progress = [];
        }

        $all_progress[$deck_id] = [
            'progress' => $progress,
            'updated'  => current_time('mysql'),
        ];

        update_user_meta($user_id, '_eze_flashcard_progress', $all_progress);

        return rest_ensure_response([
            'success' => true,
        ]);
    }

    /* ---------------------------------------------------------
     * Access Validation (Woo hook foundation)
     * ------------------------------------------------------- */
    private function user_has_access_to_quiz($user_id, $quiz_id) {
        /*
         * FINAL IMPLEMENTATION:
         * - Resolve quiz → course
         * - Check completed Woo order for that course
         * - Return true/false
         *
         * For now, allow access (foundation hook)
         */
        return true;
    }
}
