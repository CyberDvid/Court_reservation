<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

function require_login(): void {
	if (!isset($_SESSION['user_id'])) {
		header('Location: /Court_reservation/public/index.php');
		exit();
	}
}


