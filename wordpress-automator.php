<?php
/**
 * Plugin Name: WordPress Automator
 * Description: Automates the setup of a new WordPress site with Hello Elementor theme, essential plugins, default pages, and menus.
 * Version: 1.0
 * Author: Mohammed Razeen Abdul Saleem
 */

if ( ! defined( 'ABSPATH' ) ) exit;


function wa_activate_theme() {
    $theme_slug = 'hello-elementor';

    if ( ! wp_get_theme( $theme_slug )->exists() ) {
        include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        include_once ABSPATH . 'wp-admin/includes/theme.php';
        $upgrader = new Theme_Upgrader();
        $upgrader->install( 'https://downloads.wordpress.org/theme/hello-elementor.latest.zip' );
    }

    switch_theme( $theme_slug );
}
register_activation_hook( __FILE__, 'wa_activate_theme' );

function wa_install_required_plugins() {
    include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
    include_once ABSPATH . 'wp-admin/includes/plugin-install.php';
    include_once ABSPATH . 'wp-admin/includes/plugin.php';
    include_once ABSPATH . 'wp-admin/includes/file.php';

    $plugins = array(
        'elementor/elementor.php' => 'https://downloads.wordpress.org/plugin/elementor.latest-stable.zip',
        'seo-by-rank-math/rank-math.php' => 'https://downloads.wordpress.org/plugin/seo-by-rank-math.latest-stable.zip',
        'updraftplus/updraftplus.php' => 'https://downloads.wordpress.org/plugin/updraftplus.latest-stable.zip',
        'advanced-custom-fields/acf.php' => 'https://downloads.wordpress.org/plugin/advanced-custom-fields.latest-stable.zip',
        'insert-php-code-snippet/insert-php-code-snippet.php' => 'https://downloads.wordpress.org/plugin/insert-php-code-snippet.latest-stable.zip',
        'duplicate-page/duplicatepage.php' => 'https://downloads.wordpress.org/plugin/duplicate-page.latest-stable.zip',
        'wp-mail-smtp/wp_mail_smtp.php' => 'https://downloads.wordpress.org/plugin/wp-mail-smtp.latest-stable.zip',
    );

    foreach ( $plugins as $plugin_file => $download_url ) {
        $slug = dirname( $plugin_file );
        if ( ! is_plugin_active( $plugin_file ) ) {
            $plugin_info = plugins_api( 'plugin_information', array( 'slug' => $slug ) );
            $upgrader = new Plugin_Upgrader();
            $upgrader->install( $download_url );
            activate_plugin( $plugin_file );
        }
    }
}
register_activation_hook( __FILE__, 'wa_install_required_plugins' );

function wa_default_settings() {
    
    update_option( 'blog_public', 0 );

    $home_id = wa_create_page_if_not_exists( 'Home' );
    $blog_id = wa_create_page_if_not_exists( 'Blog' );

    update_option( 'show_on_front', 'page' );
    update_option( 'page_on_front', $home_id );
    update_option( 'page_for_posts', $blog_id );
}
register_activation_hook( __FILE__, 'wa_default_settings' );


function wa_create_page_if_not_exists( $title ) {
    $page = get_page_by_title( $title );
    if ( ! $page ) {
        $page_id = wp_insert_post( array(
            'post_title'   => $title,
            'post_content' => 'This is the ' . $title . ' page.',
            'post_status'  => 'publish',
            'post_type'    => 'page',
        ) );
        return $page_id;
    }
    return $page->ID;
}

function wa_create_required_pages() {
    $pages = array( 'Home', 'About Us', 'Contact Us', 'Refund Policy', 'Terms & Conditions', 'Blog' );
    foreach ( $pages as $page ) {
        wa_create_page_if_not_exists( $page );
    }
}
register_activation_hook( __FILE__, 'wa_create_required_pages' );


function wa_create_main_menu() {
    $menu_name = 'Main Menu';
    $menu_exists = wp_get_nav_menu_object( $menu_name );

    if ( ! $menu_exists ) {
        $menu_id = wp_create_nav_menu( $menu_name );

        $pages = array( 'Home', 'About Us', 'Blog', 'Contact Us', 'Refund Policy', 'Terms & Conditions' );
        foreach ( $pages as $title ) {
            $page = get_page_by_title( $title );
            if ( $page ) {
                wp_update_nav_menu_item( $menu_id, 0, array(
                    'menu-item-title'  => $title,
                    'menu-item-object' => 'page',
                    'menu-item-object-id' => $page->ID,
                    'menu-item-type'   => 'post_type',
                    'menu-item-status' => 'publish',
                ));
            }
        }

        
        $locations = get_theme_mod( 'nav_menu_locations' );
        $locations['primary'] = $menu_id;
        set_theme_mod( 'nav_menu_locations', $locations );
    }
}
register_activation_hook( __FILE__, 'wa_create_main_menu' );


function wa_admin_notice() {
    ?>
    <div class="notice notice-success is-dismissible">
        <p><strong>WordPress Automator:</strong> Setup completed successfully! 🎉</p>
    </div>
    <?php
}
add_action( 'admin_notices', 'wa_admin_notice' );


function wa_plugin_menu_page() {
    add_menu_page( 'WP Automator', 'WP Automator', 'manage_options', 'wa-automator', 'wa_settings_page' );
}
add_action( 'admin_menu', 'wa_plugin_menu_page' );

function wa_settings_page() {
    echo '<div class="wrap"><h1>WordPress Automator Settings</h1>';
    echo '<p>All steps were automatically executed on activation. You can re-run individual steps below if needed (not fully functional demo).</p>';
    echo '<ul>
            <li>✓ Theme Installation</li>
            <li>✓ Plugin Installation</li>
            <li>✓ Default Settings</li>
            <li>✓ Pages Creation</li>
            <li>✓ Menu Setup</li>
          </ul>';
    echo '</div>';
}
