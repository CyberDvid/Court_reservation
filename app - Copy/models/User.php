<?php
namespace App\models;

use App\core\Database;
use PDO;

class User {
	private PDO $db;

	public function __construct() {
		$this->db = Database::getConnection();
	}

	public function findByUsername(string $username): ?array {
		$stmt = $this->db->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
		$stmt->execute([$username]);
		$row = $stmt->fetch();
		return $row ?: null;
	}
}


