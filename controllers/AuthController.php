<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuthService.php';

/**
 * Login / logout. No role required.
 */
class AuthController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService(getDb());
    }

    public function loginForm(): void
    {
        if ($this->authService->isLoggedIn()) {
            $this->redirectDashboard();
            return;
        }
        $error = $_SESSION['login_error'] ?? null;
        unset($_SESSION['login_error']);
        $pageTitle = 'Login';
        $currentPage = 'login';
        $baseUrl = $this->baseUrl();
        $content = $this->renderLoginForm($error);
        $flashMessage = null;
        $flashType = 'info';
        include __DIR__ . '/../views/layout.php';
    }

    public function login(): void
    {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($username === '' || $password === '') {
            $_SESSION['login_error'] = 'Username and password are required.';
            header('Location: ' . $this->baseUrl() . '?page=login');
            exit;
        }
        $user = $this->authService->login($username, $password);
        if ($user === null) {
            $_SESSION['login_error'] = 'Invalid username or password.';
            header('Location: ' . $this->baseUrl() . '?page=login');
            exit;
        }
        $this->redirectDashboard();
    }

    public function logout(): void
    {
        $this->authService->logout();
        header('Location: ' . $this->baseUrl() . '?page=login');
        exit;
    }

    private function redirectDashboard(): void
    {
        header('Location: ' . $this->baseUrl() . '?page=dashboard');
        exit;
    }

    private function renderLoginForm(?string $error): string
    {
        ob_start();
        include __DIR__ . '/../views/auth/login.php';
        return ob_get_clean();
    }

    private function baseUrl(): string
    {
        return rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
    }
}
