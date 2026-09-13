<?php

namespace App\Api;

use App\Models\ChallengeModel;
use App\Models\UserModel;

class ChallengeApiController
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
        if (str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            $decoded = json_decode(file_get_contents('php://input'), true);
            return is_array($decoded) ? $decoded : [];
        }

        return $_POST;
    }

    private function requireAuth(): int
    {
        if (!isLoggedIn()) {
            $this->jsonResponse(['error' => 'Non autenticato'], 401);
        }

        return (int) $_SESSION['user_id'];
    }

    public function index()
    {
        $userId = $this->requireAuth();
        $model = new ChallengeModel();

        $this->jsonResponse(['challenges' => $model->allForUser($userId)]);
    }

    public function show()
    {
        $userId = $this->requireAuth();
        $id = (int) ($_GET['id'] ?? 0);

        $model = new ChallengeModel();
        $challenge = $model->find($id);

        if (!$challenge || !$model->isUserInvolved($challenge, $userId)) {
            $this->jsonResponse(['error' => 'Challenge non trovata'], 404);
        }

        $this->jsonResponse(['challenge' => $challenge]);
    }

    public function store()
    {
        $userId = $this->requireAuth();
        $data = $this->input();

        $title = trim($data['title'] ?? '');
        $description = trim($data['description'] ?? '');
        $challengedId = (int) ($data['challenged_id'] ?? 0);

        if (empty($title) || empty($description) || !$challengedId) {
            $this->jsonResponse(['error' => 'Titolo, descrizione e avversario sono obbligatori'], 400);
        }

        $userModel = new UserModel();
        if (!$userModel->find($challengedId)) {
            $this->jsonResponse(['error' => 'Avversario non trovato'], 404);
        }

        $model = new ChallengeModel();
        $id = $model->create($title, $description, $userId, $challengedId);

        $this->jsonResponse(['success' => true, 'challenge' => $model->find($id)], 201);
    }

    public function accept()
    {
        $userId = $this->requireAuth();
        $data = $this->input();
        $id = (int) ($data['challenge_id'] ?? 0);

        $model = new ChallengeModel();
        $challenge = $model->find($id);

        if (!$challenge || (int) $challenge['challenged_id'] !== $userId || $challenge['status'] !== 'pending') {
            $this->jsonResponse(['error' => 'Impossibile accettare questa challenge'], 403);
        }

        $model->updateStatus($id, 'accepted');

        $this->jsonResponse(['success' => true, 'challenge' => $model->find($id)]);
    }

    public function delete()
    {
        $userId = $this->requireAuth();
        $data = $this->input();
        $id = (int) ($data['challenge_id'] ?? 0);

        $model = new ChallengeModel();
        $challenge = $model->find($id);

        if (!$challenge || !$model->isUserInvolved($challenge, $userId)) {
            $this->jsonResponse(['error' => 'Impossibile eliminare questa challenge'], 403);
        }

        $model->delete($id);

        $this->jsonResponse(['success' => true]);
    }
}
