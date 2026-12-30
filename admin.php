<?php
defined( 'ABSPATH' ) || exit;

function axlicz_admin_url( $page = 'digitalxperts-analytics' ) {
    return admin_url( 'admin.php?page=' . $page );
}

function axlicz_panel( $view ) {
    $host = wp_parse_url( home_url(), PHP_URL_HOST );
    $port = wp_parse_url( home_url(), PHP_URL_PORT );
    return 'https://licz.aixperts.pl/?wp=' . rawurlencode( $host . ( $port ? ':' . $port : '' ) ) . '&view=' . rawurlencode( $view );
}

add_action( 'admin_menu', static function () {
    $slug = 'digitalxperts-analytics';
    add_menu_page( 'DigitalXperts Analytics', 'DigitalXperts Analytics', 'manage_options', $slug, 'axlicz_admin', 'dashicons-chart-area', 41 );
    add_submenu_page( $slug, 'DigitalXperts Analytics', 'Kokpit', 'manage_options', $slug, 'axlicz_admin' );
    add_submenu_page( $slug, 'Ustawienia pomiaru', 'Ustawienia', 'manage_options', 'axlicz', 'axlicz_admin' );
    add_submenu_page( $slug, 'Test pomiaru', 'Diagnostyka', 'manage_options', 'axlicz-test', 'axlicz_admin' );
} );

add_action( 'admin_menu', static function () {
    if ( 'options-general.php' === $GLOBALS['pagenow'] && 'axlicz' === ( $_GET['page'] ?? '' ) && current_user_can( 'manage_options' ) ) {
        wp_safe_redirect( axlicz_admin_url( 'axlicz' ) );
        exit;
    }
} );

add_filter( 'plugin_action_links_' . plugin_basename( AXLICZ_FILE ), static function ( $links ) {
    if ( current_user_can( 'manage_options' ) ) {
        array_unshift( $links, '<a href="' . esc_url( axlicz_admin_url() ) . '">Kokpit</a>', '<a href="' . esc_url( axlicz_admin_url( 'axlicz' ) ) . '">Ustawienia</a>' );
    }
    return $links;
} );
add_action( 'admin_head-plugins.php', static function () {
    echo '<style>tr[data-plugin="licz-aixperts/licz-aixperts.php"] .plugin-title strong{display:flex;align-items:center;gap:9px}tr[data-plugin="licz-aixperts/licz-aixperts.php"] .plugin-title strong:before{content:"";flex:none;width:34px;height:34px;background:url("' . esc_url( plugins_url( 'assets/icon-128x128.png', AXLICZ_FILE ) ) . '") center/contain no-repeat}</style>';
} );

function axlicz_status( $cfg ) {
    $mode = $cfg['mode'] ?? 'off';
    $modes = array( 'digital' => 'DigitalXperts Zgody', 'complianz' => 'Complianz', 'banner' => 'Baner Licz', 'custom' => 'Własna integracja' );
    if ( ! isset( $modes[ $mode ] ) ) {
        return array( 'Pomiar wyłączony', 'Wybierz sposób obsługi zgody w ustawieniach.' );
    }
    if ( ! preg_match( '/^wp_[A-Za-z0-9_-]{32}$/D', $cfg['key'] ?? '' ) ) {
        return array( 'Brak klucza', 'Skopiuj klucz projektu z sekcji Instalacja w Licz.' );
    }
    if ( 'complianz' === $mode && ! defined( 'cmplz_version' ) && ! defined( 'CMPLZ_VERSION' ) && ! function_exists( 'cmplz_has_consent' ) ) {
        return array( 'Sprawdź integrację', 'Nie wykryto Complianz. Pomiar czeka na sygnał zgody.' );
    }
    if ( 'digital' === $mode && ( ! defined( 'DIGITAL_ZGODY_FILE' ) || ! get_option( 'dxzg_wizard_completed_once' ) ) ) {
        return array( 'Pomiar zablokowany', 'Włącz Menedżer zgód i ukończ jego kreator.' );
    }
    return array( 'Pomiar po zgodzie', $modes[ $mode ] . ' · Sprawdź odbiór zdarzeń w sekcji Na żywo.' );
}

add_action( 'wp_dashboard_setup', static function () {
    if ( current_user_can( 'manage_options' ) ) {
        wp_add_dashboard_widget( 'axlicz-summary', 'DigitalXperts Analytics', static function () {
            list( $state, $hint ) = axlicz_status( get_option( 'axlicz', array() ) );
            echo '<p><strong>' . esc_html( $state ) . '</strong><br>' . esc_html( $hint ) . '</p><a class="button button-primary" href="' . esc_url( axlicz_admin_url() ) . '">Otwórz kokpit</a> <a class="button" rel="noreferrer" target="_blank" href="' . esc_url( axlicz_panel( 'live' ) ) . '">Na żywo ↗</a>';
        }, null, null, 'normal', 'high' );
    }
} );

add_action( 'admin_enqueue_scripts', static function ( $hook ) {
    if ( has_action( $hook, 'axlicz_admin' ) ) {
        wp_enqueue_style( 'axlicz-admin', plugins_url( 'admin.css', AXLICZ_FILE ), array(), AXLICZ_VERSION );
    }
} );

function axlicz_admin() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $cfg = get_option( 'axlicz', array() );
    $page = $_GET['page'] ?? '';
    list( $state, $hint ) = axlicz_status( $cfg );
    ?>
    <div class="wrap axdash">
        <h1><img alt="" width="44" height="44" src="<?php echo esc_url( plugins_url( 'assets/icon-128x128.png', AXLICZ_FILE ) ); ?>">DigitalXperts Analytics</h1>
        <nav aria-label="DigitalXperts Analytics">
        <?php foreach ( array( 'digitalxperts-analytics' => 'Kokpit', 'axlicz' => 'Ustawienia', 'axlicz-test' => 'Diagnostyka' ) as $slug => $label ) : ?>
            <a href="<?php echo esc_url( axlicz_admin_url( $slug ) ); ?>" <?php if ( $page === $slug ) echo 'aria-current="page"'; ?>><?php echo esc_html( $label ); ?></a>
        <?php endforeach; ?>
        </nav>
        <?php settings_errors(); ?>
        <?php if ( 'axlicz' === $page ) : ?>
            <section><h2>Połączenie z Licz</h2><?php require __DIR__ . '/settings.php'; ?></section>
        <?php elseif ( 'axlicz-test' === $page ) : ?>
            <section><h2>Sprawdź, czy dane docierają do Licz</h2>
            <p><strong><?php echo esc_html( $state ); ?></strong> · <?php echo esc_html( $hint ); ?></p>
            <ol>
                <li>W ustawieniach sprawdź klucz i baner. Odśwież pamięć podręczną witryny.</li>
                <li>Otwórz witrynę w prywatnym oknie bez logowania. Wtyczka pomija administratorów, redaktorów i kierowników sklepu.</li>
                <li>Odmów zgody. W narzędziach przeglądarki sprawdź, czy nie ma żądań do /api/wp/collect.</li>
                <li>Włącz statystyki. Przejdź do kolejnej strony i sprawdź sesję w Licz. Oznacz ją jako testową.</li>
                <li>Wycofaj zgodę. Sprawdź, czy kolejne kliknięcia przestały trafiać do Licz.</li>
            </ol>
            <a class="button button-primary" target="_blank" rel="noreferrer" href="<?php echo esc_url( axlicz_panel( 'live' ) ); ?>">Na żywo ↗</a>
            <a class="button" target="_blank" rel="noreferrer" href="<?php echo esc_url( axlicz_panel( 'quality' ) ); ?>">Jakość pomiaru ↗</a></section>
            <section><h2>Aktualizacje GitHub</h2><?php axlicz_update_status(); ?></section>
        <?php else : ?>
            <section class="axstate">
                <div><small><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?> · <?php echo class_exists( 'WooCommerce' ) ? 'WooCommerce' : 'WordPress'; ?></small>
                <h2><?php echo esc_html( $state ); ?></h2><p><?php echo esc_html( $hint ); ?></p></div>
                <a href="<?php echo esc_url( axlicz_admin_url( 'axlicz' ) ); ?>">Ustawienia pomiaru →</a>
            </section>
            <?php require_once __DIR__ . '/report.php'; axlicz_report( $cfg ); ?>
            <h2>Obsługa witryny</h2>
            <div class="axcards">
            <?php
            $cards = array(
                array( 'admin-settings', 'Połączenie i zgoda', 'Ustaw klucz projektu i wybierz baner.', axlicz_admin_url( 'axlicz' ) ),
                array( 'yes-alt', 'Diagnostyka', 'Przetestuj pomiar i sprawdź aktualizacje.', axlicz_admin_url( 'axlicz-test' ) ),
            );
            if ( defined( 'DIGITAL_ZGODY_FILE' ) && current_user_can( 'manage_privacy' ) ) {
                $cards[] = array( 'shield', 'Menedżer zgód', 'Sprawdź kategorię Statystyki i baner.', axlicz_admin_url( 'digital-zgody' ) . '#dashboard' );
            }
            foreach ( $cards as $card ) {
                axlicz_card( ...$card );
            }
            ?>
            </div>
            <h2>Analizy i narzędzia w Licz</h2>
            <p>Otworzysz projekt tej domeny w nowej karcie. Wymagane jest konto z dostępem do projektu.</p>
            <div class="axcards">
            <?php
            foreach ( array(
                'overview' => array( 'chart-bar', 'Pulpit', 'Zobacz ruch i wyniki dla wybranego okresu.' ),
                'live' => array( 'visibility', 'Na żywo', 'Sprawdź ostatnie wizyty i zdarzenia.' ),
                'poll' => array( 'feedback', 'Ankiety', 'Utwórz pytanie i przejrzyj odpowiedzi.' ),
                'maps' => array( 'location-alt', 'Mapy cieplne', 'Zobacz kliknięcia i zasięg przewijania.' ),
                'recordings' => array( 'controls-play', 'Nagrania', 'Odtwórz sesje z dodatkową zgodą.' ),
                'settings' => array( 'admin-generic', 'Moduły pomiarowe', 'Włącz ankiety, mapy lub nagrania.' ),
                'conversions' => array( 'flag', 'Cele i konwersje', 'Sprawdź działania i etapy zakupów.' ),
                'sessions' => array( 'list-view', 'Sesje', 'Prześledź wizyty i oznacz własne testy.' ),
                'report' => array( 'media-document', 'Raporty', 'Podsumuj wyniki projektu.' ),
            ) as $view => $item ) {
                axlicz_card( $item[0], $item[1], $item[2], axlicz_panel( $view ), true );
            }
            ?>
            </div>
        <?php endif; ?>
        <footer>DigitalXperts Analytics <?php echo esc_html( AXLICZ_VERSION ); ?> · Autor <a href="https://d-x.pl/" rel="noreferrer">Dariusz Trachimowicz</a> · <a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>">Wtyczki</a></footer>
    </div>
    <?php
}

function axlicz_card( $icon, $label, $note, $url, $external = false ) {
    ?>
    <a href="<?php echo esc_url( $url ); ?>" <?php if ( $external ) echo 'target="_blank" rel="noreferrer"'; ?>>
        <span aria-hidden="true" class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>"></span>
        <span><strong><?php echo esc_html( $label ); ?></strong><?php echo esc_html( $note ); ?></span>
        <span aria-hidden="true"><?php echo $external ? '↗' : '→'; ?></span>
    </a>
    <?php
}
