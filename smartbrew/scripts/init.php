<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/seed.php';

set_time_limit(180);
$server = sb_pdo_server();
sb_install_schema($server);
$stats = sb_seed(sb_db());
echo json_encode($stats, JSON_PRETTY_PRINT) . PHP_EOL;
