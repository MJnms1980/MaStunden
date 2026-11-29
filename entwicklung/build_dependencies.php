<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$web=dirname(__DIR__).'/web';$source=$web.'/vendor';$path=$web.'/lib/dependencies.phar';if(is_file($path))unlink($path);
$p=new Phar($path);$p->startBuffering();$p->buildFromDirectory($source);$p->setStub('<?php __HALT_COMPILER();');$p->setSignatureAlgorithm(Phar::SHA256);$p->stopBuffering();echo "Authentication dependencies packaged\n";
