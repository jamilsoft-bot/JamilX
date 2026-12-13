<?php

include "user.php";
include "session-fun.php";
include "app-fun.php";
include "stats-fun.php";
include "records-fun.php";
include "db-fun.php";
include "includes-fun.php";
include "media-fun.php";
include "filesystem-fun.php";
// include "error-fun.php";
function RemoveArray($needle,&$array = []){
    unset($array[array_search($needle,$array)]) ;
    
    }

/**
 * Get the shared Amelio AI framework instance.
 *
 * Available to JamilX functions, services, actions, prototypes, containers
 * and Apps after framework initialization.
 *
 * @return Amelio
 */
function JX_Amelio()
{
    return Amelio::instance();
}
