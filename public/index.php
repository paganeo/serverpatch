<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Database\Connection;
use App\Http\Router;
use App\Support\Env;

Env::load(dirname(__DIR__));

$pdo = Connection::get(false);
$router = new Router($pdo);
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
