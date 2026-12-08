
<?php

    // Blokada dostępu do adresu "localhost/../functions.php" przez URL
    $currentPage = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

    if ($_SERVER['REQUEST_METHOD'] == "GET" && strcmp(basename($currentPage), basename(__FILE__)) == 0) {
        http_response_code(404);
        header('Location: index.php');

        die();
    }

    function validateInput($inputValue, $filterType) { // Walidacja - dla innych typów niż String (!)
        return filter_var($inputValue, $filterType);
        // returns filtered value of FALSE (!)
    }

    function sanitizeInput($inputValue, $flags, $encoding) { // Sanityzacja - dla Stringów (!)
        return htmlspecialchars($inputValue, $flags, $encoding);
    }

//     function sanitizeAndValidateInput($inputType, $inputName, $filterType) {
//
//         return filter_input($inputType, $inputName, $filterType);
//     }

    function validateMainInputSearch() {

        $searchValue = sanitizeInput($_POST["input-search"], ENT_QUOTES, "UTF-8");

        //echo $searchValue; exit();

        $_SESSION["input-search"] = $searchValue;
        $_SESSION["category"] = "Wszystkie";

        if (empty($searchValue) || ($_SESSION["input-search"] !== $_POST["input-search"])) { // ERROR
            $_SESSION["application-error"] = true;
            unset($_POST, $searchValue, $_SESSION["input-search"], $_SESSION["category"], $_SESSION["subcategory"]);

        } else { // OK
            unset($_SESSION["subcategory"]);
        }
    }

    function validateSearchNavTitle() {
        /*  Sanityzuje i waliduje pole 'input-search-nav' wysyłane metodą POST.
            - Jeśli dane są poprawne, zapisuje je do $_SESSION["input-search-nav"]
            - Jeśli są puste lub zmienione przez filtrację, ustawia $_SESSION["application-error"]
            i usuwa dane z $_SESSION oraz $_POST
            Przeznaczenie: lewy pasek wyszukiwania tytułu książki */

        $title = sanitizeInput($_POST["input-search-nav"], ENT_QUOTES, "UTF-8");
        $_SESSION["input-search-nav"] = $title;
        if (empty($title) || ($_SESSION["input-search-nav"] !== $_POST["input-search-nav"])) {
            $_SESSION["application-error"] = true;
            unset($_POST, $title, $_SESSION["input-search-nav"]);
        }
    }

    function validateCategory() {

        if ($_POST["category"] != "Wszystkie") { // "Informatyka", "Dla dzieci", ...

            $category = sanitizeInput($_POST["category"], ENT_QUOTES, "UTF-8");
            $_SESSION["category"] = $category;

            $categoryExists = query("SELECT nazwa FROM categories WHERE nazwa = ?", "verifyRecordExists", $_SESSION["category"]); // --> returns true - if category exists;

            //echo $categoryExists; exit();

            if (empty($category) || ($_SESSION["category"] !== $_POST["category"]) || empty($categoryExists)) { // ERROR

                $_SESSION["application-error"] = true;
                unset($_POST, $category, $_SESSION["category"], $_SESSION["subcategory"], $categoryExists, $subcategoryExists);

            } else { // validation OK (passed tests) --> $_SESSION["category"] jest ustawione i zawiera wartość (!)

                if (isset($_POST["subcategory"])) {

                    $subcategory = sanitizeInput($_POST["subcategory"], ENT_QUOTES, "UTF-8");
                    $_SESSION["subcategory"] = $subcategory;

                    $subcategoryExists = query("SELECT nazwa FROM subcategories WHERE nazwa = ?", "verifyRecordExists", $_SESSION["subcategory"]); // --> returns true - if subcaterogy exists;

                    if (empty($subcategory) || ($_SESSION["subcategory"] !== $_POST["subcategory"]) || empty($subcategoryExists)) { // ERROR

                        $_SESSION["application-error"] = true;
                        unset($_POST, $category, $subcategory, $_SESSION["category"], $_SESSION["subcategory"], $categoryExists, $subcategoryExists);
                    }

                } else {
                    unset($_SESSION["subcategory"]);
                }
            }

        } else {
            $_SESSION["category"] = "Wszystkie";
            unset($_SESSION["subcategory"], $categoryExists, $subcategoryExists);
        }
    }

    function validateAdvancedSearch() {

        $valid = true; // validation flag

        $category = sanitizeInput($_POST["adv-search-category"], ENT_QUOTES, "UTF-8");

        $_SESSION["adv-search-category"] = $category;
        $_SESSION["category"] = $category;

        unset($_SESSION["subcategory"]);

        if (empty($category) || ($_SESSION["adv-search-category"] !== $_POST["adv-search-category"]) || strlen($category)>100) { // ERROR

            $valid = false;

        } else { // validation OK

            if ($_SESSION["adv-search-category"] != "Wszystkie") {

                $categoryExists = query("SELECT nazwa FROM categories WHERE nazwa = ?", "verifyRecordExists", $_SESSION["adv-search-category"]);

                if (empty($categoryExists)) {
                    unset($categoryExists);
                    $valid = false;
                }
            }
        }

        $_SESSION["adv-search-query"] = "SELECT
                                ks.id_ksiazki, ks.image_url, ks.tytul, ks.cena, ks.rok_wydania, ks.rating,
                                kt.nazwa, sb.id_kategorii,
                                au.imie, au.nazwisko,
                                SUM(warehouse_books.ilosc_dostepnych_egzemplarzy) AS ilosc_egzemplarzy
                            FROM
                                books AS ks
                            JOIN
                                author AS au ON ks.id_autora = au.id_autora
                            JOIN
                                subcategories AS sb ON ks.id_subkategorii = sb.id_subkategorii
                            JOIN
                                categories AS kt ON sb.id_kategorii = kt.id_kategorii
                            LEFT JOIN
                                warehouse_books ON warehouse_books.id_ksiazki = ks.id_ksiazki
                            ";

        if (!empty($_POST["adv-search-title"])) {

            $title = sanitizeInput($_POST["adv-search-title"], ENT_QUOTES, "UTF-8");

            $_SESSION["adv-search-title"] = $title;

            if (empty($title) || ($_SESSION["adv-search-title"] !== $_POST["adv-search-title"]) || strlen($title)>255 ) {
                $valid = false;
            }
        }

        if (!empty($_POST["adv-search-author"])) {

            $maxAuthorId = query("SELECT MAX(id_autora) AS id_autora FROM author", "getAuthorId", []);

            $author = validateInput($_POST["adv-search-author"], FILTER_VALIDATE_INT);

            $_SESSION["adv-search-author"] = filter_var($author, FILTER_VALIDATE_INT, [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => $maxAuthorId
                    ]
                ]
            );

            $authorExists = query("SELECT id_autora FROM author WHERE id_autora = ?", "verifyRecordExists", $_SESSION["adv-search-author"]); // --> returns true - if author exists;

            if (empty($author) || empty($_SESSION["adv-search-author"]) || ($_SESSION["adv-search-author"] != $_POST["adv-search-author"]) || empty($authorExists)) {
                $valid = false;
            }

            unset($author, $_SESSION["max-author-id"], $authorExists);
        }

        if (!empty($_POST["year-min"])) {

            $year_min = validateInput($_POST["year-min"], FILTER_VALIDATE_INT);

            $_SESSION["year-min"] = filter_var($year_min, FILTER_VALIDATE_INT, [
                    'options' => [
                        'min_range' => 1900,
                        'max_range' => 2023
                    ]
                ]
            );

            if ($year_min === false || $_SESSION["year-min"] === false) {
                $valid = false;
            }
        }

        if (!empty($_POST['year-max'])) {

            $year_max = validateInput($_POST["year-max"], FILTER_VALIDATE_INT);

            $_SESSION["year-max"] = filter_var($year_max, FILTER_VALIDATE_INT, [
                    'options' => [
                        'min_range' => 1900,
                        'max_range' => 2023
                    ]
                ]
            );

            if ($year_max === false || $_SESSION["year-max"] === false) {
                $valid = false;
            }

            if ($_SESSION["year-min"] > $_SESSION["year-max"]) {
                $valid = false;
            }
        }

        if ($valid === false) {

            $_SESSION["application-error"] = true;
            unset($_POST, $category, $_SESSION["adv-search-category"], $_SESSION["category"], $_SESSION["category-exists"], $title, $_SESSION["adv-search-title"], $author, $_SESSION["adv-search-author"], $_SESSION["max-author-id"], $_SESSION["author-exists"], $_SESSION["adv-search-query"], $year_min, $year_max, $_SESSION["year-min"], $_SESSION["year-max"]);

        } else {

            $where = [];
            $values = [];

            if (!empty($_SESSION["adv-search-title"])) {
                $where[] = "ks.tytul LIKE CONCAT('%', ?, '%')";
                $values[] = $_SESSION["adv-search-title"];
            }

            if ($_SESSION["adv-search-category"] != "Wszystkie") {
                $where[] = "kt.nazwa = ?";
                $values[] = $_SESSION["adv-search-category"];
            }

            if (!empty($_SESSION["adv-search-author"])) {
                $where[] = "ks.id_autora = ?";
                $values[] = $_SESSION["adv-search-author"];
            }

            if (!empty($_SESSION["year-min"])) {
                $where[] = "ks.rok_wydania >= ?";
                $values[] = $_SESSION["year-min"];
            }

            if (!empty($_SESSION["year-max"])) {
                $where[] = "ks.rok_wydania <= ?";
                $values[] = $_SESSION["year-max"];
            }

            if (!empty($where)) {
                $_SESSION["adv-search-query"] .= " WHERE " . implode(" AND ", $where) . " GROUP BY ks.id_ksiazki ";
                $_SESSION["adv-search-values"] = $values;
            }
        }
    }

// Import PHPMailer classes into the global namespace
// These must be at the top of your script, not inside a function

require_once "vendor/autoload.php";
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

    function getAuthors($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function getAuthorsAdvSearch($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function getCategories($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function getCategoriesAdvSearch($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function getCategoriesAdmin($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

	function getBooks($result) {
		return $result->fetchAll(PDO::FETCH_ASSOC);
	}

    function updateBookRates($result) {

        // \book.php - jeśli usunięto komentarze do książki - aktualizacja po wejściu na \user\book.php

        $row = $result->fetch(PDO::FETCH_ASSOC);

        $_SESSION["rating"] = $row["rating"];
        $_SESSION["liczba_ocen"] = $row["liczba_ocen"];
        $_SESSION["avg_rating"] = $row["rating"];

        if ($row["liczba_ocen"] == 0) {
            query("UPDATE books SET rating = NULL WHERE books.id_ksiazki = ?", "", $row["id_ksiazki"]);
        }
    }

    function getBook($result) {
        $row = $result->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    function getRatings($result) {
        $ratings = [];
        foreach ($result->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $ratings[$row["ocena"]] = $row["liczba_ocen"];
        }
        return $ratings;
    }

    function verifyRateExists($result) {
        return $result->fetch(PDO::FETCH_ASSOC) !== false;
    }

    function getComments($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function getBookId($result) {
        $row = $result->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row["id_ksiazki"];
    }

    function validateBookId($bookId) {

        // \user\book.php
        // \user\add_to_cart.php

        // --> book (ID) exist in database (book exists) ?
        // --> has valid ID (that passing validation) ?


        $bookIdSanitized = filter_var($bookId, FILTER_SANITIZE_NUMBER_INT); // "35" or FALSE; // sanitize book-id; // remove any non-numeric characters. This filter will leave only the numeric characters;

        // get highest book-id from database ;
        $maxBookId = query("SELECT MAX(id_ksiazki) AS id_ksiazki FROM books", "getBookId", []);
        // $_SESSION["max-book-id"] => "35" or NULL;
        // - set variable to be applied in book-id filter below;

        // validate book-id - ✓ valid integer in specific range ;
        $bookIdValidated  = filter_var($bookIdSanitized, FILTER_VALIDATE_INT, [
                'options' => [
                    'min_range' => 1,         // Minimum allowed book-id value
                    'max_range' => $maxBookId // Maximum allowed book-id value (highest book-id in database) ; functions() -> "getBookId()"
                ]
            ]
        ); // ✓ It ensures that the value is an integer within the specified range;


        // check if there is really a book with that id ;
        $bookExists = query("SELECT id_ksiazki FROM books WHERE id_ksiazki = ?", "verifyRecordExists", $bookIdValidated);
        // $_SESSION["book_exists"] --> true or NULL - zależnie od tego czy książka o takim ID istnieje;

        if (empty($bookIdSanitized) || empty($bookIdValidated) || empty($bookExists) || empty($maxBookId) || ($bookIdValidated != $bookId)) {

                unset($maxBookId, $bookExists);
            return false;
            // error - there is no book with that ID - or - bookID didn't pass validation;
        } else {
            return $bookIdValidated; // book-id - valid and exists (!) - return that ID
        }
    }

    function checkBookAvailability($result) {

        // check if book is available in warehouse
        // add-to-cart.php

        $row = $result->fetch(PDO::FETCH_ASSOC);

        if ($row["ilosc_dostepnych_egzemplarzy"] > 0) {
            $_SESSION["book-available"] = true;
        }
    }

    function getAuthorId($result) {

        // ..\admin\add-book-data, \edit-book-data - POST ;     \user\index.php - advanced-search - prg;
        // get_author_id

        // wykona się tylko, jeśli zwrócono conajmniej 1 wiersz; (num_rows)

        // get highest author-id from db to apply max-range filter in ..\admin\add-book-data, \edit-book-data (POST), \user\index.php - adv-search - prg;
        $row = $result->fetch(PDO::FETCH_ASSOC);
        return $row["id_autora"]; // "25"
    }

    function getPublisherId($result) { // get_publisher_id
        // get highest publisher-id from db to apply max-range filter in ..\admin\add-book-data.php (POST);
            $row = $result->fetch(PDO::FETCH_ASSOC);
        $_SESSION["max-publisher-id"] = $row["id_wydawcy"]; // "5"
    }

    function getCategoryId($result) { // get_category_id
        // get highest category-id from db to apply max-range filter in ..\admin\add-book-data.php (POST);
            $row = $result->fetch(PDO::FETCH_ASSOC);
        $_SESSION["max-category-id"] = $row["id_kategorii"]; // "7"
    }

    function getMagazineId($result) { // get_magazine_id
        // get highest publisher-id from db to apply max-range filter in ..\admin\add-book-data.php, \edit-book-data.php (POST);
            $row = $result->fetch(PDO::FETCH_ASSOC);
        $_SESSION["max-magazine-id"] = $row["id_magazynu"]; // "2"
    }

	function checkEmail($result) { // check_email

        // change_user_data.php - (zmiana danych usera), sprawdza, czy istnieje juz taki email, ustawia zmienna sesyjną; (zmiana danych konta);
        // remove_account.php     - sprawdza, -----------||--------------  ---------||-----------;  (resetowanie hasła);
        $_SESSION["email-exists"] = true;
	}

    function resetPasswordCheckEmail($result) { // reset_password.php - resetowanie hasła

        $row = $result->fetch(PDO::FETCH_ASSOC);
        $_SESSION["email-exists"] = true;
        $_SESSION["imie"] = $row["imie"];

    }

    function generate_token() { // reset_password.php; - return $token | OR | false;

        try {

            $token = bin2hex(random_bytes(8)); // generate random token (16 letters);

            // 16-znakowy, kryptograficznie bezpieczny losowy ciąg heksadecymalny.

            // 8e2fa8c5e828598c
            // 06ab7636f4b3a56d
            // d496c2fdb32d08d8
            // ...

            return $token; // return generated token;

        } catch (Exception $e) {

            return false;
        }
    }

    function verifyToken($result)
    {
        // verify_token
        // reset-password-form.php;
        // check, if there is any token assigned to that e-mail;

            $row = $result->fetch(PDO::FETCH_ASSOC);
        $_SESSION["token-exists"] = true;
        $_SESSION["email"] = $row["email"];
        $_SESSION["exp-time"] = $row["exp_time"];
        $_SESSION["token"] = $row["token"]; // hashed token (sha256)
    }



    function sendEmail($message, $sendTo, $subject) {

        try {

            $mail = new PHPMailer(true);   // create a new PHPMailer instance, passing `true` enables exceptions;

            $mail->isSMTP();                         // Server settings below, Send using SMTP
            //$mail->SMTPDebug = SMTP::DEBUG_SERVER; // aby widzieć komunikaty przebiegu wysyłania wiadomośći;

            $mail->Host = 'smtp.gmail.com';          // Set the SMTP server to send through
            $mail->Port = 465;                       // TCP port to connect to;  use 587 if you have set `SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS`
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Enable implicit TLS encryption
            $mail->SMTPAuth = true;                  // Enable SMTP authentication

            $mail->Username = 'jakub.wojciechowski.683@gmail.com'; // adres nadawcy; podaj swój adres gmail // SMTP username
            $mail->Password = 'ubkdmiyqcquifysy';                  // podaj swoje HASŁO DO APLIKACJI (!) - gmail; // SMTP password

            $mail->CharSet = 'UTF-8';  // konfiguracja wiadomości
            $mail->setFrom('app.bookstore@gmail.com', 'Księgarnia internetowa'); // nazwa nadawcy (name)
            $mail->addAddress($sendTo); // email ODBIORCY ;
            //$mail->addReplyTo('biuro@domena.pl', 'Biuro');

            $mail->isHTML(true); // Set email format to HTML
            $mail->Subject = $subject;

            //$user = $_SESSION["imie"];

            $mail->Body = $message;

            //$mail->addAttachment('img/html-ebook.jpg'); // załącznik

            if ($mail->send()) {

                return true;

            } else {

                throw new Exception();

            }

        } catch(Exception $e) {

            $_SESSION["sent-error"] = "Wystąpił błąd. Nie udało się wysłać wiadomości na podany adres e-mail. {$mail->ErrorInfo}"; // $e->getMessage();

            //return false;
        }
    }


	function countCartQuantity($result) {

        // count_cart_quantity // add_to_cart.php - zapisuje do zmiennej sesyjnej ilość książek klienta w koszyku;
        // \user\index.php - pobiera ilość książek klienta w koszyku;

		$row = $result->fetch(PDO::FETCH_ASSOC);

//		if($row['suma'] == NULL) {
//			$_SESSION['koszyk_ilosc_ksiazek'] = 0;
//		}
//		else {
//			$_SESSION['koszyk_ilosc_ksiazek'] = $row['suma'];
//		}

        $_SESSION["koszyk_ilosc_ksiazek"] = ($row["suma"] == NULL) ? 0 : $row["suma"]; // SUM(ilosc) AS suma -> $row["suma"];

		//$result->closeCursor();

        // !!! $result -> num_rows
        // w przypadku gdy podano id nieistniejącego klienta, zwróci 1 WIERSZ, z wartością NULL (suma == NULL)
	}

    function countCartSum($result) {
        $row = $result->fetch(PDO::FETCH_ASSOC);
        return $row["suma"] ?? 0;
    }

    function getProductsFromCart($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function getDeliveryTypes($result) {
        $deliveryTypes = [];
        foreach ($result->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $deliveryTypes[$row["nazwa"]] = ["id" => $row["id"], "cena" => $row["cena"]];
        }
        return $deliveryTypes;
    }

    function getPaymentMethods($result) {
        $paymentMethods = [];
        foreach ($result->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $paymentMethods[$row["nazwa"]] = ["id" => $row["id"], "oplata" => $row["oplata"]];
        }
        return $paymentMethods;
    }

	function insertOrderDetails($result) // insert_order_details
	{
        // order.php -> insert do tabeli szczegoly_zamowienia - na podstawie tabeli koszyk

		$id_zamowienia = $_SESSION["last_order_id"]; // id_zamowienia -> get_last_order_id()
		$allDetailsInserted = true;

		while ($row = $result->fetch(PDO::FETCH_ASSOC))        // wiersze z tabeli koszyk
		{
		  	//echo $row['id_klienta'] . ", " .$row['id_ksiazki'] . ", " . $row['ilosc'] . "<br>"; // remove in the future

		  	$id_ksiazki = $row['id_ksiazki'];
		  	$ilosc = $row['ilosc'];

//			$values = array();
//			array_push($values, $id_zamowienia); // id_zamowienia
//			array_push($values, $id_ksiazki); // id_ksiazki
//			array_push($values, $ilosc); // id_ksiazki

            $cart = [$id_zamowienia, $id_ksiazki, $ilosc];

	            if (query("INSERT INTO order_details VALUES (?, ?, ?)", "", $cart) !== true) {
	                $allDetailsInserted = false;
	                break;
	            }

            //query("UPDATE warehouse_books SET ilosc_dostepnych_egzemplarzy=ilosc_dostepnych_egzemplarzy-? WHERE id_ksiazki=?", "", [$ilosc, $id_ksiazki]);

		  	// echo '<a href="order_details.php?order_id='.$row['id_zamowienia'].' "> Szczegóły zamówienia </a><br>';
		}

		$result->closeCursor();

		return $allDetailsInserted;
	}

    function getOrders($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function getOrderDetails($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function orderDetailsGetBook($result) {
        $row = $result->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    function getOrderSum($result = null, $order_id = null) { // get_order_sum

        if (!($result instanceof PDOStatement)) { // dla funkcji get_orders();
            query("SELECT kwota FROM payments WHERE id_zamowienia=?", "getOrderSum", $order_id);
        } else  {
            // to się wywoła rekurencyjnie z warunku wyżej - zapisze sumę zamówienia do zmiennej sesyjnej;
            // $result was passed, do something with it;
                $row = $result->fetch(PDO::FETCH_ASSOC);
            $_SESSION["order_sum"] = $row["kwota"];
        }
    }

	function verifyPassword($result) {   // check, if user provided correct password

        // verify_password // change_password.php (zmiana hasła); // confirm_password.php (usuwanie konta);

		/*while ($row = $result->fetch(PDO::FETCH_ASSOC))
		{
		  	$_SESSION['stare_haslo'] = $row['haslo'];
		}
		$result->closeCursor();*/

            $row = $result->fetch(PDO::FETCH_ASSOC);
        $_SESSION["password_hashed"] = $row["haslo"]; // hasło klienta (lub pracownika) w postaci zahashowanej;
        // $result->closeCursor();

        //echo "$_SESSION password_hashed = <br>"; echo $_SESSION["password_hashed"]; exit();
	}

	function log_in($result) { // funkcja wykona się tylko, jeśli zwrócono wiersze (czyli wtedy gdy istnieje taki klient/pracownik)

        // logowanie.php - skrypt logowania -> weryfikacja adresu e-mail, hasła;

        // 1. sprawdza, czy istnieje taki email,    jeśli nie - przekierowuje do pliku zaloguj.php + wyświetla komunikat "Niepoprawny e-mail lub hasło";

        // 1.1 jeśli email istnieje (tzn jest taki klient/pracownik) -->

        // 2. następuje weryfikacja hasła - czy podano poprawne hasło ? - za pomocą funkcji porównującej hash hasła zapisany w bazie danych z zahashowanym hasłem otrzymanym w tablicy POST;

        // 3. jeśli hasło było poprawne, i był to KLIENT -
            // 3.1 - następuje POBRANIE LICZBY KSIĄŻEK klienta, znajdujących się W KOSZYKU,
            // - ZAPISANIE DANYCH KLIENTA w ZMIENNYCH SESYJNYCH oraz
            // - PRZEKIEROWANIE NA STRONĘ GŁÓWNĄ,

        // 4 jeśli hasło było poprawne, i był to PRACOWNIK
            // - następuje zapisanie danych pracownika w zmiennych sesyjnych oraz
            // - przekierowanie na stronę główną panelu administratora;

        // w przeciwnym przypadku (jeśli podano błędne dane logowania) - następuje przekierowania na stronę logowania + wyświetlenie komunikatu o błędzie;

        unset($_SESSION["invalid_credentials"]);

		$row = $result->fetch(PDO::FETCH_ASSOC); // wiersz - pola tabeli = tablica asocjacyjna;

/*if(empty($row)) { // (testowałem) --> to się wykona, ✓✓✓ JEŚLI PODANO ZŁY E-MAIL (nieistniejący) (ponieważ wynika to z kwerendy, WHERE email = ? -> 0 zwróconych wierszy) !

    $_SESSION["blad"] = '<span class="error">Nieprawidłowy e-mail lub hasło</span>';
    // błędne dane logowania (NIEISTNIEJĄCY EMAIL) -> przekierowanie do zaloguj.php + komunikat;
    return;
}*/

		// WERYFIKACJA HASZA : (czy hasze hasła sa identyczne ?)
		    // porównanie hasha (hasła) podanego przy logowaniu, z hashem zapisanym w bazie danych;

		$password = $_POST["password"]; // "zmienne tworzone poza funkcjami są globalne (więcej o funkcjach w manualu), a zmienne tworzone w funkcjach mają zasięg lokalny" - http://www.php.pl/Wortal/Artykuly/PHP/Podstawy/Zmienne-i-stale/Zasieg-zmiennych

        //echo "<br> haslo = $haslo <br>"; // exit();
        //echo "<br> row  = " . var_dump($row) . " <br>";  exit();

		if (password_verify($password, $row["haslo"])) {

            // true -> hasze sa takie same (podano POPRAWNE HASŁO do konta - email także był poprawny);

			$_SESSION["zalogowany"] = true;

            $id = array_keys($row)[0]; // przyjmie wartość typu String (TEKSTOWĄ) taką jak -> "id_klienta"; "id_pracownika"; (użyto takiego zapisu ponieważ ID w tabeli "klienci" ma inną NAZWĘ niż w tabeli "pracownicy". - a klient i pracownik używa tego samego formularza logowania;

			$_SESSION["id"] = $row[$id]; // wartość zmiennej => "id_klienta" lub "id_pracownika"; (tzn np 220, 221, ...);
			$_SESSION["imie"] = $row['imie'];
			$_SESSION["nazwisko"] = $row['nazwisko'];
            $_SESSION["telefon"] = $row['telefon'];
            $_SESSION["email"] = $row['email'];
                $_SESSION["adres_id"] = $row['adres_id'];
                $_SESSION["miejscowosc"] = $row['miejscowosc'];
                $_SESSION["ulica"] = $row['ulica'];
                $_SESSION["numer_domu"] = $row['numer_domu'];
                $_SESSION["kod_pocztowy"] = $row['kod_pocztowy'];
                $_SESSION["kod_miejscowosc"] = $row['kod_miejscowosc'];
                                    /* $_SESSION['wojewodztwo'] = $row['wojewodztwo'];
                                    $_SESSION['kraj'] = $row['kraj'];
			                        $_SESSION['PESEL'] = $row['PESEL'];
			                        $_SESSION['data_urodzenia'] = $row['data_urodzenia']; */
			                        //$_SESSION['login'] = $row['login'];

			//unset($_SESSION["blad"]); // usuwa komunikat o błędzie logowania; // jest potrzebne, ponieważ mogła nastąpić sytuacja, w której klient podał złe dane (nastąpiło ustawienie zmiennej $_SESSION["blad"]), po czym nastąpiło logowanie pracownika (wszystkie dane były poprawne) - wtedy zmienna $_SESSION["blad"] istnieje, i należy ją usunąć;

			//$result->closeCursor();   // pozbywamy się z pamięci rezultatu zapytania; free(); close();

            if ($id === "id_klienta") {

                $_SESSION["user-type"] = "klient";

                query("SELECT SUM(ilosc) AS suma 
                             FROM shopping_cart 
                             WHERE id_klienta=?", "countCartQuantity", $_SESSION["id"]);
                // pobranie liczby książek znajdujących się w kosztku; countCartQuantity() -> $_SESSION['koszyk_ilosc_ksiazek'] -> zapis do zmiennej;

                header('Location: index.php'); // przekierowanie do strony index.php
                    exit();

            } else {
                $_SESSION["stanowisko"] = $row["stanowisko"];
                    $_SESSION['user-type'] = "admin";
                header('Location: ../admin/admin.php');  // pracownik - przekierowanie do strony admin.php
                    exit();
            }

		} else { // istniejący e-mail, złe (niepoprawne) hasło;
			$_SESSION["invalid_credentials"] = '<span class="error">Nieprawidłowy e-mail lub hasło</span>';
            // błędne dane logowania (niepoprawne HASŁO) -> przekierowanie do zaloguj.php + komunikat;
			    header('Location: zaloguj.php');
                    exit();
		}
	}

	function registerVerifyEmail($result) // register_verify_email
	{
        // rejestracja (rejestracja.php) - weryfikacja, czy istnieje taki email (czy jest zajęty);
		$_SESSION["valid"] = false;
		$_SESSION["e_email"] = "Istnieje już konto przypisane do tego adresu email";
	}

    function getLastInsertId($connection) {
        $insertId = $connection->lastInsertId();

        return ($insertId === false || $insertId === "0") ? false : $insertId;
    }

    function register($polaczenie) {

        // $polaczenie object - to receive last insert id;

                        /*// dodanie nowego użytkownika - rejestracja.php
                        $_SESSION['udanarejestracja'] = true;
                        // pobranie ID ostatnio wstawionego klienta ->
                            query("SELECT id_klienta FROM klienci ORDER BY id_klienta DESC LIMIT 1", "get_client_id", ""); // $_SESSION['last_client_id'] --> id ostatnio dodanego klienta;
                        //unset($_SESSION['wszystko_OK']); $_SESSION["valid"]
                        header('Location: zaloguj.php');*/

        /*echo "<br> result --> " . "<br>";       // 1
        print_r($result);
        echo "<br> result --> " . "<br>";         // bool(true)
        var_dump($result);
        echo "<br> gettype result --> " . "<br>"; // boolean
        echo gettype($result);

        echo "<br> polaczenie --> " . "<br>";     // MySQL connection object;
        print_r($polaczenie);
        echo "<br><br>";
        print_r($polaczenie->lastInsertId());          // "134" / integer
        echo "<br>". gettype($polaczenie->lastInsertId());*/

        // dodanie nowego użytkownika - rejestracja.php
        $addressId = getLastInsertId($polaczenie);

        if ($addressId === false) {
            return false;
        }

        $_SESSION["udanarejestracja"] = true;

            // pobranie ID ostatnio wstawionego adresu  ->
            //query("SELECT adres_id FROM adres ORDER BY adres_id DESC LIMIT 1", "get_address_id", "");
            // $_SESSION['last_adres_id'] -> id ostatnio dodanego adresu;

        // pobranie ID ostatnio wstawionego adresu  ->
        $_SESSION["last_adres_id"] = $addressId;

        return $addressId;

        //echo "<br> $ SESSION['last_adres_id'] --> " . "<br>";         // 1
        //print_r($_SESSION['last_adres_id']); exit();


                // $_SESSION['last_client_id'] --> id ostatnio dodanego klienta;
                //unset($_SESSION['wszystko_OK']); $_SESSION["valid"]
                //header('Location: zaloguj.php');

        //echo "<br> 993 <br>";
    }

    function verifyRecordExists($result) {
        return $result->fetch(PDO::FETCH_ASSOC) !== false;
    }

    function verifyPublisherExists($result) {
        $_SESSION['publisher-exists'] = true;
    }
    function verifyWarehouseExists($result) {
        $_SESSION['warehouse-exists'] = true;
    }
    function orderDetailsVerifyOrderExists($result) { // zwrócono rekordy a więc jest takie zamówienie (admin\order-details.php);
        //echo "\n 1014 - function -> orderDetailsVerifyOrderExists \n\n";


        $row = $result->fetch(PDO::FETCH_ASSOC);
        $_SESSION["order-date"] = $row["data_zlozenia_zamowienia"];
        $_SESSION["client-name"] = $row["imie"];
        $_SESSION["client-surname"] = $row["nazwisko"];
        //$_SESSION["order-exists"] = true;
        return true;
    }

	function get_var_name($var)
    {
        // do usunięcia

	    foreach($GLOBALS as $var_name => $value)
	    {
	        if ($value === $var)
	        {
	            return $var_name;
	        }
	    }
	    return false;
	}

    /*function get_id($result)
    {
        // order.php -> get_last_order_id($result) -> ustawia id ostatniego zamówienia w zmiennej sesyjnej
            $row = $result->fetch(PDO::FETCH_ASSOC);
        $_SESSION['last_order_id'] = $row["id_zamowienia"];
            $result->closeCursor();
    }*/

    function getLastOrderId($connection) // get_last_order_id
    {
        // order.php - dodawanie zamówień (tabela zamówienia)
            // - pobranie id nowo wstawionego wiersza, korzysta z dodatkowej funkcji w celu zdobycia id nowo wstawianego zamówienia
            // query("SELECT id_zamowienia FROM zamowienia ORDER BY id_zamowienia DESC LIMIT 1", "get_id", "");

        // - pobranie id nowo wstawionego wiersza (nowo wstawianego zamówienia);
        $orderId = getLastInsertId($connection);

        if ($orderId === false) {
            return false;
        }

        $_SESSION["last_order_id"] = $orderId;

        return $orderId;
    }

    function get_last_book_id($polaczenie) { // admin\add-book-data.php;
        $bookId = getLastInsertId($polaczenie);

        if ($bookId === false) {
            return false;
        }

        $_SESSION["last-book-id"] = $bookId;

        return $bookId;
    }

    function addBookIntoWarehouse($connection) {
        $_SESSION["add-book-successful"] = true;

        return true;
    }

    /*function get_address_id($result) // wywołanie w funkcji register(); // rejestracja.php;
    {
        $row = $result->fetch(PDO::FETCH_ASSOC);
            $_SESSION['last_adres_id'] = $row["adres_id"];
        $result->closeCursor();
    }*/

    /*function display_order_details($result) {

        // get book details on book.php paeg
        $row = $result->fetch(PDO::FETCH_ASSOC);
        // echo "<br><br> row --> <br><br>";
        // print_r($row);
        // load the content from the external template file into string
        $orderDetails = file_get_contents("../template/book-page.php");
        // replace fields in $book string to book data from $result, display result content as HTML
        echo sprintf($orderDetails, $row["image_url"], $row["tytul"], $row["tytul"], $row["tytul"], $row["imie"], $row["nazwisko"], $row["rok_wydania"], $row["rating"], $row["liczba_ocen"], $row["liczba_komentarzy"], $row["nazwa_wydawcy"], $row["ilosc_stron"], $row["cena"], $row["id_ksiazki"], $row["id_ksiazki"], $row["id_ksiazki"], $row["id_ksiazki"], $status, $submit);
    }*/

	////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
	// admin -->

    function getAllOrders($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function get_all_books($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function get_orders_boxes($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function getOrderDetailsAdmin($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function getOrderSumAdmin($result) {
        $row = $result->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    function getOrderSummary($result) {
        $row = $result->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    function get_employee($result) {
            $row = $result->fetch(PDO::FETCH_ASSOC);
        $_SESSION["employee_id"] = $row["id_pracownika"];
            $result->closeCursor();
    }

    function getEmployeeId($result) { // get_employee_id // order.php - pobranie id pracownika z najmniejszą liczbą zamówień;

        $row = $result->fetch(PDO::FETCH_ASSOC);

        /*if($row === null) { // brak zwroconych. rekordow; (żaden pracownik nie był przypisany do żadnego zamówienia);
            // wybieramy losowego pracownika; $_SESSION["employee_id"];
            query("SELECT id_pracownika FROM pracownicy ORDER BY RAND() LIMIT 1", "get_employee", "");
        } else { // istnieje pracownik z najmniejszą liczbą przypisanych zamówień;

            $result->closeCursor();
        }*/

        $_SESSION["employee_id"] = $row["id_pracownika"];
    }

    /*function updateOrder($result) { // \admin\order-details.php
        $_SESSION["update-successful"] = false;
    }*/

    function showOrderStatusDate($result) {

        $row = $result->fetch(PDO::FETCH_ASSOC);

        $orderStatus = array_keys($row)[0]; // "termin_dostawy" || "data_dostarczenia"

        switch ($orderStatus) {

            case "termin_dostawy":

                $orderDate = file_get_contents("../template/admin/order-status-date.php");
                echo sprintf($orderDate, "Termin dostawy: ", $row["termin_dostawy"]);

                if(isset(array_keys($row)[1]) & !empty(array_keys($row)[1])) { // "Data wysłania"
                    $sentDate = file_get_contents("../template/admin/order-status-date.php");
                    echo sprintf($sentDate, "Data wysłania: ", $row["data_wysłania_zamowienia"]);
                }
                break;

            case "data_dostarczenia":
                $orderDate = file_get_contents("../template/admin/order-status-date.php");
                echo sprintf($orderDate, "Data dostarczenia: ", $row["data_dostarczenia"]);

                break;
        }

    }

    /*function archiveOrder($result) { // \admin\orders.php
        $_SESSION["archive-successful"] = false; // zamiast Z.S --> zapytanie typu UPDATE -> funkcja query zwraca true/false;
    }*/

    function get_book_details($result) { // ̶ ̶a̶d̶m̶i̶n̶/̶b̶o̶o̶k̶-̶d̶e̶t̶a̶i̶l̶s̶.̶p̶h̶p̶?̶%̶s̶

        // \admin\book-details.php  $_SESSION["book-id"],
        //                          $_SESSION["warehouse-id"];

        $row = $result->fetch(PDO::FETCH_ASSOC);

            // $_SESSION["status"] = $row["status"];

        $book = file_get_contents("../template/admin/book-details.php");

            /*echo sprintf($book, $row["tytul"], $row["imie"], $row["nazwisko"], $row["rok_wydania"], $row["cena"], $row["nazwa_wydawcy"], $row["opis"], $row["wymiary"], $row["ilosc_stron"], $row["oprawa"], $row["stan"], $row["srednia_ocen"], $row["image_url"], $row["liczba_ocen"], $row["ile_razy_sprzedana"], $row["nazwa_kategorii"], $row["nazwa_subkategorii"], $row["ilosc_dostepnych_egzemplarzy"], $row["nazwa"], $row["miejscowosc"], $row["numer_ulicy"], $row["kod_pocztowy"] );*/

        echo sprintf($book, $row["id_ksiazki"], $row["nazwa_magazynu"], $row["image_url"], $row["image_url"], $row["tytul"], $row["tytul"], $row["imie"], $row["nazwisko"], $row["rok_wydania"], $row["cena"], $row["nazwa_wydawcy"], $row["nazwa_kategorii"], $row["nazwa_subkategorii"], $row["wymiary"], $row["ilosc_stron"], ucfirst($row["oprawa"]), ucfirst($row["stan"]), $row["opis"], $row["srednia_ocen"], $row["liczba_ocen"], $row["ilosc_zamowien_w_ktorych_wystapila"], $row["liczba_klientow_posiadajacych_w_koszyku"], $row["liczba_sprzedanych_egzemplarzy"], $row["nazwa_magazynu"], $row["kraj"], $row["wojewodztwo"], $row["miejscowosc"], $row["ulica"], $row["numer_ulicy"], $row["kod_pocztowy"], $row["kod_miejscowosc"], $row["ilosc_dostepnych_egzemplarzy"]);

        //$_SESSION["warehouse-id"] = $row["nazwa_magazynu"]; // przycisk "edytuj" --> book-details.php --> edit-book.php

        // pole "ile_razy_sprzedana" - określa liczbę zamówień, w których znalazła się ta książka. (nie jest to liczba sprzedanych sztuk!)

        //$result->closeCursor();
    }

    function createMagazineSelectList($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function createAuthorSelectList($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function createPublisherSelectList($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function createCategorySelectList($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function createSubcategorySelectList($result) {
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    function countBooksAvailable($result) { // zlicz sumę wszystkich książek w magazynie
        // \admin\admin.php
            $row = $result->fetch(PDO::FETCH_ASSOC);
        $_SESSION["booksAmount"] = $row["liczba_ksiazek"];
    }

    function countpendingOrders($result) { // \admin\admin.php
        // liczba oczekujących zamówień (pending) --> status = "Oczekujące ..."
            $row = $result->fetch(PDO::FETCH_ASSOC);
        $_SESSION["pendingOrders"] = $row["liczba_zamowien"];
    }

    function countTotalSales($result) { // zlicz sumę wszystkich książek w magazynie
            // \admin\admin.php
            $row = $result->fetch(PDO::FETCH_ASSOC);
        $_SESSION["totalSale"] = $row["totalSale"];
    }

    function getSubcategories($result) { //  \admin\edit-book.php,  \user\index.php (!)

        // returns data in JSON format - instead text/html (as all other functions in this code);
            // subcategories - array();
            // add each subcategory - as an object to the array;
            // return array as JSON-encoded response;

        //                     $result ->
        // id_subkategorii	    nazwa	     id_kategorii
        //     1	        Programowanie	     4
        //     2	        Web development	     4

        //          $result for \user\index.php ->
        // id_subkategorii	    nazwa	     nazwa_kategorii AS id_kategorii
        //     1	        Programowanie	                 4
        //     2	        Web development	                 4

        $subcategories = []; // array();

        while($row = $result->fetch(PDO::FETCH_ASSOC)) {
            // define an associative array (key-value pairs)
/*$subcategory = [
    'id' => $row['id_subkategorii'],
    'name' => $row['nazwa'],
    'category_id' => $row['id_kategorii']
];*/

            $subcategory = [
                0 => $row['id_subkategorii'],
                1 => $row['nazwa'],
                2 => $row['id_kategorii']
            ];

            $subcategories[] = $subcategory; // This line appends the $subcategory array as a new element to the end of the $subcategories array during each iteration of the loop.
        }

        header('Content-Type: application/json'); // return DATA as JSON ;
        echo json_encode($subcategories); // show result data (JSON) ;

        //  json -->
        //
        //  [
        //     {
        //         "id": 1,
        //         "name": "Programowanie",
        //         "category_id": 4
        //     },
        //     {
        //         "id": 2,
        //         "name": "Web development",
        //         "category_id": 4
        //     }
        // ]
    }

    function validateFile($fileName) { // $fileName - name attribute of input type="file";

        $file = $_FILES[$fileName]; // validate and upload file; // sprawdzanie poprawności przesłanych plików

        if (
            isset($file["name"]) && !empty($file["name"]) &&
            isset($file["full_path"]) && !empty($file["full_path"]) &&
            isset($file["type"]) && !empty($file["type"]) &&
            isset($file["tmp_name"]) && !empty($file["tmp_name"]) &&
            $file['error'] === UPLOAD_ERR_OK &&
            $file['size'] !== 0
        ) { // file exists - has been sent (uploaded successfully);

            $filename = $file["name"];    // "001.png";
            $tmpPath = $file["tmp_name"]; // name of temp directory in server that store uploaded file;
                                          // C:\xampp\tmp\php39AB.tmp
            $destPath = "../assets/books/" . $filename; // ../assets/books/001.png;
            // file validation and sanitization;
            try {
                // validate file name
                if(!filter_var($file["name"], FILTER_SANITIZE_STRING)) {
                    throw new RuntimeException('Invalid file name');
                    //return false;
                }
                //   Undefined | Multiple Files | $_FILES Corruption Attack
                //   If this request falls under any of them, treat it invalid.
                // --> (Checking for invalid parameters or corrupted $_FILES array)
                if (
                    !isset($file['error']) ||
                    is_array($file['error'])
                ) {
                    throw new RuntimeException('Invalid parameters');
                    //return false;
                }
                switch ($file['error']) { // Check $_FILES['name']['error'] value.
                    case UPLOAD_ERR_OK:
                        break;
                    case UPLOAD_ERR_NO_FILE:
                        throw new RuntimeException('No file was uploaded'); // 4 - No file was uploaded;
                    case UPLOAD_ERR_INI_SIZE:  // file exceeds the upload_max_filesize directive in php.ini.
                    case UPLOAD_ERR_FORM_SIZE: //  file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form
                        throw new RuntimeException('Exceeded filesize limit');
                    default:
                        throw new RuntimeException('Unknown errors');
                        //return false;
                }

                // check size of file
                if ($file['size'] > 5000000) { // 5 MB
                    throw new RuntimeException('Exceeded filesize limit');
                    //return false;
                }

                // check the file MIME type (only allows "image/jpeg" and "image/png")
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                if (false === $ext = array_search(
                        $finfo->file($file['tmp_name']),
                        array(
                            'jpg' => 'image/jpeg',
                            'png' => 'image/png',
                        ),
                        true
                    )) {
                    throw new RuntimeException('Invalid file format (type)');
                    //return false;
                }

                // Move the uploaded file to the destination path
                    // You should name it uniquely.
                    // On this example, obtain safe unique name from its binary data.

                /*if(substr($fileName, 0, 3) === "add") {
                   // add new book image with unique name
                    if (!move_uploaded_file($tmpPath,
                        sprintf('../assets/books/%s.%s', sha1_file($file['tmp_name']), $ext)
                    )) {
                        throw new RuntimeException('Failed to move uploaded file');
                        //return false;
                    } else {
                        return true;
                    }
                } else { // "edit" - edit book;

                    //$destPath = "../assets/books/" . $_POST["edit-book-image_url"]; // ../assets/books/001.png;

                    if (!move_uploaded_file($tmpPath, $destPath)) {
                        throw new RuntimeException('Failed to move uploaded file');
                        //return false;
                    } else {
                        return true;
                    }
                }*/


                /*if (!move_uploaded_file($tmpPath, $destPath)) {  // A CO Z SANITYZACJĄ NAZWY PLIKU (?)
                    echo '<br>File uploaded successfully.';
                } else {
                    echo '<br>Error moving uploaded file.';
                }*/

                if (!move_uploaded_file($tmpPath, $destPath)) {
                    throw new RuntimeException('Failed to move uploaded file.');
                } else {
                    return true; // file uploaded successfully;
                }

                //echo 'File is uploaded successfully.';

                /*query("UPDATE ksiazki SET tytul=?, id_autora=?, rok_wydania=?, cena=?, id_wydawcy=?, image_url=?, opis=?, oprawa=?, ilosc_stron=?, wymiary=?, id_subkategorii=? WHERE ksiazki.id_ksiazki=?", "updateBookData", [$title, $author, $year, $price, $publisher, $filename, $desc, $cover, $pages, $dims, $subcategory, $bookId]);*/

            } catch (RuntimeException $e) {
                //echo $e->getMessage();
                // return false;
            }

        } else {                                   // file was not send (not uploaded);
            // error code (0 if no error occurred);
            //echo 'Error uploading file. (file NOT uploaded) - Error code: ' . $file['error'];
            return false;

        }
    }


    function addBook() {

    }

    function getBookData($result) {

        // returns data in JSON format - instead text/html (as all other functions in this code);
        // subcategories - array();
        // add each subcategory - as an object to the array;
        // return array as JSON-encoded response;

        $bookData = []; // array();

        while($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $data = [
                'id_ksiazki' => $row['id_ksiazki'],
                'tytul' => $row['tytul'],
                'id_autora' => $row['id_autora'],
                'rok_wydania' => $row['rok_wydania'],
                'cena' => $row['cena'],
                'id_wydawcy' => $row['id_wydawcy'],
                'image_url' => $row['image_url'],
                'opis' => $row['opis'],
                'oprawa' => $row['oprawa'],
                'ilosc_stron' => $row['ilosc_stron'],
                'wymiary' => $row['wymiary'],
                'id_subkategorii' => $row['id_subkategorii'],
                'id_kategorii' => $row['id_kategorii'],
                'id_magazynu' => $row['id_magazynu'],
                'ilosc_egzemplarzy' => $row['ilosc_egzemplarzy']
            ];
            $bookData[] = $data; // what does that line do ? how does it do ?
        }
        //header('Content-Type: application/json');
        //echo json_encode($bookData);
        return $bookData;
    }

    function getCategoryData($result) {  // \admin\edit-category.php

        // returns data in JSON format - instead text/html (as all other functions in this code);
        // return array as JSON-encoded response;

        $categoryData = []; // array();

        while($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $data = [
                'id_kategorii' => $row['id_kategorii'],
                'nazwa' => $row['nazwa']
            ];
            $categoryData[] = $data; // what does that line do ? how does it do ?
        }
        //header('Content-Type: application/json');
        echo json_encode($categoryData);
    }

    function verifyCategoryNameTaken($result) {

        // \admin\edit-category-data.php

        $_SESSION["categoryNameTaken"] = true;
    }

    /*function updateCategoryName($result) {
        $_SESSION["update-category-successful"] = true;
    }*/


    /*function createEditForm($result) {
        $row = $result->fetch(PDO::FETCH_ASSOC);

        //$_SESSION["status"] = $row["status"];

        $bookForm = file_get_contents("../template/admin/edit-book.php");

        echo sprintf($bookForm, $row["tytul"], $row["rok_wydania"], $row["opis"], $row["ilosc_stron"], $row["wymiary"]);

        $result->closeCursor();
    }*/

    ////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

	// Funkcja ustanawiająca połączenie z bazą danych i realizująca zapytanie sql
    // "służy do uzyskania wyników z bazy danych i przekazania ich do zewnętrznej funkcji w celu dalszej obróbki"

	// $query - zapytanie sql
    // $fun - funkcja wyświetlająca dane
    //        nazwa funkcji, która zostanie wywołana, gdy zapytanie zostanie wykonane pomyślnie.
    // $value - wartość będąca parametrem funkcji sprintf / vsprintf (pojedyncza zmienna lub TABLICA)

    function displayBooks($category) // $_SESSION["kategoria"] - nazwa kategorii (string)
    {
        // alias dla funkcji query() -> index.php
        if($category == "Wszystkie")
        {
                                    //query("SELECT id_ksiazki, tytul, cena, rok_wydania, kategoria FROM ksiazki", "get_books", "");
                                    /*query("SELECT ks.id_ksiazki, ks.image_url, ks.tytul, ks.cena, ks.rok_wydania,
                                    ks.kategoria,
                                    ks.rating, au.imie, au.nazwisko FROM ksiazki AS ks, autor AS au WHERE ks.id_autora = au.id_autora", "get_books", "");/*
                                    //query("SELECT ks.id_ksiazki, ks.image_url, ks.tytul, ks.cena, ks.rok_wydania, ks.kategoria, ks.rating, au.imie, au.nazwisko FROM ksiazki AS ks, autor AS au WHERE kategoria LIKE ? AND ks.id_autora = au.id_autora", "get_books",  $_SESSION['kategoria']);*/

            /*query("SELECT ks.id_ksiazki, ks.image_url, ks.tytul, ks.cena, ks.rok_wydania, ks.rating,
                                     kt.nazwa, sb.id_kategorii,
                                        au.imie, au.nazwisko
                                     FROM ksiazki AS ks, autor AS au, kategorie AS kt, subkategorie AS sb
                                     WHERE ks.id_autora = au.id_autora AND sb.id_kategorii = kt.id_kategorii AND ks.id_subkategorii = sb.id_subkategorii
                                     ", "get_books", "");*/

            // dodanie statusu - "dostępna / niedostępna" -->

            return query("SELECT
                            ks.id_ksiazki, ks.image_url, ks.tytul, ks.cena, ks.rok_wydania, ks.rating, 
                            kt.nazwa, sb.id_kategorii, 
                            au.imie, au.nazwisko,
                            SUM(warehouse_books.ilosc_dostepnych_egzemplarzy) AS ilosc_egzemplarzy
                        FROM 
                            books AS ks
                        JOIN 
                            author AS au ON ks.id_autora = au.id_autora
                        JOIN 
                            subcategories AS sb ON ks.id_subkategorii = sb.id_subkategorii
                        JOIN 
                            categories AS kt ON sb.id_kategorii = kt.id_kategorii
                        LEFT JOIN 
                            warehouse_books ON warehouse_books.id_ksiazki = ks.id_ksiazki
                        GROUP BY ks.id_ksiazki", "getBooks", []); // dane o ksiażce + ilość egzemplarzy na stanie
        }
        else
        {
            //query("SELECT id_ksiazki, tytul, cena, rok_wydania, kategoria FROM ksiazki WHERE kategoria LIKE ?", "get_books", $kategoria);
            /*query("SELECT ks.id_ksiazki, ks.image_url, ks.tytul, ks.cena, ks.rok_wydania, ks.rating, kt.nazwa, sb.id_kategorii, au.imie, au.nazwisko
                         FROM ksiazki AS ks, autor AS au, kategorie AS kt, subkategorie AS sb
                         WHERE kt.nazwa LIKE ? AND ks.id_autora = au.id_autora
                         AND sb.id_kategorii = kt.id_kategorii AND ks.id_subkategorii = sb.id_subkategorii", "get_books",  $_SESSION['kategoria']);*/

            // dodanie statusu - "dostępna / niedostępna" -->

            return query("SELECT
                            ks.id_ksiazki, ks.image_url, ks.tytul, ks.cena, ks.rok_wydania, ks.rating, 
                            kt.nazwa, sb.id_kategorii, 
                            au.imie, au.nazwisko,
                            SUM(warehouse_books.ilosc_dostepnych_egzemplarzy) AS ilosc_egzemplarzy
                        FROM 
                            books AS ks
                        JOIN 
                            author AS au ON ks.id_autora = au.id_autora
                        JOIN 
                            subcategories AS sb ON ks.id_subkategorii = sb.id_subkategorii
                        JOIN 
                            categories AS kt ON sb.id_kategorii = kt.id_kategorii
                        LEFT JOIN 
                            warehouse_books ON warehouse_books.id_ksiazki = ks.id_ksiazki
                        WHERE kt.nazwa LIKE ?
                        GROUP BY ks.id_ksiazki", "getBooks", $_SESSION["category"]); // dane o ksiażce + ilość egzemplarzy na stanie

        // WHERE kt.nazwa LIKE ?

        }
    }

    function displayBooksWithSubcategory($category, $subcategory) // nazwa kategorii (string), nazwa podkategorii (string)
    {
        // dodanie statusu - "dostępna / niedostępna" -->

        return query("SELECT
                        ks.id_ksiazki, ks.image_url, ks.tytul, ks.cena, ks.rok_wydania, ks.rating, 
                        kt.nazwa, sb.id_kategorii, 
                        au.imie, au.nazwisko,
                        SUM(warehouse_books.ilosc_dostepnych_egzemplarzy) AS ilosc_egzemplarzy
                    FROM 
                        books AS ks
                    JOIN 
                        author AS au ON ks.id_autora = au.id_autora
                    JOIN 
                        subcategories AS sb ON ks.id_subkategorii = sb.id_subkategorii
                    JOIN 
                        categories AS kt ON sb.id_kategorii = kt.id_kategorii
                    LEFT JOIN 
                        warehouse_books ON warehouse_books.id_ksiazki = ks.id_ksiazki
                    WHERE kt.nazwa LIKE ? AND sb.nazwa LIKE ?
                    GROUP BY ks.id_ksiazki", "getBooks", [$_SESSION["category"], $_SESSION["subcategory"]]); // dane o ksiażce + ilość egzemplarzy na stanie
    }


    // Model - odpowiedzialny za reprezentację danych biznesowych, logikę aplikacji oraz dostęp do bazy danych.
    // W kontekście kodu, który podałeś, funkcja query() odpowiada za wykonanie zapytań do bazy danych, co oznacza, że pełni rolę modelu.

    // $fun - nazwa funkcji, która będzie obsługiwać wynik zapytania.

    function getClients($result) {

        while ( $row = $result->fetch(PDO::FETCH_NUM) ) {
            foreach ($row as $value) {
                if($value != ' ') {
                    echo $value . "<br>";
                }

            }

        }

    }

// Poprzednia implementacja query() oparta na MySQLi, zachowana do porównania:
//function query($query, $fun, $values) {
//
// // $query - SQL - "SELECT imie, nazwisko FROM klienci";
//
// // $fun   - callback function
// // - wywołaj funkcję tylko wtedy, jeśli $result --> - jest obiektem, który posiada conajmniej jeden wiersz (num_rows) <-- zapytania typu SELECT
// //                                                  - posiada wartość == "true" (bool) <-- dla zapytań INSERT, UPDATE, DELETE
// //                                                    ORAZ stan BD został zmieniony (zaktualizowany, wstawiony, usunięty wiersz)
//
// // jeśli nie udało się wykonać zapytania, $result zwróci false;
// // ---------------------------------------------------------------------------------------------------------------------
//
//     require "connect.php";
//
//     mysqli_report(MYSQLI_REPORT_STRICT);
//
//     try {
//
//         $connection = new mysqli($host, $db_user, $db_password, $db_name);
//
//         if ($connection->connect_errno) {
//
//             throw new Exception(mysqli_connect_errno()); // failed to connect to DB;
//
//         } else {
//
//             if (!is_array($values)) {
//                 $values = [$values];
//             }
//
//             for($i = 0; $i < count($values); $i++) {
//                 $values[$i] = mysqli_real_escape_string($connection, $values[$i]);
//             }
//
//             if ($result = $connection->query(vsprintf($query, $values))) {
//
//                 if ($result instanceof mysqli_result) {
//
//                     if ($result->num_rows) {
//
//                         //$fun($result);
//                         return $fun($result);
//
//                     } /*else {
//
//                         // nie zrwócono żadnych wierszy ! (SELECT)
//                     }*/
//
//                 } elseif ($result === true) { // (bool - true) - dla zapytań INSERT, UPDATE, DELETE ...
//
//                     if ($connection->affected_rows) { // && $fun
//
//                         if ($fun) {
//
//                             $fun($connection); // jeśli wymagane jest pobranie id ostatnio wstawionego wiersza - wywołaj funkcję;
//
//                         } else {
//
//                             return true;
//
//                         }
//
//                     } else {
//
//                         return false;
//
//                     }
//                 }
//
//             } else {
//
//                 throw new Exception($connection->error);
//
//             }
//
//             $connection->close();
//
//         }
//
//     } catch(Exception $e) {
//
//         return false;
//
//     }
//
// }

    function getDatabaseConnection() {
        static $connection = null; // Używa statycznej zmiennej, więc pierwsze wywołanie tworzy PDO, a kolejne wywołania w tym samym żądaniu korzystają z tego samego połączenia

        if ($connection === null) {
            require "connect.php";

            $connection = new PDO(
                "mysql:host=$host;dbname=$db_name;charset=utf8mb4",
                $db_user,
                $db_password
            );
            $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }

        return $connection;
    }

    function handleDatabaseException(PDOException $e) {
        // PROD
        // error_log('Database error: ' . $e->getMessage());
        // echo "<span style='color: red;'>A server error occurred. Please try again later</span>";

        // DEV
        error_log('Database error: ' . $e->getMessage());
        $message = htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8");
        $file = htmlspecialchars($e->getFile(), ENT_QUOTES, "UTF-8");
        echo "<span style='color: red;'>An exception occurred in the database: $message<br>File: $file<br>Line: {$e->getLine()}</span>";
    }

    function query($query, $fun, $values) {
        // Odczyty nadal zwracają dane lub wynik callbacku. Udane zapytanie zapisu zwraca true albo wynik callbacku — także wtedy, gdy UPDATE nie zmienił wartości. Wyjątek PDO powoduje zwrócenie false
        try {
            $connection = getDatabaseConnection();

            if (!is_array($values)) {
                $values = [$values];
            }

            $stmt = $connection->prepare($query);
            $stmt->execute($values);

            if ($stmt->columnCount() > 0) { // SELECT
                return $fun ? $fun($stmt) : $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            return $fun ? $fun($connection) : true; // INSERT || UPDATE || DELETE
        } catch (PDOException $e) {
            handleDatabaseException($e);
            return false;
        }
    }

?>
