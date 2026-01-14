<?php
namespace App\controllers;

use App\models\User;

class AuthController {
	private User $users;

	public function __construct() {
		$this->users = new User();
	}

	public function login(string $username, string $password): bool {
		$user = $this->users->findByUsername($username);
		if ($user && password_verify($password, $user['password'])) {
			$_SESSION['user_id'] = $user['id'];
			$_SESSION['username'] = $user['username'];
			$_SESSION['user_type'] = $user['user_type'] ?? 'user';
			return true;
		}
		return false;
	}
}


