<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Core\Env;
use App\Core\Session;

Env::load(__DIR__ . '/.env');
Session::start();
