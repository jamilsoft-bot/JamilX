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

/**
 * Retrieve a configured Amelio agent from the shared framework.
 *
 * @param string $key
 * @return AmelioAgent
 */
function JX_AmelioAgent($key)
{
    return JX_Amelio()->agent($key);
}

/**
 * Retrieve the shared Amelio conversation manager.
 *
 * @return AmelioConversationManager
 */
function JX_AmelioConversations()
{
    return JX_Amelio()->conversations();
}
