<?php

    require_once "../start-session.php";

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        if (isset($_POST["input-search-nav"])) { // title of the book from left nav-bar

            validateSearchNavTitle();

        } elseif (isset($_POST["category"])) { // name of the category from main top nav-bar list

            validateCategory();

        } elseif (isset($_POST["input-search"])) { // main search (top-left)

            validateMainInputSearch();

        } elseif (isset($_POST["adv-search-title"]) && isset($_POST["adv-search-category"]) && isset($_POST["adv-search-author"]) && isset($_POST["year-min"]) && isset($_POST["year-max"])) {

            validateAdvancedSearch();
            
        }

        header('Location: ' . $_SERVER["REQUEST_URI"], true, 303);
        exit();
    }

    if (empty($_SESSION["category"])) {

        $_SESSION["category"] = "Wszystkie";
    }

?>

<!DOCTYPE HTML>
<html lang="pl">

<?php require "../view/head.php"; ?>

<body>

    <div id="main-container">

        <?php require "../view/header-container.php"; ?>

        <div id="container">

            <main>

                <aside id="book-filters">

                    <div id="nav" class="nav-visible">

                        <?= "<h3>".$_SESSION["category"]; ?>

                        <?= isset($_SESSION["subcategory"]) ? " / " . $_SESSION["subcategory"] . "</h3>" : ""; ?>

                        <h3>
                            <label for="sortBy">Sortowanie</label>
                        </h3>

                        <select id="sortBy">
                            <option data-sort="price" data-order="asc">ceny rosnąco</option>
                            <option data-sort="price" data-order="desc">ceny malejąco</option>
                            <option data-sort="title" data-order="asc">nazwy A-Z</option>
                            <option data-sort="title" data-order="desc">nazwy Z-A</option>
                            <option data-sort="year" data-order="asc">Najstarszych</option>
                            <option data-sort="year" data-order="desc">Najnowszych</option>
                        </select>

                        <h3>
                            <label for="value-min">Cena</label>
                        </h3>

                        <div id="price-range">
                                <label>
                                    <span>
                                        Min
                                    </span>
                                        <input type="number" id="min-price" step="1" min="5">
                                </label>
                            <label>
                                <span>
                                    Max
                                </span>
                                    <input type="number" id="max-price" step="1" max="150">
                            </label>

                            <div id="price-slider"> </div>
                        </div>

                        <div id="input-search-nav-div">

                            <label for="input-search-nav">
                                <h3>Tytyuł</h3>
                            </label>

                            <form method="post">
                                    <input type="search" name="input-search-nav" id="input-search-nav" placeholder="Tytuł książki">
                                <button type="submit">
                                    <i class="icon-search"></i>
                                </button>
                            </form>

                        </div>

                        <h3>
                            <label for="all-authors">Autorzy</label>
                        </h3>

                        <ul id="ul-authors">
                            <?php
                                //query("SELECT DISTINCT imie, nazwisko, id_autora FROM author ORDER BY imie", "getAuthors", "");

                                if ($_SESSION["category"] != "Wszystkie") {
                                    $authors = query("SELECT au.id_autora, au.imie, au.nazwisko, COUNT(bk.id_autora) AS ilosc_ksiazek
                                                 FROM author AS au, books AS bk, subcategories AS sb, categories AS kt
                                                 WHERE au.id_autora = bk.id_autora AND bk.id_subkategorii = sb.id_subkategorii AND sb.id_kategorii = kt.id_kategorii AND kt.nazwa = ?
                                                 GROUP BY au.id_autora", "getAuthors", $_SESSION["category"]);
                                } else {
                                    $authors = query("SELECT au.id_autora, au.imie, au.nazwisko, COUNT(bk.id_autora) AS ilosc_ksiazek
                                                 FROM author AS au, books AS bk, subcategories AS sb, categories AS kt
                                                 WHERE au.id_autora = bk.id_autora AND bk.id_subkategorii = sb.id_subkategorii AND sb.id_kategorii = kt.id_kategorii
                                                 GROUP BY au.id_autora", "getAuthors", []);
                                }

                                echo '<li><label><input type="checkbox" name="author-checkbox" class="author-checkbox" id="all-authors">Wszyscy</label></li>';
                                if (is_array($authors)) {
                                    $authorTemplate = file_get_contents("../template/content-authors.php");
                                    foreach ($authors as $author) {
                                        echo sprintf($authorTemplate, $author["id_autora"], $author["imie"], $author["nazwisko"], $author["imie"], $author["nazwisko"], $author["ilosc_ksiazek"]);
                                    }
                                }
                            ?>
                        </ul>

                        <button id="filter-authors">Zastosuj</button>

                        <h3>Status</h3>

                        <ul id="ul-book-status-list">
                            <li>
                                <label>
                                    <input type="checkbox" name="available" class="book-status-checkbox" value="dostępna">dostępna
                                </label>
                            </li>
                            <li>
                                <label>
                                    <input type="checkbox" name="not-available" class="book-status-checkbox" value="niedostępna">niedostępna
                                </label>
                            </li>
                        </ul>

                        <button id="filter-book-status">Zastosuj</button>

                    </div>

                </aside>

                <div id="content">

                    <div id="content-books">

                        <?php

                            $bookRows = [];

                            if (isset($_SESSION["input-search"])) {

                                $searchValue = $_SESSION["input-search"];

                                unset($_SESSION["input-search"]);

                                $bookRows = query("SELECT ks.id_ksiazki, ks.image_url, ks.tytul, ks.cena, ks.rok_wydania, ks.rating,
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
                                        WHERE ks.tytul LIKE CONCAT('%', ?, '%')
                                        GROUP BY ks.id_ksiazki", "getBooks", $searchValue);
                            }

                            elseif (isset($_SESSION["input-search-nav"])) {

                                $searchValue = $_SESSION["input-search-nav"];

                                unset($_SESSION["input-search-nav"]);

                                $values = [$searchValue];

                                $query = "SELECT
                                            ks.id_ksiazki, ks.image_url, ks.tytul, ks.cena, ks.rok_wydania, ks.rating,
                                            kt.nazwa, sb.id_kategorii, sb.nazwa,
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
                                        WHERE ks.tytul LIKE CONCAT('%', ?, '%')";

                                if ($_SESSION["category"] !== "Wszystkie") {

                                    $where = [];
                                    $where[] = " AND kt.nazwa LIKE CONCAT('%', ?, '%')";
                                    $values[] = $_SESSION["category"];

                                    if (isset($_SESSION["subcategory"])) {
                                        $where[] = " AND sb.nazwa LIKE CONCAT('%', ?, '%')";
                                        $values[] = $_SESSION['subcategory'];
                                    }
                                }

                                if (!empty($where)) {

                                    $query .= implode("", $where);
                                }

                                $query .= " GROUP BY ks.id_ksiazki";

                                $bookRows = query($query, "getBooks", $values);
                            }

                            elseif (isset($_SESSION["adv-search-query"])) {

                                $bookRows = query($_SESSION["adv-search-query"], "getBooks", $_SESSION["adv-search-values"] ?? []);

                                unset($_SESSION["adv-search-query"], $_SESSION["adv-search-values"], $_SESSION["adv-search-title"], $_SESSION["adv-search-category"], $_SESSION["adv-search-author"], $_SESSION["year-min"], $_SESSION["year-max"]);
                            }
                            else {
                                    if (isset($_SESSION["no-results"]) && !empty($_SESSION["no-results"])) {
                                        echo '<span class="main-page-search-result-error">' . $_SESSION["no-results"] . '</span>';
                                        unset($_SESSION["no-results"]);
                                    }
                                    else {
                                        if (isset($_SESSION["subcategory"])) {
                                            $bookRows = displayBooksWithSubcategory($_SESSION["category"], $_SESSION["subcategory"]);
                                        } else {
                                            $bookRows = displayBooks($_SESSION["category"]);
                                        }
                                    }
                            }

                            if (is_array($bookRows)) {
                                $bookTemplate = file_get_contents("../template/content-books.php");
                                $i = 0;

                                foreach ($bookRows as $row) {
                                    $availability = $row["ilosc_egzemplarzy"] === null
                                        ? "niedostępna"
                                        : ($row["ilosc_egzemplarzy"] > 0 ? "dostępna" : "niedostępna");
                                    $button = $availability === "dostępna" ? "" : "disabled";

                                    echo sprintf(
                                        $bookTemplate,
                                        $i,
                                        $row["id_ksiazki"],
                                        $row["image_url"],
                                        $row["tytul"],
                                        $row["tytul"],
                                        $row["id_ksiazki"],
                                        $row["tytul"],
                                        $row["tytul"],
                                        $row["cena"],
                                        $row["rok_wydania"],
                                        $row["imie"],
                                        $row["nazwisko"],
                                        $availability,
                                        $row["id_ksiazki"],
                                        $button
                                    );

                                    $i++;
                                }
                            }
                        ?>

                    </div>

                </div>

            </main>

        </div>

        <?php require "../view/footer.php"; ?>

    </div>

    <?php require "../view/app-error-window.php"; ?>

</body>
</html>
