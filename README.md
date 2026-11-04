# Księgarnia internetowa

Aplikacja księgarni internetowej stworzona w PHP i MySQL. Projekt łączy katalog dla klientów z panelem pracownika oraz obsługą książek, koszyka i zamówień opartych na relacyjnej bazie danych.

## Funkcje

- Przeglądanie katalogu książek z opisami, autorami, wydawcami, cenami i informacją o dostępności.
- Wyszukiwanie oraz filtrowanie książek według tytułu, kategorii, autora, ceny, dostępności i roku wydania.
- Rejestracja i logowanie klienta, edycja danych konta oraz resetowanie hasła przez e-mail.
- Dodawanie książek do koszyka, wybór dostawy i metody płatności oraz przeglądanie historii zamówień.
- Wystawianie ocen i dodawanie komentarzy do książek.
- Zarządzanie książkami, stanami magazynowymi, kategoriami i statusami zamówień w panelu pracownika.
- Panel administracyjny z podsumowaniem stanów magazynowych, przypisanych zamówień i sprzedaży.

## Zrzuty ekranu

### Katalog książek

<p>
  <img src="./assets/online_bookstore.png" alt="Katalog książek z wyszukiwarką, kategoriami, filtrami i kartami książek" width="700">
</p>

### Szczegóły książki i opinie klientów

<p>
  <img src="./assets/online_bookstore3.png" alt="Strona książki ze średnią oceną, formularzem opinii i komentarzami klientów" width="700">
</p>

### Zarządzanie książkami w panelu pracownika

<p>
  <img src="./assets/online_bookstore2.png" alt="Panel pracownika z listą książek, kategoriami, cenami i stanami magazynowymi" width="700">
</p>

### Szczegóły książki w panelu pracownika

<p>
  <img src="./assets/online_bookstore4.png" alt="Panel pracownika ze szczegółami książki i informacjami o magazynie" width="700">
</p>

## Technologie

- **Backend:** PHP, MySQLi, MySQL
- **Frontend:** HTML, własne arkusze CSS i JavaScript
- **Biblioteki JavaScript:** jQuery, noUiSlider, DOMPurify
- **Obsługa poczty e-mail:** PHPMailer
- **Zarządzanie zależnościami:** Composer i npm

Aplikacja wykorzystuje sesje PHP do obsługi klientów i pracowników. Hasła są haszowane i weryfikowane za pomocą funkcji PHP.

## Struktura projektu

| Katalog lub plik | Zastosowanie |
|---|---|
| `user/` | Katalog dla klientów, konto, koszyk i zamówienia |
| `admin/` | Panel pracownika, katalog produktów, magazyny, kategorie i zamówienia |
| `template/` | Wielokrotnie używane fragmenty stron i treści |
| `view/` | Wspólne nagłówki, nawigacja i pozostałe fragmenty widoków |
| `css/`, `scripts/` | Arkusze stylów i interakcje po stronie przeglądarki |
| `assets/` | Okładki książek, ikony, ilustracje i pozostałe zasoby statyczne |
| `bookstore.sql` | Schemat bazy danych i przykładowe dane |

## Uruchomienie lokalne

### Wymagania

- PHP z rozszerzeniami `ctype`, `mbstring` i `mysqli`
- Apache oraz MySQL, na przykład w pakiecie XAMPP
- Composer
- Node.js i npm

### Instalacja

1. Umieść projekt w katalogu dokumentów serwera WWW. W XAMPP jest to zwykle `C:\xampp\htdocs\online_bookstore`.
2. Uruchom Apache i MySQL w XAMPP Control Panel.
3. W phpMyAdmin utwórz bazę danych o nazwie `bookstore` z kodowaniem `utf8_polish_ci`, a następnie zaimportuj plik `bookstore.sql`.
4. Ustaw lokalne dane połączenia z bazą w pliku `connect.php`, zgodnie z konfiguracją MySQL.
5. W katalogu głównym projektu zainstaluj zależności PHP i JavaScript:

   ```bash
   composer install
   npm install
   ```

6. Otwórz w przeglądarce adres `http://localhost/online_bookstore/user/`. Jeśli Apache działa na porcie `8080`, użyj adresu `http://localhost:8080/online_bookstore/user/`.

## Informacja o płatnościach

Klient może wybrać metodę płatności, ale aplikacja nie integruje się z zewnętrznym operatorem płatności.

## Plany rozwoju

W przyszłości planuję dodać obsługę Dockera, aby uprościć konfigurację środowiska i uruchamianie aplikacji.
