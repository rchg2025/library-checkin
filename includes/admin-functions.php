<?php

if ( ! defined( 'WPINC' ) ) {
	die;
}

// Add custom columns to the lc_checkin post type list
add_filter( 'manage_lc_checkin_posts_columns', 'lc_set_custom_edit_lc_checkin_columns' );
function lc_set_custom_edit_lc_checkin_columns($columns) {
    unset($columns['date']);
    $columns['student_id'] = __( 'Mã HSSV', 'library-checkin' );
    $columns['student_class'] = __( 'Lớp', 'library-checkin' );
    $columns['lc_unit'] = __( 'Đơn vị', 'library-checkin' );
    $columns['checkin_date'] = __( 'Thời gian vào', 'library-checkin' );
    return $columns;
}

// Populate custom columns
add_action( 'manage_lc_checkin_posts_custom_column', 'lc_custom_lc_checkin_column', 10, 2 );
function lc_custom_lc_checkin_column( $column, $post_id ) {
    switch ( $column ) {
        case 'student_id':
            echo esc_html( get_post_meta( $post_id, '_student_id', true ) );
            break;
        case 'student_class':
            echo esc_html( get_post_meta( $post_id, '_student_class', true ) );
            break;
        case 'checkin_date':
            echo esc_html( get_the_date('d/m/Y H:i:s', $post_id) );
            break;
        case 'lc_unit':
            $terms = get_the_terms( $post_id, 'lc_unit' );
            if ($terms && !is_wp_error($terms)) {
                $unit_links = array();
                foreach ($terms as $term) {
                    $unit_links[] = $term->name;
                }
                echo implode(', ', $unit_links);
            }
            break;
    }
}

// Add filters to admin list
add_action('restrict_manage_posts', 'lc_add_admin_filters');
function lc_add_admin_filters($post_type) {
    if ('lc_checkin' !== $post_type) {
        return;
    }

    // Filter by unit
    $taxonomy = 'lc_unit';
    $selected = isset($_GET[$taxonomy]) ? $_GET[$taxonomy] : '';
    wp_dropdown_categories([
        'show_option_all' => __('Tất cả đơn vị', 'library-checkin'),
        'taxonomy'        => $taxonomy,
        'name'            => $taxonomy,
        'orderby'         => 'name',
        'selected'        => $selected,
        'show_count'      => true,
        'hide_empty'      => true,
        'value_field'     => 'slug'
    ]);

    // Filter by date
    $from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
    $to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
    
    echo '<input type="date" name="date_from" value="' . esc_attr($from) . '">';
    echo '<input type="date" name="date_to" value="' . esc_attr($to) . '">';
    
    // Export button
    echo '<input type="submit" name="export_csv" class="button" value="' . __('Export CSV', 'library-checkin') . '" />';
    echo '<a href="#" id="lc-delete-all-btn" class="button button-danger">' . __('Xóa tất cả', 'library-checkin') . '</a>';

}

// Modify query based on filters
add_action('pre_get_posts', 'lc_filter_query');
function lc_filter_query($query) {
    global $pagenow;
    if (is_admin() && $query->is_main_query() && 'edit.php' === $pagenow && 'lc_checkin' === $query->get('post_type')) {
        
        // Date filter
        $date_query = array();
        if (!empty($_GET['date_from'])) {
            $date_query['after'] = sanitize_text_field($_GET['date_from']) . ' 00:00:00';
        }
        if (!empty($_GET['date_to'])) {
            $date_query['before'] = sanitize_text_field($_GET['date_to']) . ' 23:59:59';
        }

        if(!empty($date_query)){
             $date_query['inclusive'] = true;
             $query->set('date_query', array($date_query));
        }

        // Unit filter (this is handled by WordPress core via tax_query when the term slug is in the URL)
    }
}


// Handle CSV Export
add_action('admin_init', 'lc_export_csv');
function lc_export_csv() {
    if (isset($_GET['export_csv']) && isset($_GET['post_type']) && $_GET['post_type'] === 'lc_checkin') {
        
        $args = array(
            'post_type' => 'lc_checkin',
            'posts_per_page' => -1,
        );
        
        // Apply unit filter
        if (!empty($_GET['lc_unit']) && $_GET['lc_unit'] !== '0') {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'lc_unit',
                    'field' => 'slug',
                    'terms' => sanitize_text_field($_GET['lc_unit']),
                ),
            );
        }

        // Apply date filter
        $date_query = array();
        if (!empty($_GET['date_from'])) {
            $date_query['after'] = sanitize_text_field($_GET['date_from']) . ' 00:00:00';
        }
        if (!empty($_GET['date_to'])) {
            $date_query['before'] = sanitize_text_field($_GET['date_to']) . ' 23:59:59';
        }
        if(!empty($date_query)){
             $date_query['inclusive'] = true;
             $args['date_query'] = array($date_query);
        }

        $query = new WP_Query($args);

        if ($query->have_posts()) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=danh-sach-sinh-vien-ra-vao-' . date('Y-m-d') . '.csv');
            $output = fopen('php://output', 'w');
            
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($output, array('STT', 'Họ và Tên', 'Mã HSSV', 'Lớp', 'Đơn vị', 'Thời gian vào'));
            
            $count = 1;
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();
                fputcsv($output, [
                    $count++,
                    get_the_title(),
                    get_post_meta($post_id, '_student_id', true),
                    get_post_meta($post_id, '_student_class', true),
                    strip_tags(get_the_term_list($post_id, 'lc_unit', '', ', ')),
                    get_the_date('d/m/Y H:i:s', $post_id)
                ]);
            }
            fclose($output);
            exit;
        }
        wp_reset_postdata();
    }
}


// Handle "Delete All" AJAX request
add_action('wp_ajax_lc_delete_all_checkins', 'lc_delete_all_checkins_handler');
function lc_delete_all_checkins_handler() {
    check_ajax_referer('lc_delete_all_nonce', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error('Bạn không có quyền thực hiện hành động này.');
    }

    $all_checkins = get_posts(array('post_type' => 'lc_checkin', 'numberposts' => -1, 'fields' => 'ids'));
    
    if (empty($all_checkins)) {
        wp_send_json_success('Không có dữ liệu nào để xóa.');
    }
    
    foreach ($all_checkins as $post_id) {
        wp_delete_post($post_id, true); // true to bypass trash
    }

    wp_send_json_success('Đã xóa tất cả dữ liệu thành công!');
}


// Add custom bulk action
add_filter('bulk_actions-edit-lc_checkin', 'lc_register_bulk_actions');
function lc_register_bulk_actions($bulk_actions) {
    $bulk_actions['lc_bulk_delete'] = __('Xóa vĩnh viễn', 'library-checkin');
    return $bulk_actions;
}

// Handle custom bulk action
add_filter('handle_bulk_actions-edit-lc_checkin', 'lc_bulk_action_handler', 10, 3);
function lc_bulk_action_handler($redirect_to, $doaction, $post_ids) {
    if ($doaction !== 'lc_bulk_delete') {
        return $redirect_to;
    }
    foreach ($post_ids as $post_id) {
        wp_delete_post($post_id, true); // true to bypass trash
    }
    $redirect_to = add_query_arg('bulk_deleted_count', count($post_ids), $redirect_to);
    return $redirect_to;
}

// Show notice after bulk delete
add_action('admin_notices', 'lc_bulk_action_admin_notice');
function lc_bulk_action_admin_notice() {
    if (!empty($_REQUEST['bulk_deleted_count'])) {
        $count = intval($_REQUEST['bulk_deleted_count']);
        printf('<div id="message" class="updated fade"><p>' .
            _n('%s lượt check-in đã được xóa vĩnh viễn.', '%s lượt check-in đã được xóa vĩnh viễn.', $count, 'library-checkin') .
            '</p></div>', $count);
    }
}

// Render statistics page
function lc_render_statistics_page() {
    // These stat cards remain unfiltered for a quick overview
    $today_count = new WP_Query(['post_type' => 'lc_checkin', 'date_query' => [['after' => 'today', 'before' => 'tomorrow']]]);
    $week_count = new WP_Query(['post_type' => 'lc_checkin', 'date_query' => [['year' => date('Y'), 'week' => date('W')]]]);
    $month_count = new WP_Query(['post_type' => 'lc_checkin', 'date_query' => [['year' => date('Y'), 'monthnum' => date('n')]]]);
    $total_count = wp_count_posts('lc_checkin');
    
    // Get current filter values to adjust chart titles
    $date_from_filter = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
    $date_to_filter = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';
    $unit_filter      = isset($_GET['unit']) ? sanitize_text_field($_GET['unit']) : '';
    $is_filtered = !empty($date_from_filter) || !empty($date_to_filter) || !empty($unit_filter);

    ?>
    <div class="wrap lc-admin-wrap">
        <h1><span class="dashicons-before dashicons-chart-area"></span> Thống kê Ra vào Thư viện</h1>
        
        <div class="lc-stats-cards">
            <!-- Cards here -->
            <div class="card"><div class="card-icon"><span class="dashicons dashicons-calendar-alt"></span></div><div class="card-content"><h3>Hôm nay</h3><p><?php echo $today_count->found_posts; ?> lượt</p></div></div>
            <div class="card"><div class="card-icon"><span class="dashicons dashicons-calendar"></span></div><div class="card-content"><h3>Tuần này</h3><p><?php echo $week_count->found_posts; ?> lượt</p></div></div>
            <div class="card"><div class="card-icon"><span class="dashicons dashicons-flag"></span></div><div class="card-content"><h3>Tháng này</h3><p><?php echo $month_count->found_posts; ?> lượt</p></div></div>
            <div class="card"><div class="card-icon"><span class="dashicons dashicons-groups"></span></div><div class="card-content"><h3>Tổng cộng</h3><p><?php echo $total_count->publish; ?> lượt</p></div></div>
        </div>

        <div class="lc-charts-grid">
            <div class="lc-chart-container">
                <h2><?php echo $is_filtered ? 'Thống kê lượt ra vào theo ngày (đã lọc)' : 'Lượt ra vào trong 7 ngày gần nhất'; ?></h2>
                <div class="chart-wrapper">
                    <canvas id="dailyCheckinChart"></canvas>
                </div>
            </div>
            <div class="lc-chart-container">
                 <h2><?php echo $is_filtered ? 'Tỷ lệ ra vào theo Đơn vị (đã lọc)' : 'Tỷ lệ ra vào theo Đơn vị'; ?></h2>
                 <div class="chart-wrapper">
                    <canvas id="unitCheckinChart"></canvas>
                </div>
            </div>
        </div>

        <!-- NEW FILTER AND LIST SECTION -->
        <div class="lc-list-section">
            <h2><span class="dashicons-before dashicons-filter"></span> Lọc và Xuất danh sách</h2>
            
            <div class="lc-filters-container">
                <form method="get">
                    <input type="hidden" name="page" value="library_checkin_dashboard">
                    
                    <div class="filter-item">
                        <label for="date_from">Từ ngày</label>
                        <input type="date" id="date_from" name="date_from" value="<?php echo esc_attr($date_from_filter); ?>">
                    </div>
                    
                    <div class="filter-item">
                         <label for="date_to">Đến ngày</label>
                        <input type="date" id="date_to" name="date_to" value="<?php echo esc_attr($date_to_filter); ?>">
                    </div>

                    <div class="filter-item">
                        <label for="unit">Đơn vị</label>
                        <?php
                        wp_dropdown_categories([
                            'show_option_all' => __('Tất cả đơn vị', 'library-checkin'),
                            'taxonomy'        => 'lc_unit',
                            'name'            => 'unit',
                            'id'              => 'unit',
                            'selected'        => $unit_filter,
                            'value_field'     => 'slug',
                            'hide_empty'      => true,
                        ]);
                        ?>
                    </div>

                    <div class="filter-buttons">
                        <button type="submit" class="button button-primary">Lọc danh sách</button>
                        <button type="submit" name="export_csv_stats" class="button" value="1">Xuất file CSV</button>
                    </div>
                </form>
            </div>

            <?php
            // Build WP_Query args based on filters
            $paged = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;
            $args = [
                'post_type'      => 'lc_checkin',
                'posts_per_page' => 20, // Paginate results
                'paged'          => $paged,
                'orderby'        => 'date',
                'order'          => 'DESC'
            ];

            // Unit filter
            if (!empty($unit_filter)) {
                $args['tax_query'] = [['taxonomy' => 'lc_unit', 'field' => 'slug', 'terms' => $unit_filter]];
            }

            // Date filter
            $date_query = [];
            if (!empty($date_from_filter)) {
                $date_query['after'] = $date_from_filter . ' 00:00:00';
            }
            if (!empty($date_to_filter)) {
                $date_query['before'] = $date_to_filter . ' 23:59:59';
            }
            if (!empty($date_query)) {
                $date_query['inclusive'] = true;
                $args['date_query'] = [$date_query];
            }
            
            $checkin_query = new WP_Query($args);
            ?>

            <div class="lc-results-wrapper">
                <table class="wp-list-table widefat fixed striped table-view-list">
                    <thead>
                        <tr>
                            <th scope="col" class="manage-column column-cb check-column" style="width: 2.5em;">STT</th>
                            <th scope="col" class="manage-column">Họ và Tên</th>
                            <th scope="col" class="manage-column">Mã HSSV</th>
                            <th scope="col" class="manage-column">Lớp</th>
                            <th scope="col" class="manage-column">Đơn vị</th>
                            <th scope="col" class="manage-column">Thời gian vào</th>
                        </tr>
                    </thead>
                    <tbody id="the-list">
                        <?php if ($checkin_query->have_posts()): ?>
                            <?php 
                            $row_index = $checkin_query->query_vars['posts_per_page'] * ($checkin_query->query_vars['paged'] - 1);
                            while ($checkin_query->have_posts()): $checkin_query->the_post();
                                $row_index++;
                                $terms = get_the_terms(get_the_ID(), 'lc_unit');
                                $unit_name = ($terms && !is_wp_error($terms)) ? $terms[0]->name : '';
                            ?>
                            <tr>
                                <th scope="row" class="check-column"><?php echo $row_index; ?></th>
                                <td><strong><?php the_title(); ?></strong></td>
                                <td><?php echo esc_html(get_post_meta(get_the_ID(), '_student_id', true)); ?></td>
                                <td><?php echo esc_html(get_post_meta(get_the_ID(), '_student_class', true)); ?></td>
                                <td><?php echo esc_html($unit_name); ?></td>
                                <td><?php echo get_the_date('d/m/Y H:i:s'); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr class="no-items">
                                <td class="colspanchange" colspan="6">Không tìm thấy lượt ra vào nào.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                
                <?php
                // Pagination
                if ($checkin_query->max_num_pages > 1) {
                    ?>
                    <div class="tablenav bottom">
                        <div class="tablenav-pages">
                            <span class="displaying-num"><?php echo $checkin_query->found_posts; ?> mục</span>
                            <?php
                            echo paginate_links(array(
                                'base' => add_query_arg( 'paged', '%#%' ),
                                'format' => '?paged=%#%',
                                'current' => max(1, $paged),
                                'total' => $checkin_query->max_num_pages,
                                'prev_text' => '‹',
                                'next_text' => '›',
                            ));
                            ?>
                        </div>
                    </div>
                    <?php
                }
                wp_reset_postdata();
                ?>
            </div>

        </div>
    </div>
    <?php
}

// Get data for daily chart (now filterable)
function lc_get_chart_data_daily($date_from = '', $date_to = '', $unit_slug = '') {
    $labels = []; 
    $data = [];
    $args = [
        'post_type' => 'lc_checkin', 
        'posts_per_page' => -1,
    ];

    // Add unit filter if present
    if (!empty($unit_slug)) {
        $args['tax_query'] = [['taxonomy' => 'lc_unit', 'field' => 'slug', 'terms' => $unit_slug]];
    }

    // Determine date range to iterate through
    try {
        if (!empty($date_from) && !empty($date_to)) {
            $begin = new DateTime($date_from);
            $end = new DateTime($date_to);
            $end->modify('+1 day'); // Include the end day in the period
        } else {
            // Default to last 7 days if no range is provided
            $begin = new DateTime('-6 days');
            $end = new DateTime('+1 day');
        }
        $interval = new DateInterval('P1D');
        $date_range = new DatePeriod($begin, $interval, $end);
    } catch (Exception $e) {
        // Fallback to default if date format is invalid
        $begin = new DateTime('-6 days');
        $end = new DateTime('+1 day');
        $interval = new DateInterval('P1D');
        $date_range = new DatePeriod($begin, $interval, $end);
    }

    foreach ($date_range as $date) {
        $current_date_str = $date->format('Y-m-d');
        $labels[] = $date->format('d/m');
        
        $args['date_query'] = [[
            'after' => $current_date_str . ' 00:00:00',
            'before' => $current_date_str . ' 23:59:59',
            'inclusive' => true
        ]];
        
        $query = new WP_Query($args);
        $data[] = $query->found_posts;
    }

    return ['labels' => $labels, 'data' => $data];
}


// Get data for unit chart (now filterable)
function lc_get_chart_data_by_unit($date_from = '', $date_to = '', $unit_slug = '') {
    $labels = []; $data = []; $bgColors = [];

    // If a unit is filtered, only get that term. Otherwise, get all.
    $term_args = ['taxonomy' => 'lc_unit', 'hide_empty' => true];
    if (!empty($unit_slug)) {
        $term_args['slug'] = $unit_slug;
    }
    $units = get_terms($term_args);

    // Base args for the post query
    $post_args = [
        'post_type' => 'lc_checkin',
        'posts_per_page' => -1,
    ];

    // Add date filter to the query
    $date_query = [];
    if (!empty($date_from)) {
        $date_query['after'] = $date_from . ' 00:00:00';
    }
    if (!empty($date_to)) {
        $date_query['before'] = $date_to . ' 23:59:59';
    }
    if (!empty($date_query)) {
        $date_query['inclusive'] = true;
        $post_args['date_query'] = [$date_query];
    }

    if (!empty($units) && !is_wp_error($units)) {
        foreach ($units as $unit) {
            // Add the specific unit to the query args
            $post_args['tax_query'] = [['taxonomy' => 'lc_unit', 'field' => 'term_id', 'terms' => $unit->term_id]];
            
            $query = new WP_Query($post_args);

            if ($query->found_posts > 0) {
                 $labels[] = $unit->name;
                 $data[] = $query->found_posts;
                 $bgColors[] = 'rgba('.rand(50, 200).', '.rand(50, 200).', '.rand(50, 200).', 0.8)';
            }
        }
    }
    return ['labels' => $labels, 'data' => $data, 'colors' => $bgColors];
}

// Handle CSV Export from Statistics Page
add_action('admin_init', 'lc_export_csv_from_stats_page');
function lc_export_csv_from_stats_page() {
    // Check if the export button on the stats page was clicked
    if (!isset($_GET['export_csv_stats']) || !isset($_GET['page']) || $_GET['page'] !== 'library_checkin_dashboard') {
        return;
    }
    
    // Check user capabilities
    if (!current_user_can('manage_options')) {
        return;
    }

    // Get filter values
    $unit_filter = isset($_GET['unit']) ? sanitize_text_field($_GET['unit']) : '';
    $date_from_filter = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
    $date_to_filter = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';

    $args = array(
        'post_type' => 'lc_checkin',
        'posts_per_page' => -1, // Export all matching records
        'orderby' => 'date',
        'order' => 'DESC'
    );

    // Apply unit filter
    if (!empty($unit_filter)) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'lc_unit',
                'field' => 'slug',
                'terms' => $unit_filter,
            ),
        );
    }

    // Apply date filter
    $date_query = array();
    if (!empty($date_from_filter)) {
        $date_query['after'] = $date_from_filter . ' 00:00:00';
    }
    if (!empty($date_to_filter)) {
        $date_query['before'] = $date_to_filter . ' 23:59:59';
    }
    if (!empty($date_query)) {
        $date_query['inclusive'] = true;
        $args['date_query'] = array($date_query);
    }

    $query = new WP_Query($args);

    if ($query->have_posts()) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=thong-ke-thu-vien-' . date('Y-m-d') . '.csv');
        $output = fopen('php://output', 'w');
        
        // Add BOM to fix UTF-8 in Excel
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // CSV Headers
        fputcsv($output, array('STT', 'Họ và Tên', 'Mã HSSV', 'Lớp', 'Đơn vị', 'Thời gian vào'));
        
        $count = 1;
        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();
            fputcsv($output, [
                $count++,
                get_the_title(),
                get_post_meta($post_id, '_student_id', true),
                get_post_meta($post_id, '_student_class', true),
                strip_tags(get_the_term_list($post_id, 'lc_unit', '', ', ')),
                get_the_date('d/m/Y H:i:s', $post_id)
            ]);
        }
        fclose($output);
        exit;
    }
    wp_reset_postdata();
}

