<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use MongoDB\Client;
use MongoDB\Database;

function getMongoDatabase(): Database
{
    static $db = null;

    if ($db instanceof Database) {
        return $db;
    }

    $uri = getenv('MONGO_URI') ?: 'mongodb://db:27017';
    $dbName = getenv('MONGO_DB') ?: 'edumongo';

    $client = new Client($uri, [
        'connectTimeoutMS' => 5000,
        'serverSelectionTimeoutMS' => 5000,
    ]);

    $db = $client->selectDatabase($dbName);
    return $db;
}
