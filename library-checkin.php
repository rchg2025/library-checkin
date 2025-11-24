<?php
/**
 * Plugin Name:       Quản lý Thư viện - Library Check-in
 * Plugin URI:        https://example.com/
 * Description:       Plugin ghi nhận và thống kê sinh viên ra vào thư viện. Shortcodes: [sv_checkin_form], [sv_checkin_list], [sv_checkin_stats].
 * Version:           1.2.0
 * Author:            Gemini
 * Author URI:        https://gemini.google.com/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       library-checkin
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'LC_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'LC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

class LibraryCheckin {

    function __construct() {
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Add required actions and filters
        add_action('init', array($this, 'register_custom_post_type_and_taxonomy'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));

        // Load other necessary files
        $this->load_dependencies();
        
        // Initialize shortcodes
        new LC_Shortcodes();
    }

    public function activate() {
        // Flush rewrite rules on activation
        $this->register_custom_post_type_and_taxonomy();
        flush_rewrite_rules();
    }

    public function deactivate() {
        // Flush rewrite rules on deactivation
        flush_rewrite_rules();
    }
    
    private function load_dependencies() {
        require_once LC_PLUGIN_PATH . 'includes/shortcodes.php';
        require_once LC_PLUGIN_PATH . 'includes/admin-functions.php';
    }

    public function register_custom_post_type_and_taxonomy() {
        // Register Custom Post Type for Check-ins
        $labels_cpt = array(
            'name'                  => _x( 'Lượt Ra Vào', 'Post Type General Name', 'library-checkin' ),
            'singular_name'         => _x( 'Lượt Ra Vào', 'Post Type Singular Name', 'library-checkin' ),
            'menu_name'             => __( 'Thư viện Check-in', 'library-checkin' ),
            'name_admin_bar'        => __( 'Lượt Ra Vào', 'library-checkin' ),
            'archives'              => __( 'Lưu trữ Lượt Ra Vào', 'library-checkin' ),
            'attributes'            => __( 'Thuộc tính Lượt Ra Vào', 'library-checkin' ),
            'parent_item_colon'     => __( 'Mục cha:', 'library-checkin' ),
            'all_items'             => __( 'Tất cả Lượt Ra Vào', 'library-checkin' ),
            'add_new_item'          => __( 'Thêm Lượt Mới', 'library-checkin' ),
            'add_new'               => __( 'Thêm Mới', 'library-checkin' ),
            'new_item'              => __( 'Lượt Mới', 'library-checkin' ),
            'edit_item'             => __( 'Sửa Lượt Ra Vào', 'library-checkin' ),
            'update_item'           => __( 'Cập nhật Lượt Ra Vào', 'library-checkin' ),
            'view_item'             => __( 'Xem Lượt Ra Vào', 'library-checkin' ),
            'view_items'            => __( 'Xem các Lượt Ra Vào', 'library-checkin' ),
            'search_items'          => __( 'Tìm kiếm Lượt Ra Vào', 'library-checkin' ),
        );
        $args_cpt = array(
            'label'                 => __( 'Lượt Ra Vào', 'library-checkin' ),
            'description'           => __( 'Danh sách sinh viên ra vào thư viện', 'library-checkin' ),
            'labels'                => $labels_cpt,
            'supports'              => array( 'title' ),
            'hierarchical'          => false,
            'public'                => true,
            'show_ui'               => true,
            'show_in_menu'          => false, // Will be added under our custom menu
            'menu_position'         => 5,
            'show_in_admin_bar'     => true,
            'show_in_nav_menus'     => true,
            'can_export'            => true,
            'has_archive'           => true,
            'exclude_from_search'   => false,
            'publicly_queryable'    => true,
            'capability_type'       => 'post',
            'menu_icon'             => 'dashicons-book-alt',
        );
        register_post_type( 'lc_checkin', $args_cpt );

        // Register Custom Taxonomy for Units
        $labels_tax = array(
            'name'                       => _x( 'Đơn vị', 'Taxonomy General Name', 'library-checkin' ),
            'singular_name'              => _x( 'Đơn vị', 'Taxonomy Singular Name', 'library-checkin' ),
            'menu_name'                  => __( 'Đơn vị', 'library-checkin' ),
            'all_items'                  => __( 'Tất cả Đơn vị', 'library-checkin' ),
            'parent_item'                => __( 'Đơn vị cha', 'library-checkin' ),
            'parent_item_colon'          => __( 'Đơn vị cha:', 'library-checkin' ),
            'new_item_name'              => __( 'Tên Đơn vị mới', 'library-checkin' ),
            'add_new_item'               => __( 'Thêm Đơn vị mới', 'library-checkin' ),
            'edit_item'                  => __( 'Sửa Đơn vị', 'library-checkin' ),
            'update_item'                => __( 'Cập nhật Đơn vị', 'library-checkin' ),
        );
        $args_tax = array(
            'labels'                     => $labels_tax,
            'hierarchical'               => true,
            'public'                     => true,
            'show_ui'                    => true,
            'show_admin_column'          => true,
            'show_in_nav_menus'          => true,
            'show_tagcloud'              => true,
        );
        register_taxonomy( 'lc_unit', array( 'lc_checkin' ), $args_tax );
    }

    public function add_admin_menu() {
        add_menu_page(
            __('Quản lý Thư viện', 'library-checkin'),
            __('Ra vào Thư viện', 'library-checkin'),
            'manage_options',
            'library_checkin_dashboard',
            'lc_render_statistics_page',
            'dashicons-groups',
            25
        );
        add_submenu_page(
            'library_checkin_dashboard',
            __('Thống kê', 'library-checkin'),
            __('Thống kê', 'library-checkin'),
            'manage_options',
            'library_checkin_dashboard',
            'lc_render_statistics_page'
        );
        add_submenu_page(
            'library_checkin_dashboard',
            __('Danh sách Ra vào', 'library-checkin'),
            __('Danh sách Ra vào', 'library-checkin'),
            'manage_options',
            'edit.php?post_type=lc_checkin'
        );
         add_submenu_page(
            'library_checkin_dashboard',
            __('Đơn vị', 'library-checkin'),
            __('Quản lý Đơn vị', 'library-checkin'),
            'manage_options',
            'edit-tags.php?taxonomy=lc_unit&post_type=lc_checkin'
        );
    }
    
    public function enqueue_admin_assets($hook) {
        $is_plugin_page = ($hook === 'toplevel_page_library_checkin_dashboard' || 
                           ($hook === 'edit.php' && isset($_GET['post_type']) && $_GET['post_type'] === 'lc_checkin'));

        if (!$is_plugin_page) {
            return;
        }

        wp_enqueue_style('lc-admin-style', LC_PLUGIN_URL . 'assets/css/admin-style.css', array(), '1.2.0');
        
        // Load Chart.js and our script for statistics and list page
        wp_enqueue_script('chartjs', 'https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js', array(), '3.7.0', true);
        wp_enqueue_script('lc-admin-script', LC_PLUGIN_URL . 'assets/js/admin-script.js', array('jquery', 'chartjs'), '1.2.0', true);
        
        // Get filter values from URL to make charts dynamic
        $date_from_filter = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
        $date_to_filter = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';
        $unit_filter = isset($_GET['unit']) ? sanitize_text_field($_GET['unit']) : '';


        // Pass data to JS
        $admin_data = array(
            'daily_chart' => lc_get_chart_data_daily($date_from_filter, $date_to_filter, $unit_filter),
            'unit_chart'  => lc_get_chart_data_by_unit($date_from_filter, $date_to_filter, $unit_filter),
            'delete_nonce' => wp_create_nonce('lc_delete_all_nonce'),
            'ajax_url' => admin_url('admin-ajax.php'),
        );
        wp_localize_script('lc-admin-script', 'lc_admin_data', $admin_data);
    }

    public function enqueue_public_assets() {
        wp_enqueue_style('lc-public-style', LC_PLUGIN_URL . 'assets/css/public-style.css', array(), '1.2.0');
    }
}

// Initialize the plugin
new LibraryCheckin();

