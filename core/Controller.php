<?php

// ========================================
// Controller - Base class cho tat ca controller
// Cung cap: render view, redirect, CSRF token, JSON response, flash message
// ========================================

require_once __DIR__ . '/Flash.php';

class Controller
{
    protected PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Render view voi data (MVC: Controller -> View)
    protected function view(string $path, array $data = []): void
    {
        $data['_csrf_token'] = $this->csrfToken();
        $data['flashMessages'] = Flash::getAll();
        extract($data);
        require __DIR__ . '/../app/views/' . $path . '.php';
    }

    // Chuyen huong (redirect) den URL khac
    protected function redirect(string $path): void
    {
        $target = trim($path);

        if (preg_match('#^https?://#i', $target)) {
            $parts = parse_url($target);
            $target = (string) ($parts['path'] ?? '/');
            if (!empty($parts['query'])) {
                $target .= '?' . $parts['query'];
            }
        }

        $target = '/' . ltrim($target, '/');
        $basePath = defined('BASE_PATH') ? BASE_PATH : '';
        if ($basePath !== '' && $target !== $basePath && !str_starts_with($target, $basePath . '/')) {
            $target = $basePath . $target;
        }

        header('Location: ' . $target);
        exit;
    }

    // Lay ID nguoi dung hien tai tu session
    protected function currentUserId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    protected function removeMediaFile(string $directory, ?string $filename): void
    {
        if (!$filename || basename($filename) !== $filename || strpbrk($filename, "/\\") !== false) return;
        $path = $directory . $filename;
        if (!is_file($path)) return;

        $bucket = basename(rtrim($directory, '/\\'));
        $references = match ($bucket) {
            'songs' => ['songs' => 'file_path'],
            'covers' => ['songs' => 'cover_path', 'albums' => 'cover_path', 'playlists' => 'cover_path'],
            'avatars' => ['users' => 'avatar'],
            default => [],
        };
        try {
            foreach ($references as $table => $column) {
                $lookup = $this->db->prepare("SELECT 1 FROM $table WHERE $column = :name LIMIT 1");
                $lookup->execute(['name' => $filename]);
                if ($lookup->fetchColumn()) return;
            }
        } catch (Throwable $e) {
            // A failed reference check must never remove the file.
            ErrorHandler::log('MEDIA', 'Could not verify media references.', ['bucket' => $bucket, 'file' => rawurlencode($filename)]);
            return;
        }
        if (!@unlink($path)) {
            ErrorHandler::log('MEDIA', 'Could not remove unreferenced media.', ['bucket' => $bucket, 'file' => rawurlencode($filename)]);
        }
    }

    protected function removeAccountMedia(array $media): void
    {
        $uploads = __DIR__ . '/../public/uploads/';
        $this->removeMediaFile($uploads . 'avatars/', $media['avatar']);
        foreach (array_unique($media['covers']) as $cover) {
            $this->removeMediaFile($uploads . 'covers/', $cover);
        }
    }

    protected function replaceMediaFile(string $directory, ?string $old, ?string $new, callable $write): void
    {
        try {
            if (!$write()) throw new RuntimeException('The media record could not be saved.');
        } catch (Throwable $e) {
            if ($new !== $old) $this->removeMediaFile($directory, $new);
            throw $e;
        }
        if ($new !== $old) $this->removeMediaFile($directory, $old);
    }

    // Sinh CSRF token (bao ve form khoi Cross-Site Request Forgery)
    protected function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    // Kiem tra CSRF token tu form POST
    protected function validateCsrf(): void
    {
        $token = $_POST['_token'] ?? '';
        if (!$this->isValidCsrfToken($token)) {
            Flash::error('Invalid request. Please try again.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/songs');
        }
    }

    protected function isValidCsrfToken(mixed $token): bool
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';

        return is_string($token)
            && $token !== ''
            && is_string($sessionToken)
            && $sessionToken !== ''
            && hash_equals($sessionToken, $token);
    }

    // Bao loi va redirect
    protected function fail(string $message): never
    {
        Flash::error($message);
        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/songs');
    }

    // Tra ve JSON response (dung cho AJAX)
    protected function json(mixed $data, int $status = 200): void
    {
        if ($status === 425) {
            header((string) ($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 425 Too Early');
        } else {
            http_response_code($status);
        }
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
