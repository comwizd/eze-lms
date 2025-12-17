<?php
    namespace EZE_LMS;
    if ( ! defined( 'ABSPATH' ) ) exit;
    
    class AdminReports {
        public function render_reports(){
            if ( ! current_user_can('manage_options') ) wp_die('Permission denied');
            echo '<div class="wrap"><h1>EZE LMS Reports</h1>';
            $this->render_students_list();
            echo '</div>';
        }
    
        protected function render_students_list(){
            $users = get_users(array('meta_key'=>'eze_purchased_courses'));
            echo '<h2>Students</h2><table class="widefat"><thead><tr><th>User</th><th>Purchased Courses</th><th>Actions</th></tr></thead><tbody>';
            foreach($users as $u){
                $p = get_user_meta($u->ID,'eze_purchased_courses',true);
                if(!is_array($p)) $p = array();
                echo '<tr><td>'.esc_html($u->display_name).' ('.esc_html($u->user_email).')</td><td>';
                foreach($p as $cid){ $c = get_post($cid); if($c) echo esc_html($c->post_title).'<br/>'; }
                echo '</td><td>';
                echo '<a href="'.admin_url('user-edit.php?user_id='.intval($u->ID)).'">Edit User</a>';
                // Link to student report (simple)
                echo ' | <a href="'.admin_url('admin.php?page=eze-lms-reports&student='.intval($u->ID)).'">View</a>';
                echo '</td></tr>';
            }
            echo '</tbody></table>';
        }
    }
?>