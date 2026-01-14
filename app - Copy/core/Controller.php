<?php
namespace App\core;

abstract class Controller {
	protected function view(string $path, array $data = []): void {
		extract($data);
		require $path;
	}
}


