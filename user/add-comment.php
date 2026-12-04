<?php

	require_once "../authenticate-user.php";

	if ( isset($_POST["comment"]) && !empty($_POST["comment"]) &&
		 isset($_POST["star"]) && !empty($_POST["star"]) ) {

		$comment = filter_input(INPUT_POST, "comment", FILTER_SANITIZE_STRING); // tresc_komentarza;
		$rate = filter_var(filter_input(INPUT_POST, "star", FILTER_SANITIZE_NUMBER_INT), FILTER_VALIDATE_INT); // ocena;

		if (empty($comment) || ($comment != $_POST["comment"]) || empty($rate) || ($rate != $_POST["star"])) {

			// dane nie przeszły walidacji, obsługa błędu;

			$_SESSION["rate-error"] = "<h3 class='data-changed'>Wystąpił błąd. Spróbuj jeszcze raz</h3>";

			header('Location: book.php'); exit();
		}

		$comment_data = [$_SESSION["id"], $_SESSION["id_ksiazki"]];

		// sprawdzenie czy klient dodał już komentarz do tej książki -->

		unset($_SESSION["rate_exists"]);

		query("SELECT id_komentarza, id_ksiazki, id_klienta, tresc FROM comments WHERE id_klienta = ? AND id_ksiazki = ?", "verifyRateExists", $comment_data);
		// $_SESSION["rate_exists"] => true / NULL;
		// sprawdzenie czy istnieje już dodana ocena w tabela rating dla tej książki - wstawiona przez tego klienta -->
		query("SELECT id_oceny, id_ksiazki, ocena, id_klienta FROM ratings WHERE id_klienta = ? AND id_ksiazki = ?", "verifyRateExists", $comment_data); // $_SESSION["rate_exists"] => true / NULL;

		if (!empty($_SESSION["rate_exists"])) {

			$_SESSION["rate-error"] = "<h3 class='data-changed'>Dodałeś już opinię dla tej książki</h3>";
			header('Location: book.php'); exit();

		} else {

			$comment_data[] = $comment; // id_klienta, id_ksiazki, tresc

			$commentId = query("INSERT INTO comments (id_komentarza, id_klienta, id_ksiazki, tresc) VALUES (NULL, ?, ?, ?)", "getLastInsertId", $comment_data); // dodanie nowego komentarza
			$commentInserted = $commentId !== false && $commentId !== null;

			$comment_data[2] = $rate; // id_klienta, id_ksiazki, ocena

			$ratingId = query("INSERT INTO ratings (id_oceny, id_klienta, id_ksiazki, ocena) VALUES (NULL, ?, ?, ?)", "getLastInsertId", $comment_data);  // dodanie nowej oceny
			$rateInserted = $ratingId !== false && $ratingId !== null;

			if ($commentInserted && $rateInserted) {
				// aktualizacja tabeli "książki" - średnia ocen -->
				query("UPDATE books
					  INNER JOIN (SELECT AVG(ratings.ocena) avg_score, ratings.id_ksiazki
					  FROM ratings
					  GROUP BY ratings.id_ksiazki) x ON x.id_ksiazki = books.id_ksiazki
					  SET rating = x.avg_score
					  WHERE books.id_ksiazki = ?", "", $comment_data[1]);

				$_SESSION["rate-success"] = "<h3 class='data-changed'>Twoja opinia została dodana</h3>"; // afected rows !!!!

			} else {
				// Wyczyść pojedynczy zapis, jeśli drugi INSERT nie powiódł się.
				if ($rateInserted) {
					query("DELETE FROM ratings WHERE id_oceny = ?", "", $ratingId);
				}

				if ($commentInserted) {
					query("DELETE FROM comments WHERE id_komentarza = ?", "", $commentId);
				}

				$_SESSION["rate-error"] = "<h3 class='data-changed'>Wystąpił błąd. Spróbuj jeszcze raz</h3>";
			}

			header('Location: book.php');	exit();
		}
	}
	else {
		$_SESSION["rate-error"] = "<h3 class='data-changed'>Uzupełnij wszystkie pola</h3>";
		header('Location: book.php');
		exit();
	}
?>
