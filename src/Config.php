<?php
declare(strict_types=1);

namespace App;

class Config
{
    private static ?array $config = null;

    private static function env(string $name, ?string $default = null): ?string
    {
        $value = $_ENV[$name] ?? getenv($name);
        return ($value === false || $value === '') ? $default : (string) $value;
    }

    /**
     * Charge et retourne toute la configuration
     */
    public static function load(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }

        self::$config = [
            // Base de données
            'db' => [
                'host' => self::env('DB_HOST', 'postgres'),
                'port' => (int) self::env('DB_PORT', '5432'),
                'name' => self::env('DB_NAME', 'nightbot'),
                'user' => self::env('DB_USER', 'nightbot_user'),
                'password' => self::env('DB_PASSWORD', ''),
            ],

            // SSO (Authelia, Keycloak… n'importe quel fournisseur OIDC)
            'oidc' => [
                'issuer'        => self::env('OIDC_ISSUER', ''),
                'client_id'     => self::env('OIDC_CLIENT_ID', ''),
                'client_secret' => self::env('OIDC_CLIENT_SECRET', ''),
                'redirect_uri'  => self::env('OIDC_REDIRECT_URI', ''),
                // Groupe(s) requis, séparés par des virgules ('' = le SSO filtre déjà)
                'admin_group'   => self::env('OIDC_ADMIN_GROUP', ''),
            ],

            // API token (optionnel)
            'api_token' => self::env('API_TOKEN'),
        ];

        return self::$config;
    }

    public static function database(): array
    {
        return self::load()['db'];
    }

    public static function oidc(): array
    {
        $oidc = self::load()['oidc'];
        foreach (['issuer', 'client_id', 'client_secret', 'redirect_uri'] as $key) {
            if ($oidc[$key] === '') {
                throw new \RuntimeException('Configuration OIDC incomplète : OIDC_' . strtoupper($key) . ' manquant');
            }
        }
        return $oidc;
    }

    public static function apiToken(): ?string
    {
        return self::load()['api_token'];
    }
}
