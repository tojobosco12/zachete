<?php
// shared connection handle for the request
$DB_CONNECT = null;
$bdd = null; // PDO connection for legacy scripts that expect $bdd

if (!function_exists('connect')) {
    function connect(){
        global $DB_CONNECT;
        if ($DB_CONNECT === null) {
            $DB_CONNECT = mysqli_connect('localhost','root','','bosco');
            if (!$DB_CONNECT) {
                die('Erreur de connexion : ' . mysqli_connect_error());
            }
        }
        return $DB_CONNECT;
    }
}

if (!function_exists('close_connection')) {
    function close_connection() {
        global $DB_CONNECT;
        if ($DB_CONNECT !== null) {
            @mysqli_close($DB_CONNECT);
            $DB_CONNECT = null;
        }
    }
}

// ---------------------------------------------------------------------
// Aides URL (style Laravel) : génèrent des chemins absolus depuis la
// racine du projet, quel que soit le dossier de la page appelante.
// ---------------------------------------------------------------------
if (!function_exists('projectBaseUrl')) {
    function projectBaseUrl() {
        static $base = null;
        if ($base === null) {
            $root = str_replace('\\', '/', dirname(__DIR__));
            $docRoot = isset($_SERVER['DOCUMENT_ROOT'])
                ? str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/'))
                : '';
            if ($docRoot !== '' && strpos($root, $docRoot) === 0) {
                $base = '/' . ltrim(substr($root, strlen($docRoot)), '/');
            } else {
                $base = '';
            }
        }
        return $base;
    }
}

if (!function_exists('url')) {
    function url($path = '') {
        return projectBaseUrl() . '/' . ltrim($path, '/');
    }
}

// Ensure connection is closed at the end of the request
register_shutdown_function('close_connection');

// Also provide a PDO instance as `$bdd` for scripts using PDO API
if ($bdd === null) {
    try {
        $dsn = 'mysql:host=localhost;dbname=bosco;charset=utf8';
        $bdd = new PDO($dsn, 'root', '');
        $bdd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $bdd->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // If PDO cannot connect, fall back to mysqli which already dies on error
        // but surface a helpful message as well.
        error_log('PDO connexion failed: ' . $e->getMessage());
    }
}

?>