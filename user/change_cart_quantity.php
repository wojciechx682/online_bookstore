<?php

    require_once "../authenticate-user.php";

    header('Content-Type: application/json');

    if (!isset($_POST['book-id'], $_POST['book-amount'])) {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Brak wymaganych danych.'
        ]);

        exit();
    }

    $bookId = filter_input(INPUT_POST, 'book-id', FILTER_VALIDATE_INT);
    $bookAmount = filter_input(INPUT_POST, 'book-amount', FILTER_VALIDATE_INT);

    if ($bookId === false || $bookAmount === false) {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Nieprawidłowe dane.'
        ]);

        exit();
    }

    if ($bookAmount < 1) {
        $bookAmount = 1;
    }

    try {

        query(
            "UPDATE shopping_cart
             SET ilosc = ?
             WHERE id_klienta = ?
               AND id_ksiazki = ?",
            "",
            [$bookAmount, $_SESSION['id'], $bookId]
        );

        query(
            "SELECT SUM(ilosc) AS suma
             FROM shopping_cart
             WHERE id_klienta = ?",
            "countCartQuantity",
            $_SESSION['id']
        );

        $_SESSION["suma_zamowienia"] = query(
            "SELECT ROUND(SUM(ko.ilosc * ks.cena), 2) AS suma
             FROM customers kl
             JOIN shopping_cart ko ON kl.id_klienta = ko.id_klienta
             JOIN books ks ON ko.id_ksiazki = ks.id_ksiazki
             WHERE kl.id_klienta = ?
             GROUP BY kl.id_klienta",
            "countCartSum",
            $_SESSION['id']
        ) ?? 0;

        echo json_encode([
            'success' => true,
            'koszyk_ilosc_ksiazek' => $_SESSION['koszyk_ilosc_ksiazek'],
            'suma_zamowienia' => $_SESSION['suma_zamowienia']
        ]);

    } catch (Exception $e) {

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Wystąpił błąd serwera.'
            // Podczas developmentu możesz zwrócić:
            // 'message' => $e->getMessage()
        ]);
    }

    exit();
