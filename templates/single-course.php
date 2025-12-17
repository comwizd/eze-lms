<?php
    if (!defined('ABSPATH')) exit;
    
    if (locate_template('header.php')) {
      get_header();
    } else {
      do_action('wp_head');
    }
    
    the_post();
    
    $player_type = $_GET['eze_type'] ?? null;
    $player_id   = isset($_GET['eze_id']) ? (int) $_GET['eze_id'] : null;
    
    if ($player_type && $player_id) {
      include EZE_LMS_PATH . 'templates/player-' . $player_type . '.php';
      return;
    }
    
    $curriculum = get_post_meta(get_the_ID(), '_eze_course_curriculum', true);
    
    $quiz_count = 0;
    $flashcard_count = 0;
    
    if (is_array($curriculum)) {
      foreach ($curriculum as $item) {
        if (!empty($item['type'])) {
          if ($item['type'] === 'quiz') {
            $quiz_count++;
          } elseif ($item['type'] === 'flashcard') {
            $flashcard_count++;
          }
        }
      }
    }
?>
    
    <div class="eze-course-page">
    
      <!-- HERO -->
      <section class="eze-course-hero">
        <div class="eze-course-hero-inner">
    
          <!-- LEFT -->
          <div class="eze-course-info">
            <h1 class="eze-course-title"><?php the_title(); ?></h1>
    
            <div class="eze-course-description">
              <?php 
                the_content(); 
                $post_id = get_the_ID();
                $val  = get_post_meta($post_id, '_eze_duration_value', true);
                $unit = get_post_meta($post_id, '_eze_duration_unit', true);
                
                
              ?>
            </div>
    
            <!-- META (placeholders for now) -->
            <ul class="eze-course-meta">
              <li><span>⏱</span> Duration: <strong>
                  <?php
                  if ($val && $unit) {
                  echo esc_html("{$val} " . ucfirst($unit) . ($val > 1 ? 's' : ''));
                }
                ?>
              </strong></li>
              <li><span>📘</span> Lectures: <strong><?php echo is_array($curriculum) ? count($curriculum) : 0; ?></strong></li>
              <li><span>🌎</span> Language: <strong><?php echo get_post_meta(get_the_ID(), '_eze_language', true); ?></strong></li>
              <li><span>🏷</span> Skill Level: <strong><?php echo get_post_meta(get_the_ID(), '_eze_skill_level', true); ?></strong></li>
            </ul>
          </div>
    
          <!-- RIGHT (PRICE CARD PLACEHOLDER) -->
          <aside class="eze-course-sidebar">
            <div class="eze-price-card">
              <div class="eze-course-price">$75.00</div>
              <?php if (!$has_access): ?>

                  <a href="<?php echo esc_url(wc_get_checkout_url()); ?>" class="eze-btn-primary">
                    Enroll Now
                  </a>
                
                <?php else: ?>
                
                  <a href="<?php echo esc_url(site_url('/my-courses/' . $post->post_name)); ?>" class="eze-btn-primary">
                    View Course
                  </a>
                
                <?php endif; ?>
            </div>
          </aside>
    
        </div>
      </section>
    
      <!-- TABS -->
      <section class="eze-course-tabs">
          
          <select class="eze-tabs-mobile">
            <option value="overview">Overview</option>
            <option value="curriculum">Curriculum</option>
            <option value="instructor">Instructor</option>
            <option value="reviews">Reviews</option>
          </select>
        
          <ul class="eze-tabs">
            <li class="eze-tab active" data-tab="overview">Overview</li>
            <li class="eze-tab" data-tab="curriculum">Curriculum </li>
            <li class="eze-tab" data-tab="instructor">Instructor</li>
            <li class="eze-tab" data-tab="reviews">Reviews</li>
          </ul>
        </section>
        
        <div class="eze-course-hero-inner">
            
            <section class="eze-tab-panel active" id="tab-overview">
              <!-- overview content -->
              <p><?php the_excerpt(); ?></p>
            </section>
            
            <section class="eze-tab-panel" id="tab-curriculum">
                
                <span class="eze-tab-count">
                <?php echo $quiz_count; ?> Quiz<?php echo $quiz_count !== 1 ? 'zes' : ''; ?> •
                <?php echo $flashcard_count; ?> Flashcard<?php echo $flashcard_count !== 1 ? 's' : ''; ?>
              </span>
        
            <?php if (is_array($curriculum) && $curriculum): ?>
              <ul class="eze-curriculum-list">
          <?php foreach ($curriculum as $item): ?>
        
            <?php
              $url = add_query_arg([
                'eze_course' => get_the_ID(),
                'eze_type'   => $item['type'],
                'eze_id'     => $item['id']
              ], get_permalink());
            ?>
        
            <li class="eze-curriculum-item eze-clickable"
                data-type="<?php echo esc_attr($item['type']); ?>"
                data-id="<?php echo esc_attr($item['id']); ?>"
                data-url="<?php echo esc_url($url); ?>">
        
              <span class="eze-item-icon">
                <?php echo $item['type'] === 'quiz' ? '📝' : '🧠'; ?>
              </span>
        
              <span class="eze-item-title">
                <?php echo esc_html($item['title']); ?>
              </span>
        
              <span class="eze-item-meta">
                <?php echo ucfirst($item['type']); ?>
              </span>
        
            </li>
        
          <?php endforeach; ?>
        </ul>
        
            <?php else: ?>
              <p>No curriculum added yet.</p>
            <?php endif; ?>
            </section>
            
            <section class="eze-tab-panel" id="tab-instructor">
              <p>Instructor info coming soon.</p>
            </section>
            
            <section class="eze-tab-panel" id="tab-reviews">
              <p>Reviews coming soon.</p>
            </section>
        
        </div>
    
      <div class="eze-share">
          <span class="eze-share-label">Share</span>
        
          <a class="eze-share-btn" href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(get_permalink()); ?>" target="_blank" aria-label="Share on Facebook">
            <svg viewBox="0 0 24 24"><path d="M22 12a10 10 0 1 0-11.6 9.9v-7h-2v-3h2v-2.3c0-2 1.2-3.1 3-3.1.9 0 1.8.1 1.8.1v2h-1c-1 0-1.3.6-1.3 1.2V11h2.6l-.4 3h-2.2v7A10 10 0 0 0 22 12Z"/></svg>
          </a>
        
          <a class="eze-share-btn" href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode(get_permalink()); ?>" target="_blank" aria-label="Share on LinkedIn">
            <svg viewBox="0 0 24 24"><path d="M4.98 3.5C4.98 4.9 3.9 6 2.5 6S0 4.9 0 3.5 1.1 1 2.5 1s2.48 1.1 2.48 2.5ZM0 24h5V7H0v17Zm7.5-17h4.8v2.3h.1c.7-1.3 2.4-2.6 5-2.6 5.3 0 6.3 3.5 6.3 8V24h-5v-7.5c0-1.8 0-4-2.5-4s-2.9 1.9-2.9 3.9V24h-5V7Z"/></svg>
          </a>
        
          <a class="eze-share-btn" href="https://pinterest.com/pin/create/button/?url=<?php echo urlencode(get_permalink()); ?>" target="_blank" aria-label="Share on Pinterest">
            <svg viewBox="0 0 24 24"><path d="M12 0C5.4 0 0 5.4 0 12c0 4.9 3 9.1 7.3 10.9-.1-.9-.3-2.2.1-3.1.3-.9 2-8.5 2-8.5s-.5-1-.5-2.4c0-2.2 1.3-3.9 2.9-3.9 1.4 0 2 .9 2 2 0 1.2-.8 3-1.2 4.6-.4 1.3.8 2.4 2.1 2.4 2.5 0 4.4-2.6 4.4-6.4 0-3.3-2.4-5.6-5.8-5.6-4 0-6.4 3-6.4 6.1 0 1.2.5 2.4 1.1 3.1.1.1.1.3.1.4-.1.5-.4 1.5-.4 1.7-.1.3-.2.4-.5.2-1.8-.8-2.9-3.4-2.9-5.4 0-4.4 3.2-8.4 9.2-8.4 4.8 0 8.5 3.4 8.5 7.9 0 4.7-3 8.5-7.1 8.5-1.4 0-2.7-.7-3.2-1.6l-.9 3.3c-.3 1.1-1.1 2.5-1.6 3.4 1.2.4 2.5.6 3.8.6 6.6 0 12-5.4 12-12S18.6 0 12 0Z"/></svg>
          </a>
        
          <a class="eze-share-btn" href="https://twitter.com/intent/tweet?url=<?php echo urlencode(get_permalink()); ?>" target="_blank" aria-label="Share on X">
            <svg viewBox="0 0 24 24"><path d="M18.3 2H21l-6.2 7.1L22 22h-6.7l-5.2-7.3L3.7 22H1l6.6-7.6L0 2h6.8l4.7 6.6L18.3 2Zm-2.3 18h1.8L8.9 4H7L16 20Z"/></svg>
          </a>
        </div>

    
    </div>
    
    <?php
    if (locate_template('footer.php')) {
      get_footer();
    } else {
      do_action('wp_footer');
    }
