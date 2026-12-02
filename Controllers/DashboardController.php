<?php

namespace App\Controllers;

use App\Models\BattleModel;

class DashboardController
{
    public function index()
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $challenges = getChallengesByUser((int) $user['id']);

        $battles = [];
        try {
            $battleModel = new BattleModel();
            $battles = $battleModel->getBattlesByUser((int) $user['id'], 10, (string) ($user['email'] ?? ''));
        } catch (\Throwable $e) {
            error_log('DashboardController battles error: ' . $e->getMessage());
        }

        include __DIR__ . '/../Views/dashboard.php';
    }
}
