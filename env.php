<?php
/**
 * Load key=value pairs from a .env file into $_ENV / getenv.
 * Does not overwrite existing environment variables.
 */
function loadEnvFile($path)
{
    if (!is_file($path) || !is_readable($path)) {
        return false;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return false;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }

        if (strpos($line, '=') === false) {
            continue;
        }

        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        if ($name === '') {
            continue;
        }

        // Strip matching surrounding quotes
        $len = strlen($value);
        if ($len >= 2) {
            $first = $value[0];
            $last = $value[$len - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        // Expand simple \n in double-quoted values already stripped above;
        // keep literal value as stored.

        $alreadySet = array_key_exists($name, $_ENV)
            || array_key_exists($name, $_SERVER)
            || getenv($name) !== false;

        if ($alreadySet) {
            continue;
        }

        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
        putenv("$name=$value");
    }

    return true;
}

/**
 * Read an env value with optional default.
 */
function env($key, $default = null)
{
    if (array_key_exists($key, $_ENV)) {
        return $_ENV[$key];
    }
    if (array_key_exists($key, $_SERVER)) {
        return $_SERVER[$key];
    }
    $value = getenv($key);
    if ($value === false) {
        return $default;
    }
    return $value;
}

/**
 * Cast common boolean/int string forms.
 */
function envBool($key, $default = false)
{
    $value = env($key, null);
    if ($value === null) {
        return (bool)$default;
    }
    $value = strtolower(trim((string)$value));
    return in_array($value, ['1', 'true', 'yes', 'on'], true);
}

function envInt($key, $default = 0)
{
    $value = env($key, null);
    if ($value === null || $value === '') {
        return (int)$default;
    }
    return (int)$value;
}
