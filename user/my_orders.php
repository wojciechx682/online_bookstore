<?php
    require_once "../authenticate-user.php";
?>

<!DOCTYPE HTML>
<html lang="pl">

<?php require "../view/head.php"; ?>

<body>

<div id="main-container">

    <?php require "../view/header-container.php"; ?>

	<div id="container">

        <main>

            <?php require "../view/account-nav.php"; ?>

            <div id="content">

                <h3 class="account-header">Historia zamówień</h3>

                <?php

                    $orderRows = query("SELECT zm.id_zamowienia, zm.data_zlozenia_zamowienia, zm.status, zm.termin_dostawy, zm.data_wysłania_zamowienia, zm.data_dostarczenia, zm.komentarz,
                                  fd.nazwa AS forma_dostawy, fd.cena AS koszt_dostawy, 
                                  pl.kwota AS suma, 
                                  mp.nazwa AS sposob_platnosci, mp.oplata AS koszt_platnosci
                           FROM orders AS zm, 
                                delivery_methods AS fd, 
                                payments AS pl, 
                                payment_methods AS mp 
                           WHERE zm.id_formy_dostawy = fd.id_formy_dostawy AND zm.id_zamowienia = pl.id_zamowienia AND pl.id_metody_platnosci = mp.id_metody_platnosci AND id_klienta = ?", "getOrders", $_SESSION['id']);

                    $orderTemplate = file_get_contents("../template/order-details.php");
                    $bookTemplate = file_get_contents("../template/order-details-book.php");
                    if (is_array($orderRows)) {
                        foreach ($orderRows as $orderRow) {
                            echo sprintf($orderTemplate, $orderRow["data_zlozenia_zamowienia"], $orderRow["status"], $orderRow["id_zamowienia"], $orderRow["sposob_platnosci"]);

                            $detailRows = query("SELECT id_ksiazki, ilosc FROM order_details WHERE id_zamowienia = ?", "getOrderDetails", $orderRow["id_zamowienia"]);
                            if (is_array($detailRows)) {
                                $productNo = 1;
                                foreach ($detailRows as $detailRow) {
                                    $bookRow = query("SELECT tytul, cena, au.imie, au.nazwisko, rok_wydania, image_url FROM books AS ks, author AS au WHERE ks.id_autora = au.id_autora AND ks.id_ksiazki = ?", "orderDetailsGetBook", $detailRow["id_ksiazki"]);
                                    if (is_array($bookRow)) {
                                        echo sprintf($bookTemplate, $productNo, $detailRow["id_ksiazki"], $bookRow["image_url"], $bookRow["tytul"], $bookRow["tytul"], $bookRow["tytul"], $detailRow["id_ksiazki"], $bookRow["tytul"], $bookRow["tytul"], $bookRow["imie"], $bookRow["nazwisko"], $bookRow["rok_wydania"], $productNo, $detailRow["ilosc"], $productNo, $bookRow["cena"]);
                                    }
                                    $productNo++;
                                }
                            }

                            $expectedDate = $orderRow["termin_dostawy"];
                            $expectedDateFormatted = null;
                            if (is_string($expectedDate) && $expectedDate !== "" && $expectedDate !== "0000-00-00") {
                                $parsedDate = DateTime::createFromFormat("!Y-m-d", $expectedDate);
                                $dateErrors = DateTime::getLastErrors();
                                if ($parsedDate !== false && ($dateErrors === false || ($dateErrors["warning_count"] === 0 && $dateErrors["error_count"] === 0))) {
                                    $expectedDateFormatted = $parsedDate->format("d-m-Y");
                                }
                            }

                            $sentDate = $orderRow["data_wysłania_zamowienia"];
                            $deliveredDate = $orderRow["data_dostarczenia"];
                            $paymentFee = $orderRow["koszt_platnosci"] !== "0.00"
                                ? sprintf('<div class="order-sum-info"><span>Pobranie</span> %s PLN</div>', $orderRow["koszt_platnosci"])
                                : "";

                            if ($orderRow["status"] === "W trakcie realizacji" && $expectedDateFormatted !== null) {
                                $sumTemplate = file_get_contents("../template/order-sum-order-in-progress.php");
                                echo sprintf($sumTemplate, $orderRow["forma_dostawy"], $expectedDateFormatted, $orderRow["koszt_dostawy"], $paymentFee, $orderRow["suma"]);
                            } elseif ($orderRow["status"] === "Wysłano" && $expectedDateFormatted !== null && !empty($sentDate) && $sentDate !== "0000-00-00 00:00:00") {
                                $sumTemplate = file_get_contents("../template/order-sum-order-sent.php");
                                echo sprintf($sumTemplate, $orderRow["forma_dostawy"], $expectedDateFormatted, $sentDate, $orderRow["koszt_dostawy"], $paymentFee, $orderRow["suma"]);
                            } elseif ($orderRow["status"] === "Dostarczono" && !empty($deliveredDate) && $deliveredDate !== "0000-00-00") {
                                $sumTemplate = file_get_contents("../template/order-sum-order-delivered.php");
                                echo sprintf($sumTemplate, $deliveredDate, $orderRow["koszt_dostawy"], $paymentFee, $orderRow["suma"]);
                            } elseif ($orderRow["status"] === "Zarchiwizowane") {
                                $sumTemplate = file_get_contents("../template/order-sum-order-archived.php");
                                echo sprintf($sumTemplate, $orderRow["forma_dostawy"], $orderRow["koszt_dostawy"], $paymentFee, $orderRow["suma"]);
                            } else {
                                $sumTemplate = file_get_contents("../template/order-sum.php");
                                echo sprintf($sumTemplate, $orderRow["forma_dostawy"], $orderRow["koszt_dostawy"], $paymentFee, $orderRow["suma"]);
                            }

                            echo "</div>";
                        }
                    }
                    unset($_SESSION["order_details_books_id"], $_SESSION["order_details_books_quantity"], $_SESSION["termin_dostawy"], $_SESSION["data_wysłania_zamowienia"], $_SESSION["data_dostarczenia"], $_SESSION["book-id"], $_SESSION["avg_rating"], $_SESSION["rating"], $_SESSION["id_ksiazki"], $_SESSION["comments"]);

                    // zamówienia danego klienta; -- wiele wierszy --> id_zamowienia, data_zloz, status, termin_dostawy, data_wysłania_zamowienia, data_dostarczenia, forma_dostarczenia;

                        // id_zamowienia            - 1263
                        // data_zlozenia_zamowienia - 2023-08-29 14:32:31
                        // status                   - Oczekujące na potwierdzenie
                        // termin_dostawy           - 0000-00-00
                        // data_wysłania_zamowienia - 0000-00-00 00:00:00
                        // data_dostarczenia        - 0000-00-00
                        // komentarz                - ""
                        // forma_dostawy            - Kurier DPD
                        // suma                     - 301.65
                        // sposob_platnosci         - Blik
                ?>

            </div>

        </main>

    </div>

    <script>displayNav();</script>

    <?php require "../view/footer.php"; ?>

</div>

<script>

    content = document.getElementById("content");
    content.style.overflow = "auto";

    // set order status "Zarchiwizowane" text-color to green;

    let orderStatus = document.querySelectorAll('div.order div.order-status');

    console.log("\n\norder-status -> ", orderStatus);
    console.log("\n\norder-status -> ", typeof orderStatus);

    for(let i=0; i<orderStatus.length; i++) {
        if(orderStatus[i].innerHTML == "Zarchiwizowane") {
            orderStatus[i].style.color = "#cb2f2f";
            orderStatus[i].style.fontWeight = "bold";
        }
    }

</script>

</body>
</html>
