<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;

class AuthController
{
    /** Page « Se connecter » : un bouton vers le SSO, et l'éventuelle erreur. */
    public function showLogin(array $vars = []): string
    {
        if (Auth::check()) {
            header('Location: /admin');
            exit;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $error = $_SESSION['login_error'] ?? null;
        unset($_SESSION['login_error']);

        // Pas d'erreur : on part directement au SSO, sans écran intermédiaire
        if ($error === null) {
            header('Location: /auth/callback');
            exit;
        }

        return $this->render('auth/login', ['error' => $error]);
    }

    /** Départ vers l'IdP et retour de l'IdP (même URL). */
    public function callback(array $vars = []): string
    {
        try {
            $error = Auth::oidcLogin();
        } catch (\Throwable $e) {
            error_log('OIDC: ' . $e->getMessage());
            $error = 'La connexion a échoué, réessaie.';
        }

        if ($error === null) {
            header('Location: /admin');
            exit;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['login_error'] = $error;
        header('Location: /login');
        exit;
    }

    public function logout(array $vars = []): string
    {
        Auth::logout();
        // Déconnecte seulement cette app : la session SSO reste ouverte pour les autres services
        header('Location: /login/done');
        exit;
    }

    public function loggedOut(array $vars = []): string
    {
        return $this->render('auth/login', ['error' => null, 'loggedOut' => true]);
    }

    private function render(string $view, array $data = []): string
    {
        extract($data);
        ob_start();
        require __DIR__ . '/../../views/' . $view . '.php';
        return ob_get_clean();
    }
}
