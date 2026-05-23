<?php
// src/Services/QuizEngine.php

namespace App\Services;

use App\Core\Database;

class QuizEngine
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ── Session ──────────────────────────────────────────────

    public function startSession(int $quizId, int $userId): array
    {
        $quiz = $this->db->fetch("SELECT * FROM quizzes WHERE id = ? AND is_active = 1", [$quizId]);
        if (!$quiz) throw new \RuntimeException("Quiz introuvable.");

        // Prevent duplicate in-progress
        $existing = $this->db->fetch(
            "SELECT id FROM quiz_sessions WHERE quiz_id=? AND user_id=? AND status='in_progress'",
            [$quizId, $userId]
        );
        if ($existing) return $this->getSessionState((int)$existing['id']);

        $sessionId = $this->db->insert('quiz_sessions', [
            'quiz_id'    => $quizId,
            'user_id'    => $userId,
            'status'     => 'in_progress',
            'answers'    => json_encode([]),
            'started_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->getSessionState((int)$sessionId);
    }

    public function getSessionState(int $sessionId): array
    {
        $session = $this->db->fetch(
            "SELECT s.*, q.title, q.adaptive, q.time_limit, q.passing_score
             FROM quiz_sessions s JOIN quizzes q ON q.id = s.quiz_id
             WHERE s.id = ?", [$sessionId]
        );
        if (!$session) throw new \RuntimeException("Session invalide.");

        $answers   = json_decode($session['answers'] ?? '[]', true);
        $answered  = array_column($answers, 'question_id');
        $nextQ     = $this->selectNextQuestion($session, $answered);
        $progress  = $this->calculateProgress($session, count($answered));

        return [
            'session'    => $session,
            'answers'    => $answers,
            'next'       => $nextQ,
            'progress'   => $progress,
            'elapsed'    => time() - strtotime($session['started_at']),
        ];
    }

    // ── Adaptive selection ─────────────────────────────────────

    private function selectNextQuestion(array $session, array $answeredIds): ?array
    {
        if ($session['adaptive']) {
            return $this->adaptiveSelect($session, $answeredIds);
        }

        $placeholders = $answeredIds ? implode(',', array_fill(0, count($answeredIds), '?')) : '0';
        return $this->db->fetch(
            "SELECT q.*, c.name AS category_name FROM questions q
             JOIN quiz_categories c ON c.id = q.category_id
             WHERE q.is_active = 1
             AND q.id NOT IN ($placeholders)
             ORDER BY RAND() LIMIT 1",
            $answeredIds
        );
    }

    private function adaptiveSelect(array $session, array $answeredIds): ?array
    {
        // Compute current ability level (avg correct difficulty)
        $answers    = json_decode($session['answers'] ?? '[]', true);
        $correct    = array_filter($answers, fn($a) => $a['correct'] ?? false);
        $level      = count($correct) > 0
            ? array_sum(array_column($correct, 'difficulty')) / count($correct)
            : 2.5;

        // Target difficulty within ±1 of current level
        $minDiff = max(1, round($level - 0.5));
        $maxDiff = min(5, round($level + 1.0));

        $placeholders = $answeredIds ? implode(',', array_fill(0, count($answeredIds), '?')) : '0';
        $params = [...$answeredIds, $minDiff, $maxDiff];

        $q = $this->db->fetch(
            "SELECT q.*, c.name AS category_name FROM questions q
             JOIN quiz_categories c ON c.id = q.category_id
             WHERE q.is_active = 1
             AND q.id NOT IN ($placeholders)
             AND q.difficulty BETWEEN ? AND ?
             ORDER BY RAND() LIMIT 1",
            $params
        );

        // Fallback: any unanswered
        if (!$q) {
            $q = $this->db->fetch(
                "SELECT q.*, c.name AS category_name FROM questions q
                 JOIN quiz_categories c ON c.id = q.category_id
                 WHERE q.is_active = 1 AND q.id NOT IN ($placeholders)
                 ORDER BY RAND() LIMIT 1",
                $answeredIds
            );
        }

        return $q ?: null;
    }

    // ── Answer submission ─────────────────────────────────────

    public function submitAnswer(int $sessionId, int $questionId, mixed $answer): array
    {
        $session = $this->db->fetch(
            "SELECT * FROM quiz_sessions WHERE id = ? AND status = 'in_progress'", [$sessionId]
        );
        if (!$session) throw new \RuntimeException("Session invalide ou terminée.");

        $question = $this->db->fetch("SELECT * FROM questions WHERE id = ?", [$questionId]);
        if (!$question) throw new \RuntimeException("Question introuvable.");

        $isCorrect = $this->evaluateAnswer($question, $answer);
        $points    = $isCorrect ? (int)$question['points'] : 0;

        // Append answer
        $answers = json_decode($session['answers'], true);
        $answers[] = [
            'question_id' => $questionId,
            'answer'      => $answer,
            'correct'     => $isCorrect,
            'points'      => $points,
            'difficulty'  => (int)$question['difficulty'],
            'answered_at' => date('Y-m-d H:i:s'),
        ];

        $this->db->update('quiz_sessions', ['answers' => json_encode($answers)], 'id = ?', [$sessionId]);

        return [
            'correct'     => $isCorrect,
            'points'      => $points,
            'explanation' => $isCorrect ? null : $question['explanation'],
        ];
    }

    private function evaluateAnswer(array $question, mixed $answer): bool
    {
        $correct = json_decode($question['correct'] ?? 'null', true);
        if ($correct === null) return true; // open question — manual review

        return match($question['type']) {
            'mcq'     => is_array($correct)
                ? count(array_diff($correct, (array)$answer)) === 0
                : (string)$answer === (string)$correct,
            'boolean' => (bool)$answer === (bool)$correct,
            'scale'   => abs((float)$answer - (float)$correct) < 0.5,
            default   => false,
        };
    }

    // ── Completion ────────────────────────────────────────────

    public function finish(int $sessionId): array
    {
        $session = $this->db->fetch(
            "SELECT s.*, q.passing_score FROM quiz_sessions s
             JOIN quizzes q ON q.id = s.quiz_id
             WHERE s.id = ?", [$sessionId]
        );
        if (!$session) throw new \RuntimeException("Session introuvable.");

        $answers    = json_decode($session['answers'], true);
        $totalPts   = array_sum(array_column($answers, 'points'));
        $maxPts     = $this->db->fetchColumn(
            "SELECT COALESCE(SUM(points),0) FROM questions WHERE is_active=1"
        );
        $score      = $maxPts > 0 ? round(($totalPts / $maxPts) * 100, 2) : 0;
        $passed     = $score >= (float)$session['passing_score'];

        $this->db->update('quiz_sessions', [
            'status'      => 'completed',
            'score'       => $score,
            'finished_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$sessionId]);

        return [
            'score'       => $score,
            'passed'      => $passed,
            'total_pts'   => $totalPts,
            'max_pts'     => $maxPts,
            'answers'     => $answers,
            'duration_s'  => time() - strtotime($session['started_at']),
        ];
    }

    private function calculateProgress(array $session, int $answered): array
    {
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM questions WHERE is_active = 1"
        );
        $max   = min($total, 20); // cap at 20 questions per session
        return [
            'answered'   => $answered,
            'total'      => $max,
            'percentage' => $max > 0 ? round($answered / $max * 100) : 0,
        ];
    }

    // ── Admin helpers ─────────────────────────────────────────

    public function getQuizStats(int $quizId): array
    {
        return [
            'sessions_total'    => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM quiz_sessions WHERE quiz_id=?", [$quizId]),
            'sessions_completed'=> (int) $this->db->fetchColumn("SELECT COUNT(*) FROM quiz_sessions WHERE quiz_id=? AND status='completed'", [$quizId]),
            'avg_score'         => (float) $this->db->fetchColumn("SELECT AVG(score) FROM quiz_sessions WHERE quiz_id=? AND status='completed'", [$quizId]),
            'pass_rate'         => $this->computePassRate($quizId),
        ];
    }

    private function computePassRate(int $quizId): float
    {
        $q = $this->db->fetch(
            "SELECT
               COUNT(*) AS total,
               SUM(CASE WHEN s.score >= q.passing_score THEN 1 ELSE 0 END) AS passed
             FROM quiz_sessions s JOIN quizzes q ON q.id=s.quiz_id
             WHERE s.quiz_id=? AND s.status='completed'",
            [$quizId]
        );
        return $q['total'] > 0 ? round($q['passed'] / $q['total'] * 100, 1) : 0.0;
    }
}
