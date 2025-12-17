<?php
    use function EZE_LMS\user_has_course_access;
    use function EZE_LMS\get_quiz_question_count;
    use function EZE_LMS\get_flashcard_count;
    
    if (!defined('ABSPATH')) exit;
    
    $course_slug = get_query_var('course');
    $course = get_page_by_path($course_slug, OBJECT, 'course');
    
    if (!$course) {
      wp_die('Course not found', 'Error', ['response' => 404]);
    }
    
    if (!user_has_course_access($course->ID)) {
      wp_die('You do not have access to this course.', 'Access Denied', ['response' => 403]);
    }
    
    setup_postdata($course);
    
    get_header();
    
    $curriculum = get_post_meta($course->ID, '_eze_course_curriculum', true);
    ?>
    
    <div class="eze-course-dashboard">
    
      <header class="eze-dashboard-header">
        <h1><?php echo esc_html(get_the_title($course)); ?></h1>
        <p class="eze-dashboard-subtitle">Your learning dashboard</p>
      </header>
    
      <!-- PROGRESS -->
      <section class="eze-course-progress">
        <div class="eze-progress-bar">
          <div class="eze-progress-fill" style="width:0%"></div>
        </div>
        <span class="eze-progress-label">Progress: 0%</span>
      </section>
    
      <!-- CURRICULUM -->
      <section class="eze-course-curriculum">
    
        <h2>Curriculum</h2>
    
        <?php if (is_array($curriculum) && $curriculum): ?>
          <ul class="eze-curriculum-list">
    
            <?php foreach ($curriculum as $item): ?>
    
              <?php
                $count = $item['type'] === 'quiz'
                  ? get_quiz_question_count($item['id'])
                  : get_flashcard_count($item['id']);
    
                $url = add_query_arg([
                  'course' => $course->ID,
                  'type'   => $item['type'],
                  'id'     => $item['id']
                ], site_url('/course-player/'));
              ?>
    
              <li class="eze-curriculum-item unlocked">
    
                <div class="eze-curriculum-main">
                  <strong><?php echo esc_html($item['title']); ?></strong>
                  <span class="eze-curriculum-meta">
                    <?php
                      echo $item['type'] === 'quiz'
                        ? $count . ' Questions'
                        : $count . ' Cards';
                    ?>
                  </span>
                </div>
    
                <a href="<?php echo esc_url($url); ?>" class="eze-btn-secondary">
                  Start
                </a>
    
              </li>
    
            <?php endforeach; ?>
    
          </ul>
    
        <?php else: ?>
          <p>No curriculum found.</p>
        <?php endif; ?>
    
      </section>
    
    </div>

<?php
    wp_reset_postdata();
    get_footer();
