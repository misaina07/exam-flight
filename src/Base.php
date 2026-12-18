<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Connexion SQLite. Le bonus est activé sur la base applicative uniquement. */
final class Base
{
    private const RACINE = __DIR__ . '/..';

    public static function ouvrir(): PDO
    {
        // Permet d'isoler les tests HTTP ; configuration du serveur, jamais du formulaire.
        $chemin = getenv('BUNGALOWS_DB_PATH');
        if ($chemin === false || $chemin === '') {
            $chemin = self::RACINE . '/data/bungalows.sqlite';
        }
        $db = self::connexion('sqlite:' . $chemin);
        $table = "SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='reservation'";
        $trigger = "SELECT COUNT(*) FROM sqlite_master WHERE type='trigger' AND name='reservation_anti_chevauchement'";
        if (!(int)$db->query($table)->fetchColumn() || !(int)$db->query($trigger)->fetchColumn()) {
            // Initialisation atomique : deux premiers accès ne créent pas deux fois le schéma.
            $db->exec('BEGIN IMMEDIATE');
            $terminee = false;
            try {
                if (!(int)$db->query($table)->fetchColumn()) {
                    $db->exec(file_get_contents(self::RACINE . '/schema.sql'));
                    $db->exec(file_get_contents(self::RACINE . '/seed.sql'));
                }
                $db->exec(file_get_contents(self::RACINE . '/bonus-declencheur.sql'));
                $db->exec('COMMIT');
                $terminee = true;
            } finally {
                if (!$terminee) {
                    $db->exec('ROLLBACK');
                }
            }
        }
        return $db;
    }

    /** Base de test sans déclencheur bonus : nécessaire pour prouver R15 seule. */
    public static function enMemoire(): PDO
    {
        $db = self::connexion('sqlite::memory:');
        $db->exec(file_get_contents(self::RACINE . '/schema.sql'));
        return $db;
    }

    private static function connexion(string $dsn): PDO
    {
        $db = new PDO($dsn);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 1000');
        return $db;
    }
}
