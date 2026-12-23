<?php

declare(strict_types=1);

/*
 * Sesuaikan dengan database hosting kamu.
 * Ganti ADMIN_PASSWORD sebelum aplikasi dipublikasikan.
 */
const DB_HOST = 'localhost';
const DB_NAME = 'datakode';
const DB_USER = 'datakode';
const DB_PASS = 'datakode';

const ADMIN_USERNAME = 'admin';
const ADMIN_PASSWORD = 'adminadmin';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
