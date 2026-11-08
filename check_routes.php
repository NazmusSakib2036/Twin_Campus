<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$routes = array_keys(app('router')->getRoutes()->getRoutesByName());

$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/resources/views'));

$invalid = [];
foreach ($rii as $file) {
    if ($file->isDir()) continue;
    if (!str_ends_with($file->getFilename(), '.blade.php')) continue;

    $content = file_get_contents($file->getPathname());
    preg_match_all('/route\(\s*[\'"]([a-zA-Z0-9\._\-]+)[\'"]/', $content, $matches);

    foreach ($matches[1] as $routeName) {
        if (!in_array($routeName, $routes)) {
            $invalid[] = [
                'file' => str_replace(__DIR__ . '/', '', $file->getPathname()),
                'route' => $routeName
            ];
        }
    }
}

echo json_encode($invalid, JSON_PRETTY_PRINT);
