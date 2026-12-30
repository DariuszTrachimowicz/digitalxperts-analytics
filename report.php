<?php
defined( 'ABSPATH' ) || exit;

function axlicz_week( $key, $secret, $site ) {
    $id = 'axlicz_week_' . hash( 'sha256', $site . '|' . $key . '|' . $secret );
    $cached = get_transient( $id );
    if ( false !== $cached ) return $cached;
    $res = wp_safe_remote_get( 'https://licz.aixperts.pl/api/wp/summary', array(
        'timeout' => 4, 'redirection' => 0, 'limit_response_size' => 8192,
        'headers' => array( 'X-Licz-Site' => $site, 'X-Licz-Project' => $key, 'X-Licz-Report' => $secret ),
    ) );
    if ( 200 !== wp_remote_retrieve_response_code( $res ) ) return null;
    $data = json_decode( wp_remote_retrieve_body( $res ), true );
    if ( 1 !== ( $data['version'] ?? 0 ) || ! is_string( $data['zone'] ?? null ) ||
        ! is_array( $data['days'] ?? null ) || count( $data['days'] ) !== 7 ) return null;
    try {
        $day = new DateTimeImmutable( 'today', new DateTimeZone( $data['zone'] ) );
    } catch ( Exception $e ) {
        return null;
    }
    foreach ( array_values( $data['days'] ) as $i => $row ) {
        if ( ( $row['date'] ?? '' ) !== $day->modify( ( $i - 6 ) . ' days' )->format( 'Y-m-d' ) ) return null;
        foreach ( array( 'sessions', 'views', 'events' ) as $metric ) {
            if ( ! is_int( $row[$metric] ?? null ) || $row[$metric] < 0 ) return null;
        }
    }
    $data['time'] = time();
    set_transient( $id, $data, min( 300, max( 1, $day->modify( '+1 day' )->getTimestamp() - time() ) ) );
    return $data;
}

function axlicz_report( $cfg ) {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $key = $cfg['key'] ?? '';
    $secret = defined( 'AXLICZ_REPORT_KEY' ) ? AXLICZ_REPORT_KEY : get_option( 'axlicz_report_key', '' );
    $site = untrailingslashit( home_url() );
    echo '<section class="axweek"><h2>Ruch z ostatnich 7 dni</h2>';
    if ( ! is_string( $secret ) || ! preg_match( '/^[a-f0-9]{64}$/D', $secret ) || ! preg_match( '/^wp_[A-Za-z0-9_-]{32}$/D', $key ) ) {
        echo '<p>Podgląd wymaga osobnego dostępu do raportów. Administrator Licz może połączyć tę witrynę. Publiczny klucz pomiaru służy wyłącznie do wysyłania zdarzeń.</p></section>';
        return;
    }
    $data = axlicz_week( $key, $secret, $site );
    if ( ! $data ) {
        echo '<p role="status">Raport jest niedostępny. Sprawdź połączenie z Licz, domenę i uprawnienia do raportu.</p></section>';
        return;
    }
    $days = $data['days'];
    $sessions = array_sum( array_column( $days, 'sessions' ) );
    $views = array_sum( array_column( $days, 'views' ) );
    $events = array_sum( array_column( $days, 'events' ) );
    $metrics = array( 'Sesje' => $sessions, 'Odsłony' => $views, 'Zdarzenia' => $events );
    $max = max( 1, max( array_column( $days, 'views' ) ), max( array_column( $days, 'sessions' ) ) );
    ?>
    <p>Łącznie z dzisiaj · <?php echo esc_html( $data['zone'] ); ?> · Pobrano <?php echo esc_html( wp_date( 'd.m.Y H:i', $data['time'], new DateTimeZone( $data['zone'] ) ) ); ?></p>
    <dl><?php foreach ( $metrics as $label => $value ) : ?>
        <div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( number_format_i18n( $value ) ); ?></dd></div>
    <?php endforeach; ?></dl>
    <?php if ( ! $sessions ) : ?>
        <p>W tym okresie nie zarejestrowano sesji objętych raportem.</p>
    <?php else : ?>
        <div class="axlegend"><span>Sesje</span><span>Odsłony</span></div>
        <div class="axplot" aria-hidden="true">
        <?php foreach ( $days as $row ) : ?>
            <div><div class="axpair">
            <?php foreach ( array( 'sessions', 'views' ) as $metric ) : ?>
                <div style="height:<?php echo (int) ceil( $row[$metric] * 100 / $max ); ?>%" title="<?php echo esc_attr( $row[$metric] ); ?>"><b><?php echo esc_html( $row[$metric] ); ?></b></div>
            <?php endforeach; ?>
            </div><span><?php echo esc_html( substr( $row['date'], 8 ) . '.' . substr( $row['date'], 5, 2 ) ); ?></span></div>
        <?php endforeach; ?>
        </div>
        <details><summary>Dane dzienne</summary>
            <table><thead><tr><th>Data</th><th>Sesje</th><th>Odsłony</th><th>Zdarzenia</th></tr></thead><tbody>
            <?php foreach ( $days as $row ) : ?>
                <tr><th scope="row"><?php echo esc_html( substr( $row['date'], 8 ) . '.' . substr( $row['date'], 5, 2 ) ); ?></th>
                <?php foreach ( array( 'sessions', 'views', 'events' ) as $metric ) : ?><td><?php echo esc_html( number_format_i18n( $row[$metric] ) ); ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
            </tbody></table>
        </details>
    <?php endif; ?>
    <p class="description">Pomiar po zgodzie. Raport pomija wykluczone sesje testowe. Odświeżanie co 5 minut przy otwarciu kokpitu.</p>
    </section>
    <?php
}
