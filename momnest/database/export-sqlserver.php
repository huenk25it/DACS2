<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__).'/vendor/autoload.php';

$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$connection = DB::connection('sqlsrv');
$migrations = glob(__DIR__.'/migrations/*.php');
sort($migrations);

echo file_get_contents(__DIR__.'/create-database.sql');
echo "USE [MOMNEST_DB];\nGO\nSET XACT_ABORT ON;\nSET QUOTED_IDENTIFIER ON;\n\n";
echo "IF OBJECT_ID(N'dbo.migrations', N'U') IS NOT NULL\n    THROW 50000, 'Database already initialized. Run Laravel migrations.', 1;\n\n";
echo "BEGIN TRANSACTION;\nCREATE TABLE migrations (id INT IDENTITY PRIMARY KEY, migration NVARCHAR(255) NOT NULL, batch INT NOT NULL);\n";

foreach ($migrations as $file) {
    $migration = require $file;
    $statements = $connection->pretend(fn () => $migration->up());

    foreach ($statements as $entry) {
        if ($entry['bindings'] !== []) {
            throw new RuntimeException('Schema migrations must not contain query bindings for this export.');
        }

        echo $entry['query'].";\n";
    }

    $name = pathinfo($file, PATHINFO_FILENAME);
    echo "INSERT INTO migrations(migration, batch) VALUES (N'$name', 1);\n\n";
}
echo "COMMIT;\nGO\n";
