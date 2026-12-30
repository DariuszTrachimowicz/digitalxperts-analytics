<?php
/**
 * Plugin Name: DigitalXperts Analytics
 * Plugin URI: https://licz.aixperts.pl/
 * Description: Połącz WordPress lub WooCommerce z panelem Licz. Sprawdzaj ruch, ścieżki zakupowe i odpowiedzi na ankiety po uzyskaniu zgody.
 * Version: 0.4.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Dariusz Trachimowicz
 * Author URI: https://d-x.pl/
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Update URI: https://github.com/DariuszTrachimowicz/digitalxperts-analytics
 */
defined( 'ABSPATH' ) || exit;

define( 'AXLICZ_VERSION', '0.4.0' );
define( 'AXLICZ_FILE', __FILE__ );
require_once __DIR__ . '/updates.php';
if ( is_admin() ) {
    require_once __DIR__ . '/admin.php';
}

add_action( 'before_woocommerce_init', static function () {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

function axlicz_validate( $input ) {
    $key = is_string( $input['key'] ?? null ) ? trim( $input['key'] ) : '';
    $mode = $input['mode'] ?? 'off';
    if ( ! in_array( $mode, array( 'off', 'banner', 'digital', 'complianz', 'custom' ), true ) ||
        ( ( $key !== '' || $mode !== 'off' ) && ! preg_match( '/^wp_[A-Za-z0-9_-]{32}$/D', $key ) ) ) {
        add_settings_error( 'axlicz', 'key', 'Niepoprawny klucz projektu WordPress. Pomiar wyłączony.' );
        return array( 'key' => '', 'mode' => 'off' );
    }
    return array( 'key' => $key, 'mode' => $mode );
}

add_action( 'admin_init', static function () {
    register_setting( 'axlicz', 'axlicz', array( 'type' => 'array', 'sanitize_callback' => 'axlicz_validate' ) );
} );
add_action( 'wp_enqueue_scripts', static function () {
    $cfg = get_option( 'axlicz' );
    if ( empty( $cfg['key'] ) || ! in_array( $cfg['mode'] ?? '', array( 'banner', 'digital', 'complianz', 'custom' ), true ) ||
        is_admin() || is_search() || current_user_can( 'edit_posts' ) || is_preview() || is_customize_preview() || is_feed() || post_password_required() ||
        current_user_can( 'manage_options' ) || current_user_can( 'manage_woocommerce' ) ) {
        return;
    }
    if ( 'digital' === $cfg['mode'] && ( ! defined( 'DIGITAL_ZGODY_FILE' ) || ! get_option( 'dxzg_wizard_completed_once' ) ) ) {
        return;
    }
    $page = is_front_page() ? 'home' : ( is_singular( 'post' ) || is_home() ? 'blog' : 'other' );
    $woo = function_exists( 'is_woocommerce' );
    $paid = '';
    if ( $woo ) {
        if ( is_account_page() || is_wc_endpoint_url( 'order-pay' ) ) {
            return;
        }
        if ( is_order_received_page() ) {
            $page = 'thanks';
            $order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
            $key = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';
            if ( $order instanceof WC_Order && $key && hash_equals( $order->get_order_key(), $key ) &&
                ( ! $order->get_customer_id() || (int) $order->get_customer_id() === get_current_user_id() ) &&
                $order->is_paid() && $order->get_date_paid() ) {
                // Stable event ID for reloads, without exposing the order number or checkout key.
                $paid = vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( wp_hash( 'licz|' . $cfg['key'] . '|' . $order->get_id() ), 4 ) );
            }
        } elseif ( is_checkout() ) {
            $page = 'checkout';
        } elseif ( is_cart() ) {
            $page = 'cart';
        } elseif ( is_product() ) {
            $page = 'product';
        } elseif ( is_shop() || is_product_taxonomy() ) {
            $page = 'shop';
        }
    }
    $endpoint = 'https://licz.aixperts.pl/api/wp/collect';
    if ( defined( 'AXLICZ_LOCAL' ) && AXLICZ_LOCAL === true && '127.0.0.1' === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
        $endpoint = 'http://127.0.0.1:8000/api/wp/collect';
    }
    $data = array(
        'key' => $cfg['key'], 'mode' => $cfg['mode'], 'page' => $page, 'endpoint' => $endpoint,
        'recorder' => plugins_url( 'record.min.js', __FILE__ ),
        'woo' => $woo, 'added' => $woo && did_action( 'woocommerce_add_to_cart' ) > 0, 'paid' => $paid,
        'privacy' => esc_url_raw( get_privacy_policy_url() ),
    );
    wp_enqueue_style( 'axlicz', plugins_url( 'banner.css', __FILE__ ), array(), AXLICZ_VERSION );
    wp_enqueue_script( 'axlicz', plugins_url( 'licz.js', __FILE__ ), array(), AXLICZ_VERSION, true );
    wp_add_inline_script( 'axlicz', 'window.axLiczConfig=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
} );
