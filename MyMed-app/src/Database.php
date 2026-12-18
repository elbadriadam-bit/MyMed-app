<?php

class Database
{
    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $c = config('db');
            $dsn = "mysql:host={$c['host']};dbname={$c['nom']};charset=utf8mb4";
            try {
                self::$pdo = new PDO($dsn, $c['user'], $c['mdp'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $ex) {
                error_log('MyMed - connexion BD : ' . $ex->getMessage());
                http_response_code(500);
                exit('Connexion à la base impossible. Vérifie config/config.php et que MySQL est démarré.');
            }
        }
        return self::$pdo;
    }
}
