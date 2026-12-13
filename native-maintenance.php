<?php

/**
 * Plugin Name:       Native Maintenance
 * Plugin URI:        https://www.dhimaskirana.com/native-maintenance/
 * Description:       A super simple maintenance mode plugin using WordPress native wp_die() screen.
 * Version:           1.2.0
 * Requires at least: 7.2
 * Requires PHP:      8.5
 * Author:            Dhimas Kirana
 * Author URI:        https://www.dhimaskirana.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       native-maintenance
 * Domain Path:       /languages
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

if (! class_exists('Native_Maintenance')) {

    final class Native_Maintenance {

        public const string VERSION = '1.2.0';

        public string $version = self::VERSION;

        public function __construct() {
            add_action('init', [$this, 'load_textdomain']);
            add_action('template_redirect', [$this, 'render_maintenance_page'], 1);
            add_filter('rest_authentication_errors', [$this, 'restrict_rest_api'], 99);
            add_action('admin_bar_menu', [$this, 'add_admin_bar_indicator'], 100);
            add_action('wp_head', [$this, 'render_admin_bar_styles']);
            add_action('admin_head', [$this, 'render_admin_bar_styles']);
        }

        public function load_textdomain(): void {
            load_plugin_textdomain(
                'native-maintenance',
                false,
                dirname(plugin_basename(__FILE__)) . '/languages'
            );
        }

        private function is_login_or_register_page(): bool {
            global $pagenow;
            return in_array($pagenow, ['wp-login.php', 'wp-register.php'], true);
        }

        private function can_bypass_maintenance(): bool {
            $can_bypass = is_admin()
                || $this->is_login_or_register_page()
                || current_user_can('manage_options')
                || wp_doing_cron();

            /**
             * Filter whether the current request can bypass maintenance mode.
             *
             * @since 1.1.0
             *
             * @param bool $can_bypass Whether the user or request is allowed to bypass maintenance.
             */
            return (bool) apply_filters('native_maintenance_can_bypass', $can_bypass);
        }

        private function get_maintenance_title(): string {
            $title = __('Website Under Maintenance', 'native-maintenance');

            /**
             * Filter the HTML <title> of the maintenance page.
             *
             * @since 1.1.0
             *
             * @param string $title Maintenance page title.
             */
            return (string) apply_filters('native_maintenance_title', $title);
        }

        private function get_maintenance_message(): string {
            $default_message = sprintf(
                /* translators: 1: Home URL, 2: Site name */
                __('<h1>Website Under Maintenance</h1><p><a href="%1$s">%2$s</a> is currently undergoing scheduled maintenance.</p><p>We have got some exciting updates lined up for you. We will be back online shortly!</p><p>Thank you.</p>', 'native-maintenance'),
                esc_url(home_url('/')),
                esc_html(get_bloginfo('name'))
            );

            /**
             * Filter the HTML message displayed on the maintenance screen.
             *
             * @since 1.1.0
             *
             * @param string $default_message Maintenance HTML message.
             */
            $message = (string) apply_filters('native_maintenance_message', $default_message);

            return wp_kses_post($message);
        }

        private function get_retry_after(): int {
            /**
             * Filter the HTTP Retry-After header duration in seconds.
             *
             * @since 1.1.0
             *
             * @param int $seconds Duration in seconds (default 3600 / 1 hour).
             */
            return absint(apply_filters('native_maintenance_retry_after', 3600));
        }

        /**
         * Restrict unauthenticated REST API access while maintenance mode is active.
         *
         * @since 1.2.0
         *
         * @param \WP_Error|true|null $result Current authentication result.
         * @return \WP_Error|true|null
         */
        public function restrict_rest_api(\WP_Error|bool|null $result): \WP_Error|bool|null {
            if (is_wp_error($result) || $this->can_bypass_maintenance()) {
                return $result;
            }

            /**
             * Filter whether public REST API requests should be blocked during maintenance mode.
             *
             * @since 1.2.0
             *
             * @param bool $block_rest Whether to block unauthenticated REST API requests. Default true.
             */
            $block_rest = (bool) apply_filters('native_maintenance_block_rest_api', true);

            if (! $block_rest) {
                return $result;
            }

            return new \WP_Error(
                'rest_maintenance_mode',
                __('The website is currently undergoing scheduled maintenance.', 'native-maintenance'),
                ['status' => 503]
            );
        }

        public function render_maintenance_page(): void {
            if ($this->can_bypass_maintenance()) {
                return;
            }

            nocache_headers();

            $retry_after = $this->get_retry_after();
            if (! headers_sent() && $retry_after > 0) {
                header('Retry-After: ' . $retry_after);
            }

            /**
             * Filter the arguments passed to wp_die().
             *
             * @since 1.1.0
             *
             * @param array<string, mixed> $args Default wp_die() arguments.
             */
            $args = apply_filters(
                'native_maintenance_wp_die_args',
                [
                    'response'  => 503,
                    'back_link' => false,
                ]
            );

            wp_die(
                $this->get_maintenance_message(),
                esc_html($this->get_maintenance_title()),
                $args
            );
        }

        public function add_admin_bar_indicator(\WP_Admin_Bar $wp_admin_bar): void {
            if (! is_admin_bar_showing() || ! current_user_can('manage_options')) {
                return;
            }

            $wp_admin_bar->add_node(
                [
                    'id'    => 'native-maintenance-status',
                    'title' => '<span class="nm-dot" aria-hidden="true"></span>' . esc_html__('Maintenance Mode Active', 'native-maintenance'),
                    'href'  => admin_url('plugins.php'),
                    'meta'  => [
                        'title' => esc_attr__('Your site is currently hidden from visitors. Click to manage plugins.', 'native-maintenance'),
                    ],
                ]
            );
        }

        public function render_admin_bar_styles(): void {
            if (! is_admin_bar_showing() || ! current_user_can('manage_options')) {
                return;
            }
?>
            <style id="native-maintenance-admin-bar-css">
                #wpadminbar #wp-admin-bar-native-maintenance-status > .ab-item {
                    background-color: #d63638 !important;
                    color: #ffffff !important;
                    font-weight: 600;
                    display: flex;
                    align-items: center;
                    gap: 6px;
                }

                #wpadminbar #wp-admin-bar-native-maintenance-status:hover > .ab-item {
                    background-color: #b32d2e !important;
                    color: #ffffff !important;
                }

                #wpadminbar #wp-admin-bar-native-maintenance-status .nm-dot {
                    display: inline-block;
                    width: 8px;
                    height: 8px;
                    border-radius: 50%;
                    background-color: #ffffff;
                }
            </style>
<?php
        }
    }

    new Native_Maintenance();
}