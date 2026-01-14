<?php
namespace App\core;

use PDO;
use PDOException;

class Database {
	private static ?PDO $pdo = null;

	public static function getConnection(): PDO {
		if (self::$pdo instanceof PDO) {
			return self::$pdo;
		}
		$host = defined('DB_HOST') ? DB_HOST : 'localhost';
		$db   = defined('DB_NAME') ? DB_NAME : 'court_db';
		$user = defined('DB_USER') ? DB_USER : 'root';
		$pass = defined('DB_PASS') ? DB_PASS : '';
		$dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
		$options = [
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			PDO::ATTR_EMULATE_PREPARES => false,
		];
		try {
			self::$pdo = new PDO($dsn, $user, $pass, $options);
			return self::$pdo;
		} catch (PDOException $e) {
			die('DB connection failed: ' . $e->getMessage());
		}
	}
}


