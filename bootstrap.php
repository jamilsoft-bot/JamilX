<?php

require_once "bootstrap/bootstrap.php";

/**
 * Load independent script extensions before JamilX components.
 *
 * Each extension lives in scripts/<extension-name>/ and is bootstrapped
 * by scripts/<extension-name>/<extension-name>.php.
 *
 * Scripts are plain PHP extensions: they do not need to extend or depend
 * on JamilX classes. Their functions, classes and variables are available
 * to the rest of the request after they are loaded.
 */
$scriptsDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'scripts';

if (is_dir($scriptsDirectory)) {
    $scriptDirectories = glob(
        $scriptsDirectory . DIRECTORY_SEPARATOR . '*',
        GLOB_ONLYDIR
    );

    if ($scriptDirectories !== false) {
        sort($scriptDirectories, SORT_STRING);

        foreach ($scriptDirectories as $scriptDirectory) {
            $scriptName = basename($scriptDirectory);
            $scriptEntry = $scriptDirectory . DIRECTORY_SEPARATOR . $scriptName . '.php';

            if (is_file($scriptEntry)) {
                require_once $scriptEntry;
            }
        }
    }
}

unset($scriptsDirectory, $scriptDirectories, $scriptDirectory, $scriptName, $scriptEntry);

require 'autoload.php';
// include 'route/http.php';
