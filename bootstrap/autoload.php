<?php
spl_autoload_register(function ($class) {
    $prefix = 'App\\';

    if (!str_starts_with($class, $prefix))
        return;

    $class = substr($class, strlen($prefix));
    $class = str_replace('\\', '/', $class);

    $file = APP_PATH . '/' . $class . '.php';

    if (file_exists($file)) {
        require_once($file);
    }
});
