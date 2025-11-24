<?php

if ( ! defined( 'WPINC' ) ) {
	die;
}

class LC_Shortcodes {

    public function __construct() {
        add_shortcode('sv_checkin_form', array($this, 'render_checkin_form'));
        add_shortcode('sv_checkin_list', array($this, 'render_checkin_list'));
        add_shortcode('sv_checkin_stats', array($this, 'render_checkin_stats'));
    }

    public function render_checkin_form() {
        ob_start();
        
        if (isset($_POST['lc_submit_checkin'])) {
            $this->handle_checkin_submission();
        }

        $units = get_terms(['taxonomy' => 'lc_unit', 'hide_empty' => false]);
        ?>
        <div class="lc-form-container">
            <form id="lc-checkin-form" method="post">
                <h2>Xác nhận vào Thư viện</h2>
                <p>Vui lòng nhập đầy đủ thông tin bên dưới.</p>
                
                <div class="form-row"><label for="student_name">Họ và tên</label><input type="text" id="student_name" name="student_name" required></div>
                <div class="form-row"><label for="student_id">Mã số HSSV</label><input type="text" id="student_id" name="student_id" required></div>
                <div class="form-row"><label for="student_class">Lớp</label><input type="text" id="student_class" name="student_class" required></div>
                <div class="form-row">
                    <label for="student_unit">Đơn vị</label>
                    <select id="student_unit" name="student_unit" required>
                        <option value="">-- Chọn đơn vị --</option>
                        <?php if (!empty($units) && !is_wp_error($units)): foreach ($units as $unit): ?>
                            <option value="<?php echo esc_attr($unit->term_id); ?>"><?php echo esc_html($unit->name); ?></option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>
                
                <?php wp_nonce_field('lc_checkin_nonce_action', 'lc_checkin_nonce_field'); ?>
                <button type="submit" name="lc_submit_checkin">Xác nhận</button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
    
    private function handle_checkin_submission() {
        if (!isset($_POST['lc_checkin_nonce_field']) || !wp_verify_nonce($_POST['lc_checkin_nonce_field'], 'lc_checkin_nonce_action')) {
            echo '<div class="lc-notice error"><p>Lỗi bảo mật. Vui lòng thử lại.</p></div>'; return;
        }

        $name = sanitize_text_field($_POST['student_name']);
        $id = sanitize_text_field($_POST['student_id']);
        $class = sanitize_text_field($_POST['student_class']);
        $unit_id = intval($_POST['student_unit']);

        if (empty($name) || empty($id) || empty($class) || empty($unit_id)) {
            echo '<div class="lc-notice error"><p>Vui lòng điền đầy đủ thông tin.</p></div>'; return;
        }

        $post_id = wp_insert_post(['post_title' => $name, 'post_type' => 'lc_checkin', 'post_status' => 'publish']);

        if ($post_id) {
            update_post_meta($post_id, '_student_id', $id);
            update_post_meta($post_id, '_student_class', $class);
            wp_set_post_terms($post_id, array($unit_id), 'lc_unit');
            echo '<div class="lc-notice success"><p>Xác nhận vào thư viện thành công! Cảm ơn bạn.</p></div>';
        } else {
            echo '<div class="lc-notice error"><p>Đã có lỗi xảy ra. Vui lòng thử lại.</p></div>';
        }
    }

    public function render_checkin_list($atts) {
        $atts = shortcode_atts(['limit' => 10], $atts, 'sv_checkin_list' );

        $unit_filter = isset($_GET['unit']) ? sanitize_text_field($_GET['unit']) : '';
        $date_from_filter = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
        $date_to_filter = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';
        
        $args = [
            'post_type' => 'lc_checkin',
            'posts_per_page' => intval($atts['limit']),
            'orderby' => 'date',
            'order' => 'DESC'
        ];

        if (!empty($unit_filter)) {
            $args['tax_query'] = [['taxonomy' => 'lc_unit', 'field' => 'slug', 'terms' => $unit_filter]];
        }
        $date_query = [];
        if (!empty($date_from_filter)) $date_query['after'] = $date_from_filter;
        if (!empty($date_to_filter)) $date_query['before'] = $date_to_filter;
        if (!empty($date_query)) $args['date_query'] = [$date_query];

        $query = new WP_Query($args);
        
        ob_start();
        ?>
        <div class="lc-list-container">
            <h3 style="text-align:center;">Danh sách sinh viên vào thư viện</h3>
            
            <form method="get" class="lc-public-filters">
                 <?php
                    wp_dropdown_categories([
                        'show_option_all' => __('Tất cả đơn vị', 'library-checkin'),
                        'taxonomy'        => 'lc_unit',
                        'name'            => 'unit',
                        'selected'        => $unit_filter,
                        'value_field'     => 'slug',
                        'show_count'      => true,
                        'hide_empty'      => true,
                    ]);
                 ?>
                 <input type="date" name="date_from" value="<?php echo esc_attr($date_from_filter); ?>">
                 <input type="date" name="date_to" value="<?php echo esc_attr($date_to_filter); ?>">
                 <button type="submit">Lọc</button>
            </form>

            <table>
                <thead>
                    <tr><th>Họ tên</th><th>Mã HSSV</th><th>Lớp</th><th>Đơn vị</th><th>Thời gian</th></tr>
                </thead>
                <tbody>
                    <?php if ($query->have_posts()): ?>
                        <?php while ($query->have_posts()): $query->the_post(); 
                            $terms = get_the_terms(get_the_ID(), 'lc_unit');
                            $unit_name = ($terms && !is_wp_error($terms)) ? $terms[0]->name : '';
                        ?>
                        <tr>
                            <td><?php the_title(); ?></td>
                            <td><?php echo esc_html(get_post_meta(get_the_ID(), '_student_id', true)); ?></td>
                            <td><?php echo esc_html(get_post_meta(get_the_ID(), '_student_class', true)); ?></td>
                            <td><?php echo esc_html($unit_name); ?></td>
                            <td><?php echo get_the_date('d/m/Y H:i'); ?></td>
                        </tr>
                        <?php endwhile; wp_reset_postdata(); ?>
                    <?php else: ?>
                        <tr><td colspan="5">Không tìm thấy kết quả phù hợp.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_checkin_stats() {
        $today_count = new WP_Query(['post_type' => 'lc_checkin', 'date_query' => [['after' => 'today', 'before' => 'tomorrow']]]);
        $total_count = wp_count_posts('lc_checkin');
        $units = get_terms(['taxonomy' => 'lc_unit', 'hide_empty' => true]);

        ob_start();
        ?>
        <div class="lc-stats-container">
            <div class="lc-public-stats-cards">
                <div class="p-card"><h4>Hôm nay</h4><span><?php echo $today_count->found_posts; ?></span> lượt</div>
                <div class="p-card"><h4>Tổng cộng</h4><span><?php echo $total_count->publish; ?></span> lượt</div>
            </div>
            
            <div class="lc-unit-stats">
                <h4>Thống kê theo Đơn vị</h4>
                <ul>
                <?php if (!empty($units) && !is_wp_error($units)): ?>
                    <?php foreach ($units as $unit): ?>
                        <li>
                            <span class="unit-name"><?php echo esc_html($unit->name); ?>:</span>
                            <span class="unit-count"><?php echo esc_html($unit->count); ?> lượt</span>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li>Chưa có dữ liệu.</li>
                <?php endif; ?>
                </ul>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

