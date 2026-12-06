<?php

/**
 * Routes API requests to Actions.
 */
class api extends JX_Serivce implements JX_service
{
    public function main()
    {
        global $Url;

        header('Content-Type: application/json');

        $paths = $Url->get_paths();
        $resource = $paths[1] ?? null;

        if (!is_string($resource) || $resource === '' || !class_exists($resource)) {
            return;
        }

        $action = new $resource();

        if (method_exists($action, 'getApi')) {
            $action->getApi();
        }
    }
}
