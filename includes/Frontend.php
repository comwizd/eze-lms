<?php
namespace EZE_LMS;
if ( ! defined( 'ABSPATH' ) ) exit;

class Frontend {
    public function __construct(){
        add_shortcode( 'eze_course_list', array( $this, 'course_list' ) );
        add_shortcode( 'eze_course_toc', array( $this, 'course_toc' ) );
        add_shortcode( 'eze_quiz_player', array( $this, 'quiz_player' ) );
        add_shortcode( 'eze_flashcards', array( $this, 'flashcard_player' ) ); // deck-based now
        add_shortcode( 'eze_user_profile', array( $this, 'user_profile' ) );
        add_filter( 'the_content', array( $this, 'inject_course_buy_ui' ) );
    }

    public function course_list( $atts ){
        $courses = get_posts(array('post_type'=>'course','numberposts'=>-1));
        ob_start();
        foreach($courses as $c){
            $price = get_post_meta($c->ID,'eze_course_price',true);
            echo '<div class="eze-course"><h3>'.esc_html($c->post_title).'</h3><div>'.apply_filters('the_excerpt',$c->post_excerpt).'</div>';
            if($price && class_exists('WC_Product')){
                $product_id = get_post_meta($c->ID,'eze_woo_product_id',true);
                if($product_id) echo do_shortcode('[add_to_cart id="'.intval($product_id).'"]');
            }
            echo '</div>';
        }
        return ob_get_clean();
    }

    public function course_toc( $atts ){
        $atts = shortcode_atts(array('id'=>0), $atts, 'eze_course_toc');
        $course_id = intval($atts['id']);
        $course = get_post($course_id);
        if(!$course || $course->post_type !== 'course') return 'Course not found';

        $outline = get_post_meta($course_id, '_eze_course_outline', true);
        if(!is_array($outline)) $outline = array();

        ob_start();
        echo '<div class="eze-course-toc"><h3>Course Content</h3><ol>';
        foreach($outline as $row){
            $type = $row['type'] ?? '';
            $id = intval($row['id'] ?? 0);
            $title = trim($row['title'] ?? '');

            if(!$id) continue;
            $p = get_post($id);
            $label = $title ? $title : ($p ? $p->post_title : ('Item #'.$id));

            // These are neutral links; you can later route them to course/player pages.
            if($type === 'quiz'){
                echo '<li><a href="'.esc_url( add_query_arg(array('eze_quiz'=>$id), get_permalink($course_id)) ).'">Quiz: '.esc_html($label).'</a></li>';
            } elseif($type === 'flashcard'){
                echo '<li><a href="'.esc_url( add_query_arg(array('eze_deck'=>$id), get_permalink($course_id)) ).'">Deck: '.esc_html($label).'</a></li>';
            }
        }
        echo '</ol></div>';
        return ob_get_clean();
    }

    public function quiz_player( $atts ){
        $atts = shortcode_atts(array('id'=>0), $atts, 'eze_quiz_player');
        $quiz = get_post(intval($atts['id']));
        if(!$quiz) return 'Quiz not found';
        return '<div id="eze-quiz-player" data-quiz-id="'.intval($atts['id']).'"></div>';
    }

    // Deck-based flashcards:
    // [eze_flashcards deck="123"] OR (later) render from course outline
    public function flashcard_player( $atts ){
        $atts = shortcode_atts(array('deck'=>0,'shuffle'=>1), $atts, 'eze_flashcards');
        $deck_id = intval($atts['deck']);
        if(!$deck_id) return 'Deck not specified';

        $deck = get_post($deck_id);
        if(!$deck || $deck->post_type !== 'eze_flashcard') return 'Deck not found';

        $cards = get_post_meta($deck_id,'_eze_flashcard_cards',true);
        if(!is_array($cards)) $cards = array();

        $cards_out = array();
        foreach($cards as $c){
            $img = (!empty($c['image_id'])) ? wp_get_attachment_url(intval($c['image_id'])) : '';
            $aud = (!empty($c['audio_id'])) ? wp_get_attachment_url(intval($c['audio_id'])) : '';
            $cards_out[] = array(
                'front' => $c['front'] ?? '',
                'back'  => $c['back'] ?? '',
                'image' => $img ?: '',
                'audio' => $aud ?: '',
                'id'    => wp_generate_uuid4(), // stable per render session is fine for tracking "viewed"
            );
        }

        $shuffle = intval($atts['shuffle']);
        return '<div class="eze-deck-player" data-deck-id="'.intval($deck_id).'" data-cards=\''.esc_attr(wp_json_encode($cards_out)).'\' data-shuffle="'.esc_attr($shuffle).'"></div>';
    }

    public function user_profile(){
        // fallback shortcode for profile
        if(!is_user_logged_in()) return 'Please login';
        ob_start();
        $user_id = get_current_user_id();
        $purchased = get_user_meta($user_id,'eze_purchased_courses',true);
        if(!is_array($purchased)) $purchased = array();
        echo '<h2>Your Courses</h2><ul>';
        foreach($purchased as $cid){ $c = get_post($cid); if($c) echo '<li>'.esc_html($c->post_title).'</li>'; }
        echo '</ul>';

        global $wpdb;
        $table = $wpdb->prefix . 'eze_lms_quiz_attempts';
        $rows = $wpdb->get_results( $wpdb->prepare("SELECT * FROM $table WHERE user_id = %d ORDER BY finished_at DESC LIMIT 50", $user_id ), ARRAY_A );
        echo '<h3>Quiz Attempts</h3><ul>';
        foreach($rows as $r){
            $q = get_post($r['quiz_id']);
            if($q) echo '<li>'.esc_html($q->post_title).' — '.intval($r['score']).'/'.intval($r['max_score']).'</li>';
        }
        echo '</ul>';
        return ob_get_clean();
    }

    public function inject_course_buy_ui( $content ){
        if(is_singular('course') && in_the_loop() && is_main_query()){
            global $post;
            $price = get_post_meta($post->ID,'eze_course_price',true);
            if($price && class_exists('WC_Product')){
                $product_id = get_post_meta($post->ID,'eze_woo_product_id',true);
                if($product_id) return $content . do_shortcode('[add_to_cart id="'.intval($product_id).'"]');
            }
        }
        return $content;
    }
}
