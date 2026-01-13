<?php
// spl_autoload_register(function ($class) {
//     $prefix = 'Ahmed\\';
//     $base_dir = __DIR__ . '/src/';

//     $len = strlen($prefix);
//     if (strncmp($prefix, $class, $len) !== 0) {
//         return;
//     }

//     $relative_class = substr($class, $len);
//     $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

//     if (file_exists($file)) {
//         require $file;
//     }
// });

// افحص إذا كان الكلاس نام .. النايم اسباس تبعه بيبدأ  بـ أحمد   فأنا هفترض ان جميع الكلاسس هذى موجوده جوه فلدر الريسورس

require_once __DIR__ . '/app/helper.php';

spl_autoload_register(function ($className) {
    if (str_starts_with($className, 'Ahmed\\')) {
        $className = str_replace('Ahmed\\', '', $className);
        $filePath = __DIR__ . '/src/' . str_replace('\\', '/', $className) . '.php';
        if (file_exists($filePath)) {
            require_once $filePath;
        }
    }

    if (str_starts_with($className, 'App\\')) {
        $className = str_replace('App\\', '', $className);
        $filePath = __DIR__ . '/app/' . str_replace('\\', '/', $className) . '.php';
        if (file_exists($filePath)) {
            require_once $filePath;
        }
    }
});
