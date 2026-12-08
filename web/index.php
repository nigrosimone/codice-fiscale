<?php
// Solo sintassi compatibile con qualsiasi PHP: con una versione troppo vecchia
// meglio un messaggio che una pagina bianca
if (PHP_VERSION_ID < 70400) {
    http_response_code(500);
    echo 'Serve PHP 7.4 o superiore, questo server ha PHP ' . PHP_VERSION;
    exit;
}

require __DIR__ . '/app.php';
