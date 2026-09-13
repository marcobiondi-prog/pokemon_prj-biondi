<?php

namespace App\Api;

use App\Models\UserModel;

class AuthApiController
{
    private function jsonResponse(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    private function input(): array
    {
        if (($_SERVER['CONTENT_TYPE'] ?? '') === 'application/json' || str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            $decoded = json_decode(file_get_contents('php://input'), true);
            return is_array($decoded) ? $decoded : [];
        }

        return $_POST;
    }

    public function login()
    {
        $data = $this->input();
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        if (empty($email) || empty($password)) {
            $this->jsonResponse(['error' => 'Email e password sono obbligatorie'], 400);
        }

        $model = new UserModel();
        $user = $model->verifyCredentials($email, $password);

        if (!$user) {
            $this->jsonResponse(['error' => 'Credenziali non valide'], 401);
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = $user;

        $this->jsonResponse(['success' => true, 'user' => $user]);
    }

    public function register()
    {
        $data = $this->input();
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        $name = trim($data['name'] ?? '');
        $cognome = trim($data['cognome'] ?? '');
        $telefono = trim($data['telefono'] ?? '');

        if (empty($email) || empty($password) || empty($name) || empty($cognome)) {
            $this->jsonResponse(['error' => 'Nome, cognome, email e password sono obbligatori'], 400);
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->jsonResponse(['error' => 'Email non valida'], 400);
        }

        $model = new UserModel();

        if ($model->emailExists($email)) {
            $this->jsonResponse(['error' => 'Email già registrata'], 409);
        }

        $userId = $model->create($email, $password, $name, $cognome, $telefono);
        $user = $model->find($userId);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = $user;

        $this->jsonResponse(['success' => true, 'user' => $user], 201);
    }

    public function logout()
    {
        session_destroy();
        $this->jsonResponse(['success' => true]);
    }

    public function me()
    {
        if (!isLoggedIn()) {
            $this->jsonResponse(['error' => 'Non autenticato'], 401);
        }

        $model = new UserModel();
        $user = $model->find((int) $_SESSION['user_id']);

        $this->jsonResponse(['user' => $user]);
    }
}
