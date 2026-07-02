<?php

require_once __DIR__ . '/Flash.php';

class Controller
{
    protected PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    protected function view(string $path, array $data = []): void
    {
        $data['_csrf_token'] = $this->csrfToken();
        $data['flashMessages'] = Flash::getAll();
        extract($data);
        require __DIR__ . '/../app/views/' . $path . '.php';
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . BASE_URL . $path);
        exit;
    }

    protected function currentUserId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    protected function validateCsrf(): void
    {
        $token = $_POST['_token'] ?? '';
        if ($token === '' || !hash_equals($_SESSION['_csrf_token'] ?? '', $token)) {
            Flash::error('Invalid request. Please try again.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/songs');
        }
    }

    protected function fail(string $message): never
    {
        Flash::error($message);
        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/songs');
    }

    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
