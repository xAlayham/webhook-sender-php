<?php

declare(strict_types=1);

function load_config(string $path): array
{
    if (!file_exists($path)) {
        throw new RuntimeException("Config file not found at: {$path}");
    }

    $config = parse_ini_file($path);

    if ($config === false) {
        throw new RuntimeException("Failed to parse config file at: {$path}");
    }

    $requiredKeys = ['DRIMIFY_BASE_URL', 'DRIMIFY_ENDPOINT_ID', 'DRIMIFY_SECRET'];

    foreach ($requiredKeys as $key) {
        if (!isset($config[$key]) || $config[$key] === '') {
            throw new RuntimeException("Missing required config key: {$key}");
        }
    }

    return $config;
}
