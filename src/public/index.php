<?php
declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');
echo "EduMongo OK\n";
echo "PHP: " . PHP_VERSION . "\n";
echo "ext-mongodb: " . (extension_loaded('mongodb') ? 'loaded' : 'missing') . "\n";
