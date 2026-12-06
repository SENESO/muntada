<?php

/**
 * Forwarding entry point for hosting where the domain points at the project
 * root instead of public/. Keeps assets and routes working without moving
 * files around.
 */
require __DIR__.'/public/index.php';
