<?php
function redirect(string $path): void {
	header('Location: ' . $path);
	exit();
}

function sanitize(string $value): string {
	return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}


