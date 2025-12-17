<?php
    if ( ! defined( 'ABSPATH' ) ) exit;
    if ( ! is_user_logged_in() ) { echo '<p>Please log in.</p>'; return; }
    
    $user_id = get_current_user_id();
    $purchased = get_user_meta($user_id,'eze_purchased_courses',true);
    
    if(!is_array($purchased)) $purchased = array();
?>
    <div class="eze-profile">
        <h1>Your Courses</h1>
        <ul><?php foreach($purchased as $cid){ $c = get_post($cid); if($c) echo '<li>'.esc_html($c->post_title).'</li>'; } ?></ul>
        <?php
        global $wpdb;
        $table = $wpdb->prefix . 'eze_lms_quiz_attempts';
        $rows = $wpdb->get_results( $wpdb->prepare("SELECT * FROM $table WHERE user_id = %d ORDER BY finished_at DESC LIMIT 50", $user_id ), ARRAY_A );
        ?>
        <h2>Quiz Attempts</h2>
        <ul><?php foreach($rows as $r){ $q = get_post($r['quiz_id']); if($q) echo '<li>'.esc_html($q->post_title).' - '.intval($r['score']).'/'.intval($r['max_score']).'</li>'; } ?></ul>
    </div>
