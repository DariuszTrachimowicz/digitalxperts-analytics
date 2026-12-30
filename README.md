# DigitalXperts Analytics 0.5.0

## Skuteczność treści

W Ustawieniach pomiaru podaj domenę sklepu i włącz rozszerzony pomiar dopiero po aktualizacji opisu oraz odnowieniu zgód w swoim banerze. Domyślnie rozszerzenie jest wyłączone. Własny baner Licz ponownie zapyta o zgodę. Po zgodzie przekażemy numer publicznego wpisu, próg przewinięcia treści, rodzaj widocznego lub klikniętego elementu, flagę kliknięcia do sklepu oraz sygnały serii kliknięć i błędów skryptu. Bez adresów docelowych, treści błędów i nazw produktów. Możesz oznaczyć elementy atrybutem data-axa-kind o wartości image, product, banner, button lub link, a link sklepu atrybutem data-axa-shop.

Porównanie 7, 30 lub 90 dni obejmuje dziś. Tygodniowy raport i alerty dotyczą siedmiu zakończonych dni. Anonimowe sumy dzienne do porównań są dostępne do 180 dni. Dla rankingu i widoczności obowiązuje krótszy z wybranego okresu oraz czasu przechowywania sesji. Tytuły pochodzą z WordPressa. Liczymy odsłony z danym działaniem, niezależnie od liczby powtórzeń. Kliknięcie odnośnika nie potwierdza zakupu.

W rankingu rozwiń wpis i otwórz mapę. Przybliżone obszary dotyczą bieżącej klasy urządzenia i wersji układu, ostatnich 7 dni i osobnych zgód na mapy. Po przebudowie zmień numer układu w Licz. Administrator może otworzyć Analityka Codex w Licz. Po włączeniu GPT i harmonogramu raport pokazuje ostatnią zaplanowaną odpowiedź z 8 dni, bez prywatnych rozmów.

## Podgląd statystyk w WordPressie

Administrator z uprawnieniem manage_options może zobaczyć liczbę sesji, odsłon i zdarzeń oraz wykres i tabelę z ostatnich 7 dni w strefie projektu. Dostęp do raportów jest opcjonalny. Administrator Licz nadaje osobny klucz odczytu dla domeny i projektu. Umieść go po stronie serwera jako stałą AXLICZ_REPORT_KEY w wp-config.php lub opcję axlicz_report_key bez automatycznego ładowania. Nie wstawiaj go do kodu strony ani pola klucza pomiarowego. Raport nie zawiera identyfikatorów odwiedzających. Pamięć podręczna wygasa po maksymalnie 5 minutach. Każda zmiana domeny lub klucza projektu wymaga ponownego połączenia raportów.

## Instalacja

Kafelki kokpitu otwierają wybraną sekcję Licz dla domeny witryny. Adres zawiera parametry wp i view. Po zalogowaniu pozostajesz w wybranym widoku. Wymaga panelu Licz od wersji 0.9.17.

1. W Licz wybierz Projekty, zaznacz WordPress / WooCommerce i wpisz dokładny adres HTTPS witryny bez ścieżki i ukośnika. Domena z www to osobne źródło. Użyj domeny po przekierowaniach. Nie dodawaj wtyczki obok działającego już skryptu Licz.
2. Pobierz ZIP z zakładki Instalacja. W WordPressie zainstaluj i włącz wtyczkę. W menu DigitalXperts Analytics → Ustawienia wklej publiczny klucz wp_… i wybierz obsługę zgody. Nie wprowadzaj hasła ani klucza API.
3. W trybie banera Licz domyślnie nie ma zgody. Wybór obowiązuje 30 dni. Ustawienia prywatności pozwalają wycofać zgodę. Baner obsługuje wyłącznie Licz. W przypadku Complianz wtyczka czeka na cmplz_statistics=allow. Sprawdź przyznanie i wycofanie w swoim wdrożeniu.
4. W trybie DigitalXperts – Menedżer zgód włącz kategorię statystyk, wymień Licz w opisie i polityce oraz zaktualizuj wersję zgody. Licz korzysta z mechanizmu wtyczki bez własnego banera. Brak Menedżera, wyłączona kategoria, nieaktualna zgoda, odmowa i wycofanie blokują pomiar. Sygnały DNT i GPC wyłączają pomiar.
   
   W trybie własnej integracji ustaw window.axLiczGranted = true przed uruchomieniem skryptu tylko przy aktualnej zgodzie. Po uruchomieniu wywołuj window.liczConsent(true) albo window.liczConsent(false) przy każdej zmianie, we wszystkich kartach. Bez sygnału nie ma pomiaru.
5. Opróżnij cache, wyłącz cache stron spersonalizowanych, koszyka, kasy i potwierdzenia zamówienia. Jeśli używasz CSP, dopuść połączenia do https://licz.aixperts.pl i konfigurację skryptu. W prywatnym oknie sprawdź zakładki Na żywo i Cele i konwersje. Test oznacz jako test w Sesjach.

## Zakres

Po zgodzie przeglądarka wysyła do https://licz.aixperts.pl/api/wp/collect typ strony i urządzenia, czas, publiczny klucz projektu, losowe identyfikatory sesji, zdarzenia i odsłony oraz wybrane akcje. Serwer połączenia widzi adres IP. Sesja w sessionStorage kończy się po 30 minutach bez zdarzeń. Przy wycofaniu usuwamy stan sesji i przerywamy wysyłkę. Zapisane wcześniej dane pozostają do upływu retencji projektu. Uzupełnij politykę prywatności o operatora, odbiorcę, cel, okres i sposób wycofania.

Linki tel: i mailto: liczą wyłącznie rodzaj kliknięcia. Dodaj do innych linków atrybut data-axa-id="contact", "offer" lub "more". Bloki z data-private lub data-axa-private i formularze są pomijane. Bez nazw produktów, adresów stron, treści, danych kontaktowych, kwot, identyfikatorów klientów i numerów zamówień. Nagrania są domyślnie wyłączone. Wyniki wyszukiwania, użytkownicy z uprawnieniami redakcyjnymi, administracja, kierownicy sklepu, konto klienta i płatność order-pay są pomijane.

WooCommerce jest opcjonalny. Licz wykrywa widok produktu, potwierdzone dodanie do koszyka (klasyczny formularz w bieżącym żądaniu oraz zdarzenia AJAX i bloków), widok koszyka, wejście do kasy i otwarcie potwierdzenia zamówienia ze statusem opłaconym i datą zapłaty. Przy potwierdzeniu używa stałego pseudonimowego identyfikatora zdarzenia, aby odświeżenie nie liczyło zakupu ponownie. To pomiar przeglądarkowy. Przekierowanie po dodaniu bez zdarzenia JS, brak powrotu do sklepu, opóźniona płatność, brak zgody lub blokada sieci mogą pominąć zdarzenie. Do rozliczeń używaj zamówień WooCommerce.

Aby zatrzymać odbiór, wstrzymaj projekt w Licz. Wyłącz pomiar w WordPressie i odśwież cache. Usunięcie wtyczki usuwa ustawienia tej witryny. Dane w Licz podlegają osobnej retencji. Konfiguracja dotyczy jednej witryny, bez zbiorczej konfiguracji sieci multisite.

Autor [Dariusz Trachimowicz](https://d-x.pl/) · GPL-3.0-or-later · wymaga serwera Licz z obsługą schematu 7.

## Moduły dla tej witryny

W Licz wybierz Ustawienia → Moduły pomiarowe. Statystyki zależą od statusu projektu i zgody. Pozostałe moduły są domyślnie wyłączone. Zaktualizuj opis przetwarzania i zgody przed ich włączeniem. Nowe ustawienia trafią do wtyczki z odpowiedzią na kolejną zaakceptowaną odsłonę. Wyłączenie zatrzymuje odbiór także z otwartych kart.

- Ankieta to dobrowolna ocena 1–5. Bez tekstu od czytelnika. Można ją pominąć.
- Mapa wymaga dodatkowego wyboru na stronie. Przesyła kontury elementów, pozycje kliknięć i widoczność odcinków strony. Zwiększ wersję układu po zmianie szablonu.
- Nagranie wymaga osobnego wyboru na stronie. Dopiero wtedy z witryny ładuje się rrweb (MIT.txt). Pod adres /api/wp/replay w Licz trafiają wyłącznie liczby opisujące układ strony, kliknięcia, ruch i przewijanie. Maksymalnie 3 minuty, retencja 1–7 dni. Przycisk wycofania zatrzymuje zapis. Wycofanie statystyk wyłącza wszystkie moduły w przeglądarce.
- Dodatki nie działają w koszyku, kasie ani na potwierdzeniu. Oznacz wrażliwe sekcje atrybutem data-private. Przetestuj klasyfikację niestandardowych stron przed uruchomieniem.
- Analityk GPT jest dostępny wyłącznie dla właściciela w Licz. Wtyczka nie komunikuje się z usługą AI.

## Wygląd ankiety w wersji 0.2.2

Okno na środku strony pozostaje otwarte po kliknięciu w tło. Esc przenosi fokus na Pomiń, Enter zatwierdza. Wybór oceny lub pominięcie kończy pytanie dla sesji. Po odświeżeniu niedokończona ankieta wraca bez odliczania przy zachowanej zgodzie i pasujących ustawieniach. Pominięcie nie wysyła oceny.

Ankieta dziedziczy krój pisma i używa kolorów witryny. Jeśli motyw ma tło graficzne lub przezroczyste, można ustawić własne zmienne CSS na #axlicz-tools. Zmienna --axlicz-background steruje jednolitym tłem, --axlicz-color kolorem tekstu i obramowaniem ocen, a --axlicz-radius zaokrągleniem narożników. Zachowaj kontrast tekstu względem tła. Wersja skryptu 0.2.2, schemat 7.

## Własne ankiety

W Licz wybierz Ankiety → Utwórz ankietę. Podaj pytanie i podpisy skrajnych ocen. Zapisz szkic. Wybierz ankietę, włącz przełącznik i zapisz moduły. W danym momencie w witrynie wyświetla się jedno pytanie. Każde ma osobne wyniki. Własne treści są wyświetlane jako tekst.

Pole „Po ilu stronach” przyjmuje 0–100. Liczymy kolejne dozwolone strony w sesji tej karty po zgodzie na statystyki. Odświeżenie nie zwiększa licznika. Licznik nie zapisuje adresów stron. Wartość 2 oznacza, że ankieta może się pojawić od trzeciej strony. Dodatkowo muszą pasować typ strony i urządzenie. Opóźnienie wynosi 0–120 sekund. Wartość 0 pozwala pokazać pytanie bez czekania. Wycofanie zgody usuwa licznik.

