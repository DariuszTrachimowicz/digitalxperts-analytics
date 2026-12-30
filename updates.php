<?php
defined( 'ABSPATH' ) || exit;

const AXLICZ_REPO = 'DariuszTrachimowicz/digitalxperts-analytics';

function axlicz_release() {
    $cached = get_site_transient( 'axlicz_release' );
    if ( false !== $cached ) {
        return $cached;
    }
    $response = wp_safe_remote_get( 'https://api.github.com/repos/' . AXLICZ_REPO . '/releases/latest', array(
        'timeout' => 6, 'redirection' => 0, 'limit_response_size' => 262144,
        'user-agent' => 'DigitalXperts-Analytics/' . AXLICZ_VERSION,
    ) );
    $release = array( 'checked' => time() );
    if ( 200 === wp_remote_retrieve_response_code( $response ) ) {
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        $tag = $data['tag_name'] ?? '';
        if ( is_string( $tag ) && preg_match( '/^v[0-9]+\.[0-9]+\.[0-9]+$/D', $tag ) &&
            false === ( $data['draft'] ?? true ) && false === ( $data['prerelease'] ?? true ) &&
            203519454 === ( $data['author']['id'] ?? null ) && is_array( $data['assets'] ?? null ) ) {
            $version = substr( $tag, 1 );
            $url = 'https://github.com/' . AXLICZ_REPO . '/releases/download/' . $tag . '/licz-aixperts-' . $version . '.zip';
            foreach ( $data['assets'] as $asset ) {
                if ( $url === ( $asset['browser_download_url'] ?? '' ) && is_string( $asset['digest'] ?? null ) &&
                    preg_match( '/^sha256:([a-f0-9]{64})$/D', $asset['digest'], $match ) ) {
                    $release += array( 'version' => $version, 'package' => $url, 'sha256' => $match[1] );
                    break;
                }
            }
        }
    }
    set_site_transient( 'axlicz_release', $release, isset( $release['version'] ) ? 6 * HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS );
    return $release;
}

function axlicz_metadata() {
    $assets = plugins_url( 'assets/', AXLICZ_FILE );
    return array(
        'slug' => 'licz-aixperts', 'version' => AXLICZ_VERSION, 'requires' => '6.4', 'requires_php' => '7.4', 'tested' => '7.2',
        'url' => 'https://licz.aixperts.pl/',
        'icons' => array( '1x' => $assets . 'icon-128x128.png', '2x' => $assets . 'icon-256x256.png' ),
        'banners' => array( 'low' => $assets . 'banner-772x250.png', 'high' => $assets . 'banner-1544x500.png' ),
    );
}

add_filter( 'update_plugins_github.com', static function ( $update, $data, $file ) {
    if ( plugin_basename( AXLICZ_FILE ) !== $file ) {
        return $update;
    }
    $info = axlicz_metadata();
    $release = axlicz_release();
    if ( isset( $release['version'] ) && version_compare( $release['version'], AXLICZ_VERSION, '>' ) ) {
        $info['version'] = $release['version'];
        $info['package'] = $release['package'];
        $info['url'] = 'https://github.com/' . AXLICZ_REPO . '/releases/tag/v' . $release['version'];
    }
    return $info;
}, 10, 3 );

add_filter( 'upgrader_pre_download', static function ( $reply, $package, $upgrader, $extra ) {
    if ( ( $extra['plugin'] ?? '' ) !== plugin_basename( AXLICZ_FILE ) &&
        0 !== strpos( (string) $package, 'https://github.com/' . AXLICZ_REPO . '/releases/download/' ) ) {
        return $reply;
    }
    if ( is_wp_error( $reply ) ) {
        return $reply;
    }
    $release = axlicz_release();
    if ( empty( $release['package'] ) || $package !== $release['package'] || ! version_compare( $release['version'], AXLICZ_VERSION, '>' ) ) {
        return new WP_Error( 'axlicz_source', 'Nie potwierdzono wydania DigitalXperts Analytics w GitHubie.' );
    }
    $file = download_url( $package, 60 );
    if ( is_wp_error( $file ) ) {
        return $file;
    }
    if ( ! hash_equals( $release['sha256'], (string) hash_file( 'sha256', $file ) ) ) {
        wp_delete_file( $file );
        return new WP_Error( 'axlicz_hash', 'Niezgodna suma SHA-256 paczki DigitalXperts Analytics.' );
    }
    return $file;
}, 99, 4 );

add_filter( 'plugin_row_meta', static function ( $meta, $file ) {
    if ( plugin_basename( AXLICZ_FILE ) === $file && current_user_can( 'install_plugins' ) &&
        false === strpos( implode( '', $meta ), 'plugin-information' ) ) {
        $meta[] = '<a class="thickbox open-plugin-details-modal" data-title="DigitalXperts Analytics" href="' .
            esc_url( network_admin_url( 'plugin-install.php?tab=plugin-information&plugin=licz-aixperts&TB_iframe=true&width=600&height=550' ) ) . '">Zobacz szczegóły</a>';
    }
    return $meta;
}, 10, 2 );

add_filter( 'plugins_api', static function ( $result, $action, $args ) {
    if ( 'plugin_information' !== $action || 'licz-aixperts' !== ( $args->slug ?? '' ) ) {
        return $result;
    }
    $info = axlicz_metadata();
    $release = get_site_transient( 'axlicz_release' );
    if ( isset( $release['version'] ) && version_compare( $release['version'], AXLICZ_VERSION, '>' ) ) {
        $info['version'] = $release['version'];
        $info['download_link'] = $release['package'];
    }
    $info['name'] = 'DigitalXperts Analytics';
    $info['author'] = '<a href="https://d-x.pl/">Dariusz Trachimowicz</a>';
    $info['homepage'] = $info['url'];
    $info['sections'] = require __DIR__ . '/details.php';
    return (object) $info;
}, 99, 3 );

add_action( 'admin_post_axlicz_check', static function () {
    if ( ! current_user_can( 'update_plugins' ) ) {
        wp_die( 'Brak uprawnień.' );
    }
    check_admin_referer( 'axlicz_check' );
    delete_site_transient( 'axlicz_release' );
    axlicz_release();
    delete_site_transient( 'update_plugins' );
    wp_update_plugins();
    wp_safe_redirect( admin_url( 'admin.php?page=axlicz-test' ) );
    exit;
} );

function axlicz_update_status() {
    $release = get_site_transient( 'axlicz_release' );
    echo '<p>Zainstalowano ' . esc_html( AXLICZ_VERSION ) . '. ';
    if ( ! $release ) {
        echo 'Brak aktualnego wyniku sprawdzenia.';
    } elseif ( empty( $release['version'] ) ) {
        echo 'Nie udało się potwierdzić wydania w GitHubie. Wtyczka nadal działa.';
    } else {
        echo 'Najnowsze potwierdzone wydanie ' . esc_html( $release['version'] ) . '. ';
        if ( version_compare( $release['version'], AXLICZ_VERSION, '>' ) ) {
            echo '<a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">Przejdź do aktualizacji</a>';
        }
    }
    echo '</p>';
    if ( current_user_can( 'update_plugins' ) ) {
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="axlicz_check">';
        wp_nonce_field( 'axlicz_check' );
        submit_button( 'Sprawdź teraz', 'secondary', 'submit', false );
        echo '</form>';
    }
}
