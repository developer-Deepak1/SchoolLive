#!/usr/bin/env php
<?php
// CLI only: operates on the configured existing database, never creates/drops databases.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/vendor/autoload.php';
use SchoolLive\Core\Database;
$db = (new Database())->getConnection();
$lock = $db->query("SELECT GET_LOCK(SHA2(CONCAT('schoollive:',DATABASE()),256), 30)")->fetchColumn();
if ((int)$lock !== 1) { fwrite(STDERR,"Migration lock unavailable\n"); exit(1); }
$exit = 0;
try {
    $db->exec('CREATE TABLE IF NOT EXISTS SchemaMigrations (Version VARCHAR(100) PRIMARY KEY, Checksum CHAR(64) NOT NULL, AppliedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
    foreach (glob(__DIR__ . '/database/migrations/*.sql') as $file) {
        $version = basename($file); $sql = file_get_contents($file); $hash = hash('sha256',$sql);
        $q = $db->prepare('SELECT Checksum FROM SchemaMigrations WHERE Version=?'); $q->execute([$version]);
        $prior = $q->fetchColumn();
        if ($prior !== false) {
            if (!hash_equals($prior,$hash)) throw new RuntimeException('Applied migration changed: '.$version);
            echo "Already applied $version\n"; continue;
        }
        // These reviewed migrations contain simple statements only, with no delimiters or quoted semicolons.
        $sql = preg_replace('/^\s*--[^\r\n]*$/m','',$sql);
        foreach (explode(';',$sql) as $statement) {
            if (trim($statement) !== '') $db->exec($statement);
        }
        $q = $db->prepare('INSERT INTO SchemaMigrations (Version,Checksum) VALUES (?,?)'); $q->execute([$version,$hash]);
        echo "Applied $version\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR,"Migration failed; inspect protected database logs and restore backup if necessary.\n"); $exit=1;
} finally { $db->query("SELECT RELEASE_LOCK(SHA2(CONCAT('schoollive:',DATABASE()),256))"); }
exit($exit);
