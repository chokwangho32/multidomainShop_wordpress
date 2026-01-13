<?php
/**
 * Plugin Name: Network Quick Links
 * Description: Adds quick access links to Network Admin features in the left menu for super admins
 * Version: 1.0
 * Author: Custom
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Network_Quick_Links {

    public function __construct() {
        // Only add menu for super admins
        if ( is_super_admin() ) {
            add_action( 'admin_menu', array( $this, 'add_quick_links_menu' ) );
        }
    }

    /**
     * Add quick links menu to WordPress admin
     */
    public function add_quick_links_menu() {
        // Main menu item
        add_menu_page(
            '네트워크 빠른링크',           // Page title
            '🌐 네트워크 관리',            // Menu title
            'manage_network',              // Capability
            'network-quick-links',         // Menu slug
            array( $this, 'render_dashboard_page' ), // Callback
            'dashicons-networking',        // Icon
            3                              // Position (after Dashboard)
        );

        // Submenu: Network Dashboard
        add_submenu_page(
            'network-quick-links',
            '네트워크 대시보드',
            '📊 대시보드',
            'manage_network',
            'network-dashboard',
            array( $this, 'redirect_to_network_dashboard' )
        );

        // Submenu: Sites Management
        add_submenu_page(
            'network-quick-links',
            '사이트 관리',
            '🏪 사이트 관리',
            'manage_network',
            'network-sites',
            array( $this, 'redirect_to_network_sites' )
        );

        // Submenu: Add New Site
        add_submenu_page(
            'network-quick-links',
            '새 사이트 추가',
            '➕ 새 사이트',
            'manage_network',
            'network-new-site',
            array( $this, 'redirect_to_new_site' )
        );

        // Submenu: Network Plugins
        add_submenu_page(
            'network-quick-links',
            '네트워크 플러그인',
            '🔌 플러그인',
            'manage_network',
            'network-plugins',
            array( $this, 'redirect_to_network_plugins' )
        );

        // Submenu: Network Themes
        add_submenu_page(
            'network-quick-links',
            '네트워크 테마',
            '🎨 테마',
            'manage_network',
            'network-themes',
            array( $this, 'redirect_to_network_themes' )
        );

        // Submenu: Network Users
        add_submenu_page(
            'network-quick-links',
            '네트워크 사용자',
            '👥 사용자',
            'manage_network',
            'network-users',
            array( $this, 'redirect_to_network_users' )
        );
    }

    /**
     * Dashboard redirect
     */
    public function redirect_to_network_dashboard() {
        wp_redirect( network_admin_url() );
        exit;
    }

    /**
     * Sites management redirect
     */
    public function redirect_to_network_sites() {
        wp_redirect( network_admin_url( 'sites.php' ) );
        exit;
    }

    /**
     * New site redirect
     */
    public function redirect_to_new_site() {
        wp_redirect( network_admin_url( 'site-new.php' ) );
        exit;
    }

    /**
     * Network plugins redirect
     */
    public function redirect_to_network_plugins() {
        wp_redirect( network_admin_url( 'plugins.php' ) );
        exit;
    }

    /**
     * Network themes redirect
     */
    public function redirect_to_network_themes() {
        wp_redirect( network_admin_url( 'themes.php' ) );
        exit;
    }

    /**
     * Network users redirect
     */
    public function redirect_to_network_users() {
        wp_redirect( network_admin_url( 'users.php' ) );
        exit;
    }

    /**
     * Render dashboard page
     */
    public function render_dashboard_page() {
        ?>
        <div class="wrap">
            <h1>🌐 네트워크 빠른 링크</h1>
            <p>네트워크 관리자 기능에 빠르게 접근할 수 있는 링크입니다.</p>

            <div class="card" style="max-width: 800px;">
                <h2>빠른 접근</h2>
                <ul style="font-size: 14px; line-height: 2;">
                    <li>
                        <a href="<?php echo network_admin_url(); ?>" style="text-decoration: none;">
                            📊 <strong>네트워크 대시보드</strong>
                        </a>
                        - 네트워크 전체 개요
                    </li>
                    <li>
                        <a href="<?php echo network_admin_url( 'sites.php' ); ?>" style="text-decoration: none;">
                            🏪 <strong>사이트 관리</strong>
                        </a>
                        - 모든 사이트 보기 및 관리
                    </li>
                    <li>
                        <a href="<?php echo network_admin_url( 'site-new.php' ); ?>" style="text-decoration: none;">
                            ➕ <strong>새 사이트 추가</strong>
                        </a>
                        - 벤더 사이트 생성
                    </li>
                    <li>
                        <a href="<?php echo network_admin_url( 'plugins.php' ); ?>" style="text-decoration: none;">
                            🔌 <strong>네트워크 플러그인</strong>
                        </a>
                        - Network Activate 플러그인
                    </li>
                    <li>
                        <a href="<?php echo network_admin_url( 'themes.php' ); ?>" style="text-decoration: none;">
                            🎨 <strong>네트워크 테마</strong>
                        </a>
                        - 테마 관리
                    </li>
                    <li>
                        <a href="<?php echo network_admin_url( 'users.php' ); ?>" style="text-decoration: none;">
                            👥 <strong>네트워크 사용자</strong>
                        </a>
                        - 사용자 관리
                    </li>
                </ul>
            </div>

            <div class="card" style="max-width: 800px; margin-top: 20px;">
                <h2>현재 네트워크 정보</h2>
                <?php
                global $wpdb;
                $sites = $wpdb->get_results( "SELECT blog_id, domain, path FROM {$wpdb->blogs} ORDER BY blog_id" );
                ?>
                <table class="widefat" style="margin-top: 10px;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>도메인</th>
                            <th>경로</th>
                            <th>작업</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $sites as $site ) : ?>
                        <tr>
                            <td><?php echo esc_html( $site->blog_id ); ?></td>
                            <td><?php echo esc_html( $site->domain ); ?></td>
                            <td><?php echo esc_html( $site->path ); ?></td>
                            <td>
                                <a href="<?php echo network_admin_url( 'site-info.php?id=' . $site->blog_id ); ?>">
                                    편집
                                </a>
                                |
                                <a href="http://<?php echo esc_html( $site->domain . $site->path ); ?>" target="_blank">
                                    방문
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }
}

// Initialize plugin
new Network_Quick_Links();
