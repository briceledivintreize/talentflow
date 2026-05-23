<?php
// src/Controllers/Admin/QuizController.php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AdminMiddleware;
use App\Services\AuditLogger;
use App\Services\QuizEngine;

class QuizController extends BaseController
{
    private QuizEngine $engine;

    public function __construct()
    {
        parent::__construct();
        $this->engine = new QuizEngine();
    }

    // ── Quizzes ───────────────────────────────────────────────

    public function index(array $params = []): void
    {
        (new AdminMiddleware())->handle('quiz.manage');
        $page   = (int)$this->get('page', 1);
        $quizzes = $this->db->paginate(
            "SELECT q.*, c.name AS category_name,
                    (SELECT COUNT(*) FROM quiz_sessions s WHERE s.quiz_id=q.id) AS session_count
             FROM quizzes q LEFT JOIN quiz_categories c ON c.id = q.category_id
             ORDER BY q.created_at DESC",
            [], $page, 20
        );
        $this->view('admin.quiz.index', compact('quizzes'));
    }

    public function questions(array $params = []): void
    {
        (new AdminMiddleware())->handle('quiz.manage');
        $page       = (int)$this->get('page', 1);
        $category   = $this->get('category', '');
        $difficulty = $this->get('difficulty', '');

        $where  = ['1=1'];
        $qp     = [];
        if ($category)   { $where[] = 'q.category_id = ?'; $qp[] = $category; }
        if ($difficulty) { $where[] = 'q.difficulty = ?'; $qp[] = $difficulty; }

        $questions  = $this->db->paginate(
            "SELECT q.*, c.name AS category_name FROM questions q
             LEFT JOIN quiz_categories c ON c.id = q.category_id
             WHERE " . implode(' AND ', $where) . " ORDER BY q.created_at DESC",
            $qp, $page, 25
        );
        $categories = $this->db->fetchAll("SELECT * FROM quiz_categories ORDER BY name");
        $this->view('admin.quiz.questions', compact('questions', 'categories', 'category', 'difficulty'));
    }

    public function storeQuestion(array $params = []): void
    {
        (new AdminMiddleware())->handle('quiz.manage');
        $this->verifyCsrf();

        $data = [
            'category_id' => (int)$_POST['category_id'],
            'body'        => htmlspecialchars($_POST['body'], ENT_QUOTES),
            'type'        => $_POST['type'] ?? 'mcq',
            'difficulty'  => max(1, min(5, (int)($_POST['difficulty'] ?? 2))),
            'points'      => max(1, (int)($_POST['points'] ?? 10)),
            'options'     => !empty($_POST['options']) ? json_encode($_POST['options']) : null,
            'correct'     => !empty($_POST['correct']) ? json_encode($_POST['correct']) : null,
            'explanation' => htmlspecialchars($_POST['explanation'] ?? '', ENT_QUOTES),
            'is_active'   => 1,
        ];

        $id = $this->db->insert('questions', $data);
        AuditLogger::log('question.create', 'Question', (int)$id);
        $this->jsonSuccess(['id' => $id], 'Question créée.');
    }

    public function updateQuestion(array $params): void
    {
        (new AdminMiddleware())->handle('quiz.manage');
        $this->verifyCsrf();

        $id = (int)$params['id'];
        $this->db->update('questions', [
            'body'       => htmlspecialchars($_POST['body'], ENT_QUOTES),
            'difficulty' => max(1, min(5, (int)($_POST['difficulty'] ?? 2))),
            'points'     => max(1, (int)($_POST['points'] ?? 10)),
            'options'    => !empty($_POST['options']) ? json_encode($_POST['options']) : null,
            'correct'    => !empty($_POST['correct']) ? json_encode($_POST['correct']) : null,
        ], 'id = ?', [$id]);

        AuditLogger::log('question.update', 'Question', $id);
        $this->jsonSuccess(null, 'Question mise à jour.');
    }

    public function deleteQuestion(array $params): void
    {
        (new AdminMiddleware())->handle('quiz.manage');
        $this->verifyCsrf();

        $id = (int)$params['id'];
        $this->db->delete('questions', 'id = ?', [$id]);
        AuditLogger::log('question.delete', 'Question', $id);
        $this->jsonSuccess(null, 'Question supprimée.');
    }

    // ── Results ───────────────────────────────────────────────

    public function results(array $params = []): void
    {
        (new AdminMiddleware())->handle('quiz.manage');
        $page    = (int)$this->get('page', 1);
        $quizId  = (int)$this->get('quiz', 0);

        $where  = ['1=1'];
        $qp     = [];
        if ($quizId) { $where[] = 's.quiz_id = ?'; $qp[] = $quizId; }

        $results = $this->db->paginate(
            "SELECT s.*, q.title AS quiz_title,
                    u.first_name, u.last_name, u.email
             FROM quiz_sessions s
             JOIN quizzes q ON q.id = s.quiz_id
             JOIN users u   ON u.id = s.user_id
             WHERE " . implode(' AND ', $where) . " ORDER BY s.started_at DESC",
            $qp, $page, 25
        );
        $quizzes = $this->db->fetchAll("SELECT id, title FROM quizzes ORDER BY title");
        $this->view('admin.quiz.results', compact('results', 'quizzes', 'quizId'));
    }

    public function exportCsv(array $params = []): void
    {
        (new AdminMiddleware())->handle('quiz.manage');

        $rows = $this->db->fetchAll(
            "SELECT s.id, q.title, u.first_name, u.last_name, u.email,
                    s.score, s.status, s.started_at, s.finished_at
             FROM quiz_sessions s
             JOIN quizzes q ON q.id=s.quiz_id
             JOIN users u ON u.id=s.user_id
             WHERE s.status='completed'
             ORDER BY s.finished_at DESC"
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="quiz_results_' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Quiz', 'Prénom', 'Nom', 'Email', 'Score', 'Statut', 'Début', 'Fin']);
        foreach ($rows as $r) fputcsv($out, array_values($r));
        fclose($out);
        exit;
    }
}
