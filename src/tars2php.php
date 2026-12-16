<?php
// Keep configuration evaluation in PHP, including paths relative to the caller.
if ($argc !== 2) {
    fwrite(STDERR, "Usage: php tars2php.php tars.proto.php\n");
    exit(1);
}
$config = require $argv[1];
require __DIR__.'/tarsc.php';
exit(runTarsc($config));
