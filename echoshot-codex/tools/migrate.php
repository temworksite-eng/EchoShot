<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
if (!in_array('--apply',$argv,true)) {
    fwrite(STDOUT,"Usage: php tools/migrate.php --apply\nUses the private database configuration. Adds missing tables/columns; never drops data.\n");
    exit(0);
}
require dirname(__DIR__).'/htdocs/includes/bootstrap.php';
require __DIR__.'/schema.php';
try {
    foreach (apply_echoshot_schema(db(),dirname(__DIR__)) as $message) fwrite(STDOUT,$message."\n");
    exit(0);
} catch (Throwable $error) {
    fwrite(STDERR,"Migration failed. Check PHP extensions, the private database settings, and database permissions. No credentials were printed.\n");
    exit(1);
}
