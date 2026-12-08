<?php
    // check if user is logged-in, and user-type is "client" - if not, redirect to login page ;
    require_once "../authenticate-user.php";

    if ( !isset($_SESSION["koszyk_ilosc_ksiazek"]) || $_SESSION['koszyk_ilosc_ksiazek'] === 0) {

        $_SESSION["order-error"] = "Aby złożyć zamówienie, dodaj książki do koszyka";
        header('Location: koszyk.php', true, 303); exit();
    }

    unset($_SESSION["delivery-price"], $_SESSION["payment-price"]);
?>

<!DOCTYPE HTML>
<html lang="pl">

<?php require "../view/head.php"; ?>

<body>

    <div id="main-container">

        <?php require "../view/header-container.php"; ?>

        <div id="container">

            <main>

                <div id="content" class="shopping-cart">

                    <h3 id="cart-header">Złóż zamówienie</h3>

                    <?php
                        /*echo '<pre>';
                        var_dump($_SESSION);
                        echo '</pre>'; echo "<br>";*/

                        /*echo '<pre>';
                        var_dump($_SESSION["payment-methods"]);
                        echo '</pre>'; echo "<br><br>";*/

                        //echo var_dump($_SESSION["delivery-types"]); echo "<br>";

                        $cartRows = query("SELECT kl.id_klienta,
                                      ko.id_ksiazki, ko.ilosc, 
                                      ks.tytul, ks.cena, ks.rok_wydania, ks.image_url, 
                                      au.imie, au.nazwisko,
                                      sb.nazwa AS podkategoria, kt.nazwa AS kategoria
                               FROM customers AS kl, 
                                    shopping_cart AS ko, 
                                    books AS ks, 
                                    author AS au,
                                    subcategories AS sb,
                                    categories AS kt                                                                                   
                               WHERE kl.id_klienta = ko.id_klienta AND 
                                     ko.id_ksiazki = ks.id_ksiazki AND 
                                     ks.id_autora = au.id_autora AND    
                                     sb.id_subkategorii = ks.id_subkategorii
                                     AND sb.id_kategorii = kt.id_kategorii AND
                                     kl.id_klienta=?", "getProductsFromCart", $_SESSION["id"]);

                        $cartSum = query("SELECT ROUND(SUM(ko.ilosc * ks.cena), 2) AS suma
                                          FROM customers AS kl, shopping_cart AS ko, books AS ks
                                          WHERE kl.id_klienta = ? AND kl.id_klienta = ko.id_klienta AND ko.id_ksiazki = ks.id_ksiazki
                                          GROUP BY kl.id_klienta", "countCartSum", $_SESSION["id"]);
                        $_SESSION["suma_zamowienia"] = $cartSum;

                        $cartTemplate = file_get_contents("../template/cart-products.php");
                        if (is_array($cartRows)) {
                            $i = 0;
                            foreach ($cartRows as $row) {
                                echo sprintf($cartTemplate, $i, $row["id_ksiazki"], $row["image_url"], $row["tytul"], $row["tytul"], $row["id_ksiazki"], $row["tytul"], $row["tytul"], $row["cena"], $row["rok_wydania"], $row["imie"], $row["nazwisko"], $row["kategoria"], $row["podkategoria"], $row["id_ksiazki"], $row["id_ksiazki"], $row["id_ksiazki"], $row["ilosc"], $row["id_ksiazki"], $row["id_ksiazki"], $row["id_ksiazki"]);
                                $i++;
                            }
                        }

                        $deliveryTypes = query("SELECT fd.id_formy_dostawy AS id, fd.nazwa, fd.cena FROM delivery_methods AS fd", "getDeliveryTypes", []);
                        $_SESSION["delivery-types"] = is_array($deliveryTypes) ? $deliveryTypes : [];

                        $paymentMethods = query("SELECT mp.id_metody_platnosci AS id, mp.nazwa, mp.oplata FROM payment_methods AS mp", "getPaymentMethods", []);
                        $_SESSION["payment-methods"] = is_array($paymentMethods) ? $paymentMethods : [];

                    ?>

                    <form action="order.php" method="post" id="submit-order">

                        <p>
                            <strong>
                                Wybierz formę dostawy
                            </strong>
                        </p>

                        <div id="delivery-type">

                            <?php
                                foreach ($_SESSION["delivery-types"] as $name => $values) {

                                    $deliveryOption = file_get_contents("../template/delivery-option.php");

                                    echo sprintf($deliveryOption, $name, strtolower(str_replace([" ", "/"], ["_", ""], $name)), $name, $name, $name, $values["cena"]);
                                }
                            ?>

                        </div>

                        <p>
                            <strong>
                                Wybierz metodę płatności
                            </strong>
                        </p>

                        <div id="payment-method">

                        <?php

                            foreach ($_SESSION["payment-methods"] as $name => $values) {

                                $paymentMethod = file_get_contents("../template/payment-method.php");

                                echo sprintf($paymentMethod, $name, strtolower(str_replace([" ", "/"], ["_", ""], $name)), $name, $name, $name, $values["oplata"]);
                            }
                        ?>

                        </div>

                        <h3 id="cart-header" class="address-data">Dane adresowe</h3>

                            <div class="order-address-data">
                                <?= $_SESSION["imie"] . " " . $_SESSION["nazwisko"]; ?>
                            </div>
                            <div class="order-address-data">
                                <?= $_SESSION["miejscowosc"] . ", "; ?>
                                <?= !empty($_SESSION["ulica"]) ? (" " . $_SESSION["ulica"] . " ") : " "; ?>
                                <?= $_SESSION["numer_domu"] . " "; ?>



                            </div>
                            <div class="order-address-data">
                                <?= $_SESSION["kod_pocztowy"] . " " . $_SESSION["kod_miejscowosc"]; ?>
                            </div>

                        <!--<button id="edit-user-data">Edytuj</button>-->

                        <hr id="submit-order">

                        <h3 id="order-sum">
                            <span class="order-sum order-sum-cart">suma</span><?= $_SESSION["suma_zamowienia"]; ?> PLN
                        </h3>



                        <button type="submit" class="btn-link btn-link-static">
                            Zamawiam
                        </button>

                    </form>

                    <p>
                        <strong id="order-error">
                            <?php
                                if (isset($_SESSION["order-error"])) {
                                    echo $_SESSION["order-error"];
                                    unset($_SESSION["order-error"]);
                                }
                            ?>
                        </strong>
                    </p>

                </div>

            </main>

        </div>

        <?php require "../view/footer.php"; ?>

        <script>

            let form = document.getElementById("submit-order");

            form.addEventListener("submit", (event) => {

                let deliveryType = Array.from(form.querySelectorAll('input[name="delivery-type"]'));
                let paymentMethod = Array.from(form.querySelectorAll('input[name="payment-method"]'));

                let deliveryTypeChecked = deliveryType.filter(input => input.checked);
                let paymentMethodChecked = paymentMethod.filter(input => input.checked);

                let errorMessage = document.getElementById("order-error");

                if(deliveryTypeChecked.length <= 0) {

                    errorMessage.innerHTML = "Aby złożyć zamówienie, wybierz formę dostawy";

                } else if (paymentMethodChecked.length <= 0) {

                    errorMessage.innerHTML = "Aby złożyć zamówienie, wybierz metodę płatności";

                } else {
                    form.submit();
                }

                event.preventDefault();

            });

            document.addEventListener('DOMContentLoaded', function() {

                let deliveryTypes = document.querySelectorAll("input[type='radio'][name='delivery-type']");
                let paymentmethods = document.querySelectorAll("input[type='radio'][name='payment-method']");

                deliveryTypes.forEach(function(deliveryType) {

                    deliveryType.addEventListener('change', function() {

                        let price = parseFloat(this.closest('.option').querySelector('.delivery-price').textContent);

                        console.log("price = ", price);

                        $.ajax({
                            type: "POST",
                            url: "update-order-sum.php",
                            data: {
                                "delivery-price": price
                            },
                            success: function(data) {
                                let orderSum = JSON.parse(data).suma_zamowienia.toFixed(2);
                                let header = document.getElementById("order-sum");
                                header.lastChild.textContent = orderSum + " PLN";
                            }
                        });
                    });
                });

                paymentmethods.forEach(function(paymentMethod) {

                    paymentMethod.addEventListener('change', function() {

                        let selectedPaymentMethod = this.value;

                        let price = parseFloat(this.closest('.option').querySelector('.payment-price').textContent);

                        console.log("price = ", price);

                        $.ajax({
                            type: "POST",
                            url: "update-order-sum.php",
                            data: {
                                "payment-price": price
                            },
                            timeout: 2000,
                            success: function(data) {

                                //let orderSum = Number(data.suma_zamowienia).toFixed(2);
                                let orderSum = JSON.parse(data).suma_zamowienia.toFixed(2);
                                let header = document.getElementById("order-sum");
                                header.lastChild.textContent = orderSum + " PLN";
                            }
                        });
                    });
                });

            });

        </script>

    </div> <!-- #main-container -->

    <script src="../scripts/change_cart_quantity.js"></script> <!-- Ajax - zmiany ilości książek w koszyku -->

</body>
</html>
