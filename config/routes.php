<?php
// config/routes.php

function routeDefinition(): array {
    static $routes = [
        'home' => '/',

        // authentication
        'login' => '/login',
        'logout' => '/logout',
        'dashboard' => '/dashboard',

        // weeks
        'weeks.index' => '/weeks',
        'weeks.new' => '/weeks/new',

        // sales
        'sales.index' => '/sales',
        'sales.new' => '/sales/new',
        'sales.week' => '/sales/week/{week_id}',

        // purchases
        'purchases.index' => '/purchases',
        'purchases.new' => '/purchases/new',
        'purchases.week' => '/purchases/week/{week_id}',

        // remains
        'remains.index' => '/remains',
        'remains.week' => '/remains/week/{week_id}',

        // expenses
        'expenses.index' => '/expenses',
        'expenses.week' => '/expenses/week/{week_id}',

        // monthly report
        'monthly.index' => '/monthly',
        'monthly.year_month' => '/monthly/{year}/{month}',

        // reports
        'reports.index' => '/reports',
        'reports.weekly' => '/reports/weekly/{week_id}',
        'reports.monthly' => '/reports/monthly/{year}/{month}',

        // settings
        'settings' => '/settings',
        'reset_admin' => '/reset-admin',
    ];

    return $routes;
}

function appBasePath(): string {
    static $basePath = null;

    if ($basePath !== null) {
        return $basePath;
    }

    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $scriptName = str_replace('\\', '/', $scriptName);
    $basePath = rtrim(dirname($scriptName), '/');

    if ($basePath === '/' || $basePath === '.') {
        $basePath = '';
    }

    return $basePath;
}

function route(string $name, array $params = [], array $query = []): string {
    $routes = routeDefinition();

    if (!isset($routes[$name])) {
        trigger_error("Undefined route '{$name}'", E_USER_WARNING);
        return '#';
    }

    $path = $routes[$name];
    preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $path, $matches);
    $placeholders = $matches[1] ?? [];

    foreach ($placeholders as $placeholder) {
        if (!array_key_exists($placeholder, $params)) {
            throw new InvalidArgumentException("Missing route parameter '{$placeholder}' for route '{$name}'");
        }
        $value = $params[$placeholder];
        unset($params[$placeholder]);
        $path = str_replace("{{$placeholder}}", rawurlencode((string) $value), $path);
    }

    $query = array_merge($query, $params);
    if (!empty($query)) {
        $path .= '?' . http_build_query($query);
    }

    return appBasePath() . '/' . ltrim($path, '/');
}

function redirectRoute(string $name, array $params = [], array $query = [], int $status = 302): void {
    header('Location: ' . route($name, $params, $query), true, $status);
    exit;
}
