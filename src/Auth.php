<?php
declare(strict_types=1);

namespace App;

use Jumbojett\OpenIDConnectClient;

class Auth
{
    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'httponly' => true,
                'secure'   => true,
                'samesite' => 'Lax', // Lax obligatoire : le retour de l'IdP est une navigation cross-site
            ]);
            session_start();
        }
    }

    /**
     * Gère les deux étapes du flow OIDC sur la même URL :
     * - sans ?code : redirige vers l'IdP (Authelia / Keycloak)
     * - avec ?code : vérifie state + nonce + signature de l'ID token, puis ouvre la session
     *
     * @return string|null message d'erreur, ou null si connecté
     */
    public static function oidcLogin(): ?string
    {
        self::startSession();
        $cfg = Config::oidc();

        $oidc = new OpenIDConnectClient($cfg['issuer'], $cfg['client_id'], $cfg['client_secret']);
        $oidc->setRedirectURL($cfg['redirect_uri']);
        $oidc->setCodeChallengeMethod('S256'); // PKCE
        $oidc->addScope(['openid', 'profile', 'email', 'groups']);

        $oidc->authenticate(); // redirige et exit à la 1re étape, valide le retour à la 2e

        $user = $oidc->requestUserInfo();
        $groups = (array) ($user->groups ?? []);

        // OIDC_ADMIN_GROUP : un ou plusieurs groupes séparés par des virgules (vide = l'IdP filtre déjà)
        $allowed = array_filter(array_map('trim', explode(',', $cfg['admin_group'])));
        if ($allowed !== [] && array_intersect($allowed, $groups) === []) {
            return "Ton compte n'a pas accès à cette interface.";
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'sub'      => (string) $user->sub,  // identifiant stable : clé à utiliser si un jour une table users
            'username' => (string) ($user->preferred_username ?? $user->sub),
            'name'     => (string) ($user->name ?? $user->preferred_username ?? $user->sub),
            'email'    => (string) ($user->email ?? ''),
            'groups'   => $groups,
        ];

        return null;
    }

    public static function check(): bool
    {
        self::startSession();
        return isset($_SESSION['user']);
    }

    public static function require(): void
    {
        if (!self::check()) {
            header('Location: /login');
            exit;
        }
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        session_destroy();
    }

    /** Nom affiché dans le layout. */
    public static function getUser(): ?string
    {
        self::startSession();
        return $_SESSION['user']['name'] ?? null;
    }

    public static function verifyApiToken(string $token): bool
    {
        $apiToken = Config::apiToken();
        return $apiToken !== null && hash_equals($apiToken, $token);
    }
}
