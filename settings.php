<?php defined( 'ABSPATH' ) || exit; ?>
        <p>W <a href="https://licz.aixperts.pl/" rel="noreferrer">panelu Licz</a> dodaj projekt WordPress dla domeny <strong><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></strong>. Skopiuj klucz z sekcji „Instalacja”.</p>
        <form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post">
            <?php settings_fields( 'axlicz' ); ?>
            <p><label for="axlicz-key"><strong>Publiczny klucz projektu</strong></label></p>
            <input id="axlicz-key" class="regular-text" type="text" name="axlicz[key]" value="<?php echo esc_attr( $cfg['key'] ?? '' ); ?>" autocomplete="off" maxlength="35" placeholder="wp_…">
            <fieldset><legend><h2>Obsługa zgody</h2></legend>
                <?php foreach ( array( 'off' => 'Pomiar wyłączony', 'banner' => 'Własny baner Licz z opcją wycofania zgody', 'digital' => 'DigitalXperts – Menedżer zgód (statystyki)', 'complianz' => 'Complianz – zgoda na statystyki', 'custom' => 'Własna integracja z banerem zgody' ) as $id => $label ) : ?>
                    <p><label><input type="radio" name="axlicz[mode]" value="<?php echo esc_attr( $id ); ?>" <?php checked( $cfg['mode'] ?? 'off', $id ); ?>> <?php echo esc_html( $label ); ?></label></p>
                <?php endforeach; ?>
            </fieldset>
            <p>W trybie DigitalXperts pomiar wymaga aktywnej kategorii „Statystyki” i zgody na bieżącą wersję polityki. Dodaj Licz do opisu tej kategorii i poproś o nowy wybór po zmianie zakresu.</p>
            <p>Własna integracja wymaga wywołania <code>window.liczConsent(true)</code> po zgodzie na statystyki i <code>window.liczConsent(false)</code> po odmowie lub wycofaniu. Ustaw zgodę także przy ponownym wejściu na stronę.</p>
            <p>Baner Licz steruje wyłącznie tym pomiarem. Jeśli masz już baner, wybierz jego integrację. Po zmianach odśwież pamięć podręczną witryny.</p>
            <?php submit_button( 'Zapisz zmiany' ); ?>
        </form>
