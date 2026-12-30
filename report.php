<?php
defined( 'ABSPATH' ) || exit;

function axlicz_summary( $key, $secret, $site, $headers ) {
    $res = wp_safe_remote_get( 'https://licz.aixperts.pl/api/wp/summary', array(
        'timeout' => 5, 'redirection' => 0, 'limit_response_size' => 65536,
        'headers' => $headers + array( 'X-Licz-Site' => $site, 'X-Licz-Project' => $key, 'X-Licz-Report' => $secret ),
    ) );
    return 200 === wp_remote_retrieve_response_code( $res ) ? json_decode( wp_remote_retrieve_body( $res ), true ) : null;
}

function axlicz_week( $key, $secret, $site, $span = 7 ) {
    $id = 'axlicz_w2_' . $span . '_' . hash( 'sha256', $site . '|' . $key . '|' . $secret );
    $cached = get_transient( $id );
    if ( false !== $cached ) return $cached;
    $data = axlicz_summary( $key, $secret, $site, array( 'X-Licz-Days' => (string) $span ) );
    if ( ! in_array( $data['version'] ?? 0, array( 1, 2 ), true ) || ! is_string( $data['zone'] ?? null ) ||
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
    if ( 2 === $data['version'] && ! axlicz_valid_insights( $data ) ) return null;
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
    $span = isset( $_GET['days'] ) && in_array( $_GET['days'], array( '7', '30', '90' ), true ) ? (int) $_GET['days'] : 7;
    $data = axlicz_week( $key, $secret, $site, $span );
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
    if ( 2 === $data['version'] ) axlicz_insights( $data, $span, $cfg );
}

function axlicz_valid_insights( $data ) {
    $counts = static function ( $row, $keys ) {
        foreach ( explode( ' ', $keys ) as $k ) if ( ! is_int( $row[$k] ?? null ) || $row[$k] < 0 ) return false;
        return true;
    };
    foreach ( array( 'current', 'previous', 'weekly', 'prior_week' ) as $period ) {
        $row = $data[$period] ?? array();
        if ( ! $counts( $row, 'sessions views events reads completed shop faults bursts' ) ) return false;
        foreach ( array( 'start', 'end' ) as $k ) if ( ! is_string( $row[$k] ?? null ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $row[$k] ) ) return false;
    }
    if ( ! is_string( $data['first'] ?? null ) || ! is_string( $data['detail_start'] ?? null ) ||
        ! is_array( $data['posts'] ?? null ) || ! is_array( $data['elements'] ?? null ) ) return false;
    foreach ( $data['posts'] as $r ) if ( ! $counts( $r, 'post views sessions shop d25 d50 d75 d100' ) ||
        ! $r['post'] || $r['views'] < max( $r['sessions'], $r['shop'], $r['d25'] ) || $r['d25'] < $r['d50'] ||
        $r['d50'] < $r['d75'] || $r['d75'] < $r['d100'] ) return false;
    foreach ( $data['elements'] as $r ) if ( ! $counts( $r, 'seen hits' ) || $r['hits'] > $r['seen'] ||
        ! in_array( $r['kind'] ?? '', array( 'image', 'product', 'link', 'banner', 'button' ), true ) ) return false;
    return ! isset( $data['ai'] ) || ( is_string( $data['ai']['answer'] ?? null ) && is_int( $data['ai']['created'] ?? null ) );
}

function axlicz_insights( $data, $span, $cfg ) {
    $week = $data['weekly'];
    $prior = $data['prior_week'];
    $old = $data['previous'];
    $new = $data['current'];
    $range = static function ( $r ) { return esc_html( $r['start'] . ' – ' . $r['end'] ); };
    $rate = static function ( $n, $base ) { return $base ? esc_html( number_format_i18n( 100 * $n / $base, 1 ) ) . '%' : '–'; };
    $alerts = array();
    if ( $data['first'] && $data['first'] <= $prior['start'] && $prior['sessions'] >= 20 && $week['sessions'] <= 0.7 * $prior['sessions'] )
        $alerts[] = 'Spadek ruchu o co najmniej 30% w porównaniu z poprzednimi 7 dniami. Sprawdź źródła ruchu i działanie zgód.';
    if ( $week['faults'] ) $alerts[] = 'Odsłony z błędem JavaScript – ' . $week['faults'] . '. Sprawdź stronę na telefonie i komputerze.';
    if ( $week['bursts'] ) $alerts[] = 'Odsłony z serią szybkich kliknięć – ' . $week['bursts'] . '. Sprawdź, czy przyciski reagują od razu.';
    if ( $week['reads'] >= 20 && ! $week['shop'] && ! empty( $cfg['shop'] ) ) $alerts[] = 'Brak kliknięć do sklepu. Sprawdź domenę i położenie odnośników w artykułach.';
    ?>
    <section class="axweek axinsights">
        <h2>Raport tygodniowy</h2>
        <p><?php echo $range( $week ); ?> · 7 pełnych dni · <?php echo (int) $week['sessions']; ?> sesji · <?php echo (int) $week['views']; ?> odsłon · <?php echo (int) $week['shop']; ?> odsłon z kliknięciem do sklepu</p>
        <?php foreach ( $alerts as $alert ) : ?><p class="axalert"><?php echo esc_html( $alert ); ?></p><?php endforeach; ?>
        <?php if ( ! $week['sessions'] ) : ?><p>Brak sesji z zakończonych dni. Dzisiejszy ruch widać na wykresie powyżej.</p>
        <?php elseif ( ! $alerts ) : ?><p>Brak wykrytych sygnałów problemów. Alert spadku wymaga przynajmniej 20 sesji w poprzednim tygodniu i pełnej historii.</p><?php endif; ?>
        <?php if ( ! empty( $data['ai'] ) ) : ?>
            <details open><summary>Rekomendacje AI · <?php echo esc_html( wp_date( 'd.m.Y', $data['ai']['created'] ) ); ?></summary><p><?php echo nl2br( esc_html( $data['ai']['answer'] ) ); ?></p></details>
        <?php else : ?><p><a href="<?php echo esc_url( axlicz_panel( 'codex' ) ); ?>" rel="noreferrer">Analityk Codex w Licz</a> · Aby otrzymywać rekomendacje AI, włącz moduł GPT i ustaw harmonogram. Powyższe alerty działają niezależnie.</p><?php endif; ?>
    </section>
    <section class="axweek axinsights" id="axperiod">
        <h2>Porównanie okresów</h2>
        <nav aria-label="Długość okresu"><?php foreach ( array( 7, 30, 90 ) as $n ) : ?>
            <a class="button <?php if ( $span === $n ) echo 'button-primary'; ?>" <?php if ( $span === $n ) echo 'aria-current="true"'; ?> href="<?php echo esc_url( axlicz_admin_url() . '&days=' . $n . '#axperiod' ); ?>"><?php echo (int) $n; ?> dni</a>
        <?php endforeach; ?></nav>
        <p>Teraz · <?php echo $range( $new ); ?> (z dzisiaj)<br>Poprzednio · <?php echo $range( $old ); ?></p>
        <?php $full = $data['first'] && $data['first'] <= $old['start'];
        if ( ! $full ) : ?><p>Niepełna historia. Podajemy dostępne sumy bez wyliczania zmiany.</p><?php endif; ?>
        <table><thead><tr><th>Wskaźnik</th><th>Teraz</th><th>Wcześniej</th><th>Zmiana</th></tr></thead><tbody>
        <?php foreach ( array( 'sessions' => 'Sesje', 'views' => 'Odsłony', 'reads' => 'Odsłony wpisów', 'completed' => 'Do końca wpisu', 'shop' => 'Do sklepu' ) as $key => $label ) : ?>
            <tr><th scope="row"><?php echo esc_html( $label ); ?></th><td><?php echo (int) $new[$key]; ?></td><td><?php echo (int) $old[$key]; ?></td>
            <td><?php echo $full ? $rate( $new[$key] - $old[$key], $old[$key] ) : '–'; ?></td></tr>
        <?php endforeach; ?></tbody></table>
        <p class="description">„Do sklepu” liczy odsłony z kliknięciem odnośnika do sklepu. Każda odsłona liczy się raz. Zakup wymaga osobnego potwierdzenia.</p>
    </section>
    <section class="axweek axinsights">
        <h2>Ranking artykułów</h2>
        <p>Od <?php echo esc_html( $data['detail_start'] ); ?> · do 20 najczęściej wyświetlanych wpisów w okresie retencji sesji. Progi pokazują zasięg przewijania treści.</p>
        <?php if ( empty( $cfg['insights'] ) ) : ?><a href="<?php echo esc_url( axlicz_admin_url( 'axlicz' ) ); ?>">Skonfiguruj pomiar treści</a>
        <?php elseif ( ! $data['posts'] ) : ?><p>Brak pomiarów wpisów. Starsze odsłony nie mają numeru artykułu.</p><?php endif; ?>
        <?php foreach ( $data['posts'] as $post ) :
            $id = $post['post'];
            $public = 'post' === get_post_type( $id ) && 'publish' === get_post_status( $id ) && ! post_password_required( $id );
            ?>
            <details><summary><?php echo esc_html( $public ? get_the_title( $id ) : 'Wpis #' . $id ); ?>
                <small><?php echo (int) $post['views']; ?> odsłon · <?php echo (int) $post['sessions']; ?> sesji · do sklepu <?php echo (int) $post['shop']; ?> (<?php echo $rate( $post['shop'], $post['views'] ); ?>)</small></summary>
                <div class="axdepth"><?php foreach ( array( 25, 50, 75, 100 ) as $depth ) : ?>
                    <span><?php echo (int) $depth; ?>%</span><meter min="0" max="<?php echo max( 1, $post['views'] ); ?>" value="<?php echo (int) $post[ 'd' . $depth ]; ?>"></meter>
                    <span><?php echo (int) $post[ 'd' . $depth ]; ?> odsłon</span>
                <?php endforeach; ?></div>
                <?php if ( $public ) : ?><a target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( get_permalink( $id ) . '#axlicz-map' ); ?>">Mapa kliknięć na wpisie · 7 dni</a><?php endif; ?>
            </details>
        <?php endforeach; ?>
        <h2>Skuteczność elementów</h2>
        <p>Udział odsłon z kliknięciem wśród odsłon, na których pokazano dany typ elementu.</p>
        <?php if ( $data['elements'] ) : ?>
            <table><thead><tr><th>Element</th><th>Widoczny</th><th>Kliknięty</th><th>CTR</th></tr></thead><tbody>
            <?php $labels = array( 'image' => 'Zdjęcie', 'product' => 'Produkt', 'banner' => 'Baner', 'button' => 'Przycisk', 'link' => 'Link' );
            foreach ( $data['elements'] as $item ) : ?>
                <tr><th scope="row"><?php echo esc_html( $labels[ $item['kind'] ] ); ?></th><td><?php echo (int) $item['seen']; ?></td><td><?php echo (int) $item['hits']; ?></td><td><?php echo $rate( $item['hits'], $item['seen'] ); ?></td></tr>
            <?php endforeach; ?></tbody></table>
        <?php else : ?><p>Brak danych o widoczności.</p><?php endif; ?>
    </section>
    <?php
}
