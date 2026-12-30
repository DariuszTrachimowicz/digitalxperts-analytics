<?php
defined( 'ABSPATH' ) || exit;
return array(
    'description' => '<h3>Co robią odwiedzający po wejściu na stronę?</h3>
    <p>DigitalXperts Analytics łączy WordPress z panelem <a href="https://licz.aixperts.pl/">Licz</a>. Zobacz, które działania prowadzą do kontaktu lub zakupu. Do korzystania z wyników potrzebujesz konta i projektu w Licz.</p>
    <ul><li><strong>Ruch i cele.</strong> Sprawdzaj wizyty, typy stron, urządzenia, przewijanie i kliknięcia w telefon lub e-mail.</li>
    <li><strong>WooCommerce.</strong> Śledź drogę od produktu przez koszyk i kasę do potwierdzenia zapłaty. Bez kwot i numerów zamówień. Pomiar zależy od powrotu do sklepu i zgody kupującego.</li>
    <li><strong>Ankiety.</strong> Wpisz pytanie i opisy skali 1–5. Określ opóźnienie, liczbę odwiedzonych stron, urządzenie i miejsce wyświetlenia. Czytelnik może pominąć pytanie.</li>
    <li><strong>Mapy i nagrania.</strong> Po dodatkowym wyborze użytkownika sprawdzaj miejsca kliknięć i odtwarzaj uproszczony układ wizyty. Moduły są domyślnie wyłączone.</li></ul>
    <p>W kokpicie WordPressa skonfigurujesz połączenie, baner i diagnostykę. Kafelki otwierają wyniki i ustawienia modułów w Licz zgodnie z uprawnieniami konta.</p>',
    'installation' => '<ol><li>W Licz otwórz Projekty i dodaj witrynę WordPress lub WooCommerce. Użyj dokładnej domeny HTTPS po przekierowaniach.</li>
    <li>W sekcji Instalacja skopiuj publiczny klucz projektu wp_…</li>
    <li>W WordPressie otwórz DigitalXperts Analytics → Ustawienia. Wklej klucz, wybierz obsługę zgody i zapisz zmiany. Używaj tylko jednej instalacji skryptu.</li>
    <li>Uzupełnij politykę prywatności i opis statystyk w banerze. Przy zmianie zakresu poproś o nowy wybór. Wyczyść pamięć podręczną.</li>
    <li>Przejdź do Diagnostyki i sprawdź odmowę, zgodę i wycofanie w oknie prywatnym. W panelu Licz otwórz Na żywo.</li></ol>
    <p>WooCommerce jest opcjonalny. Wtyczka działa na pojedynczej witrynie. Każda domena wymaga osobnego projektu.</p>',
    'faq' => '<h3>Czy potrzebuję drugiego banera?</h3><p>Nie. Wybierz DigitalXperts – Menedżer zgód, Complianz lub własną integrację. Wbudowany baner Licz obsługuje wyłącznie ten pomiar. Dla własnego banera wywołuj <code>window.liczConsent(true)</code> po zgodzie i <code>window.liczConsent(false)</code> po odmowie lub wycofaniu.</p>
    <h3>Dlaczego nie widzę swojej wizyty?</h3><p>Pomijamy administrację, osoby z uprawnieniami redakcyjnymi i kierowników sklepu. Sprawdź kategorię Statystyki, aktualność zgody, ustawienia prywatności przeglądarki i domenę projektu.</p>
    <h3>Gdzie włączę ankietę?</h3><p>W kokpicie wybierz Ankiety, utwórz pytanie i zapisz szkic. Włącz ankietę i zapisz moduły. Wartość 2 w polu „Po ilu stronach” pozwala wyświetlić pytanie od trzeciej strony. Odświeżenie nie zwiększa licznika.</p>
    <h3>Jak zaktualizować wtyczkę?</h3><p>Otwórz Diagnostyka → Sprawdź teraz. Jeżeli jest nowe wydanie, przejdź do Wtyczek. WordPress zachowa ustawienia. Automatyczne aktualizacje włączasz osobno.</p>',
    'Prywatność' => '<h3>Przepływ danych</h3><p>Opcjonalny pomiar treści obejmuje numer publicznego wpisu, progi przewijania, typ elementu, kliknięcie do sklepu, sygnały błędów i serie kliknięć. Dopiero po zgodzie na statystyki przeglądarka przekazuje do licz.aixperts.pl losowe identyfikatory sesji i zdarzeń, klucz projektu, czas, typy stron i urządzeń oraz wybrane działania. Serwer połączenia widzi IP. Sesja w sessionStorage wygasa po 30 minutach bezczynności. Baner Licz pamięta decyzję 30 dni.</p>
    <p>Wtyczka pomija treści formularzy, konta klientów i wyniki wyszukiwania. Oznacz wrażliwe obszary atrybutem data-private. Mapy i nagrania wykorzystują geometrię strony. Nagranie trwa do 3 minut i ma retencję 1–7 dni. Wtyczka nie wysyła danych do AI.</p>
    <p>Wycofanie zgody zatrzymuje wysyłkę. Usunięcie wtyczki usuwa ustawienia lokalne. Wcześniejsze dane w Licz pozostają do końca retencji projektu.</p>
    <p>Po połączeniu raportów WordPress pobiera z Licz podsumowania dzienne, przechowuje je do 5 minut i wyświetla administratorom. Żądanie zawiera domenę, klucz projektu i osobny klucz odczytu.</p>
    <p>Przy sprawdzaniu aktualizacji serwer WordPressa kontaktuje się z api.github.com, a przy pobieraniu ZIP z GitHubem. GitHub otrzymuje adres IP serwera. <a href="https://docs.github.com/site-policy/privacy-policies/github-general-privacy-statement">Prywatność GitHuba</a>.</p>',
    'screenshots' => '<h3>Kokpit DigitalXperts Analytics</h3><p>Przykładowa witryna WordPress. Wybierz ustawienia pomiaru lub przejdź do wybranej sekcji Licz.</p><img width="520" style="max-width:100%;height:auto" alt="Kokpit z ustawieniami zgody i skrótami do analiz" src="' . esc_url( plugins_url( 'assets/dashboard.png', AXLICZ_FILE ) ) . '">',
    'changelog' => '<h3>0.5.0</h3><p>Ranking artykułów, widoczność elementów, przewijanie, kliknięcia do sklepu, alerty, porównania 7, 30 i 90 dni oraz mapy na wpisach. Nowy zakres pomiaru wymaga włączenia po aktualizacji zgody.</p><h3>0.4.0</h3><p>Kokpit pokazuje liczbę sesji, odsłon i zdarzeń, wykres oraz tabelę z 7 dni. Dostęp do raportów wymaga osobnego połączenia serwerów.</p><h3>0.3.1</h3><p>Odnośniki z kokpitu, widżetu i diagnostyki otwierają właściwy projekt oraz widok po zalogowaniu i odświeżeniu strony.</p><h3>0.3.0</h3><p>DigitalXperts Analytics. Nowy kokpit, widżet pulpitu, diagnostyka, grafiki i sprawdzanie wydań GitHub z weryfikacją SHA-256. Dotychczasowy klucz i wybór banera zostają zachowane.</p>
    <h3>0.2.2</h3><p>Ankiety z własnym pytaniem, progami czasu i liczby stron oraz świadomym pominięciem.</p>
    <h3>Licencje</h3><p>DigitalXperts Analytics – GPL-3.0-or-later. Biblioteka rrweb – MIT. Autor wtyczki <a href="https://d-x.pl/">Dariusz Trachimowicz</a>.</p>',
);
