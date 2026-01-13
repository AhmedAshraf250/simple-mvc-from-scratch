<?php

// if (!function_exists('dd')) {
//     function dd(...$vars)
//     {
//         echo '<pre style="
//             background:#111;
//             color:#0f0;
//             padding:15px;
//             font-size:14px;
//             border-radius:8px;
//             white-space: pre-wrap;
//         ">';

//         foreach ($vars as $i => $var) {
//             echo "▶ Dump #" . ($i + 1) . "\n";
//             print_r($var);
//             echo "\n-------------------------\n";
//         }

//         echo '</pre>';
//         die;
//     }
// }


/**
 * Global Helper Functions
 * 
 * These functions are available throughout the application.
 */

if (!function_exists('dd')) {
    /**
     * Dump and Die - Debug helper
     * 
     * Dumps the given variables with beautiful formatting and stops execution.
     * 
     * @param mixed ...$vars Variables to dump
     * @return never
     */
    function dd(...$vars): never
    {
        echo '<style>
            .dd-container {
                background: #1e1e1e;
                color: #d4d4d4;
                padding: 20px;
                margin: 20px;
                border-radius: 8px;
                font-family: "Courier New", monospace;
                font-size: 14px;
                line-height: 1.6;
                box-shadow: 0 4px 6px rgba(0,0,0,0.3);
            }
            .dd-title {
                color: #4ec9b0;
                font-weight: bold;
                margin-bottom: 10px;
                font-size: 16px;
            }
            .dd-location {
                color: #808080;
                font-size: 12px;
                margin-bottom: 15px;
            }
            .dd-content {
                background: #252526;
                padding: 15px;
                border-radius: 4px;
                border-left: 4px solid #4ec9b0;
                overflow-x: auto;
            }
            .dd-type {
                color: #569cd6;
                font-weight: bold;
            }
            .dd-string { color: #ce9178; }
            .dd-number { color: #b5cea8; }
            .dd-bool { color: #569cd6; }
            .dd-null { color: #808080; }
            .dd-key { color: #9cdcfe; }
        </style>';

        // Get caller information
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0];
        $file = $backtrace['file'] ?? 'unknown';
        $line = $backtrace['line'] ?? 0;

        echo '<div class="dd-container">';
        echo '<div class="dd-title">🐛 Dump and Die</div>';
        echo '<div class="dd-location">📁 ' . htmlspecialchars($file) . ' : ' . $line . '</div>';

        foreach ($vars as $index => $var) {
            echo '<div class="dd-content">';

            if (count($vars) > 1) {
                echo '<div style="color: #4ec9b0; margin-bottom: 10px;">Variable #' . ($index + 1) . '</div>';
            }

            dumpVariable($var);
            echo '</div><br>';
        }

        echo '</div>';

        exit(1);
    }
}

if (!function_exists('dumpVariable')) {
    /**
     * Recursively dump a variable with syntax highlighting
     * 
     * @param mixed $var
     * @param int $indent
     * @return void
     */
    function dumpVariable(mixed $var, int $indent = 0): void
    {
        $spaces = str_repeat('  ', $indent);

        if (is_null($var)) {
            echo $spaces . '<span class="dd-null">null</span>' . "\n";
        } elseif (is_bool($var)) {
            echo $spaces . '<span class="dd-bool">' . ($var ? 'true' : 'false') . '</span>' . "\n";
        } elseif (is_int($var) || is_float($var)) {
            echo $spaces . '<span class="dd-number">' . $var . '</span>' . "\n";
        } elseif (is_string($var)) {
            echo $spaces . '<span class="dd-string">"' . htmlspecialchars($var) . '"</span>' .
                ' <span class="dd-type">(length: ' . strlen($var) . ')</span>' . "\n";
        } elseif (is_array($var)) {
            $count = count($var);
            echo $spaces . '<span class="dd-type">array(' . $count . ')</span> ' .
                ($count > 0 ? '{' : '{}') . "\n";

            foreach ($var as $key => $value) {
                echo $spaces . '  <span class="dd-key">' . htmlspecialchars((string)$key) . '</span> => ';

                if (is_array($value) || is_object($value)) {
                    echo "\n";
                    dumpVariable($value, $indent + 2);
                } else {
                    dumpVariable($value, 0);
                }
            }

            if ($count > 0) {
                echo $spaces . "}\n";
            }
        } elseif (is_object($var)) {
            $class = get_class($var);
            $reflection = new ReflectionClass($var);
            $properties = $reflection->getProperties();

            echo $spaces . '<span class="dd-type">' . $class . '</span> {' . "\n";

            foreach ($properties as $property) {
                $property->setAccessible(true);
                $name = $property->getName();
                $value = $property->getValue($var);

                $visibility = '';
                if ($property->isPrivate()) $visibility = 'private';
                elseif ($property->isProtected()) $visibility = 'protected';
                else $visibility = 'public';

                echo $spaces . '  <span style="color: #808080;">' . $visibility . '</span> ';
                echo '<span class="dd-key">' . htmlspecialchars($name) . '</span> => ';

                if (is_array($value) || is_object($value)) {
                    echo "\n";
                    dumpVariable($value, $indent + 2);
                } else {
                    dumpVariable($value, 0);
                }
            }

            echo $spaces . "}\n";
        } else {
            echo $spaces . '<span class="dd-type">' . gettype($var) . '</span>' . "\n";
        }
    }
}

if (!function_exists('dump')) {
    /**
     * Dump variables without dying
     * 
     * @param mixed ...$vars
     * @return void
     */
    function dump(...$vars): void
    {
        foreach ($vars as $var) {
            echo '<pre style="background: #f5f5f5; padding: 10px; border: 1px solid #ddd; border-radius: 4px; margin: 10px; overflow-x: auto;">';
            var_dump($var);
            echo '</pre>';
        }
    }
}

if (!function_exists('app')) {
    /**
     * Get the Application instance or resolve from container
     * 
     * @param string|null $abstract
     * @return mixed
     */
    function app(?string $abstract = null): mixed
    {
        $app = \Ahmed\Foundation\Application::getInstance();

        if (is_null($abstract)) {
            return $app;
        }

        return $app->make($abstract);
    }
}

if (!function_exists('request')) {
    /**
     * Get the current request or an input value
     * 
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    function request(?string $key = null, mixed $default = null): mixed
    {
        $request = app(\Ahmed\Http\Request::class);

        if (is_null($key)) {
            return $request;
        }

        return $request->input($key, $default);
    }
}

if (!function_exists('response')) {
    /**
     * Create a new response
     * 
     * @param mixed $content
     * @param int $status
     * @return \Ahmed\Http\Response
     */
    function response(mixed $content = '', int $status = 200): \Ahmed\Http\Response
    {
        return new \Ahmed\Http\Response($content, $status);
    }
}

if (!function_exists('route')) {
    /**
     * Generate URL for a named route
     * 
     * @param string $name
     * @param array $parameters
     * @return string
     */
    function route(string $name, array $parameters = []): string
    {
        $router = app(\Ahmed\Routing\Router::class);
        return $router->url($name, $parameters);
    }
}

if (!function_exists('env')) {
    /**
     * Get environment variable value
     * 
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    function env(string $key, mixed $default = null): mixed
    {
        return $_ENV[$key] ?? $default;
    }
}
