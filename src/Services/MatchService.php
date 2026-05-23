<?php
// src/Services/MatchService.php

namespace App\Services;

use App\Core\Database;

class MatchService
{
    private Database $db;

    // Weights (total = 1.0)
    private const WEIGHTS = [
        'quiz_score'   => 0.40,
        'keywords'     => 0.30,
        'experience'   => 0.20,
        'location'     => 0.10,
    ];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Calcule et persiste le score de matching pour une candidature.
     */
    public function computeAndStore(int $applicationId): float
    {
        $app = $this->db->fetch(
            "SELECT a.*, u.bio, o.description AS offer_desc,
                    o.location AS offer_location, u.id AS cand_id
             FROM applications a
             JOIN users u ON u.id = a.candidate_id
             JOIN offers o ON o.id = a.offer_id
             WHERE a.id = ?",
            [$applicationId]
        );
        if (!$app) throw new \RuntimeException("Candidature introuvable.");

        $score = $this->calculate($app);

        $this->db->update('applications', ['match_score' => $score], 'id = ?', [$applicationId]);

        return $score;
    }

    public function calculate(array $app): float
    {
        $scores = [
            'quiz_score' => $this->quizScore($app),
            'keywords'   => $this->keywordMatch($app),
            'experience' => $this->experienceMatch($app),
            'location'   => $this->locationMatch($app),
        ];

        $total = 0.0;
        foreach (self::WEIGHTS as $key => $weight) {
            $total += ($scores[$key] * $weight);
        }

        return round(min(100, max(0, $total)), 2);
    }

    // ── Sub-scores ────────────────────────────────────────────

    private function quizScore(array $app): float
    {
        if (empty($app['quiz_session'])) return 50.0; // neutral if no quiz

        $session = $this->db->fetch(
            "SELECT score FROM quiz_sessions WHERE id = ? AND status = 'completed'",
            [$app['quiz_session']]
        );

        return $session ? (float)$session['score'] : 0.0;
    }

    private function keywordMatch(array $app): float
    {
        $bio   = strtolower($app['bio'] ?? '');
        $offer = strtolower($app['offer_desc'] ?? '');

        if (!$bio || !$offer) return 30.0;

        // Extract meaningful words (4+ chars, no stopwords)
        $stopwords = ['pour','dans','avec','cette','votre','notre','vous','nous','être','avoir'];
        $bioWords  = $this->extractKeywords($bio, $stopwords);
        $offerWords = $this->extractKeywords($offer, $stopwords);

        if (empty($offerWords)) return 30.0;

        $matches = count(array_intersect($bioWords, $offerWords));
        return round(min(100, ($matches / count($offerWords)) * 200), 1);
    }

    private function extractKeywords(string $text, array $stopwords): array
    {
        preg_match_all('/\b[a-zA-ZÀ-ÿ]{4,}\b/u', $text, $m);
        return array_diff(array_unique($m[0]), $stopwords);
    }

    private function experienceMatch(array $app): float
    {
        // Simple heuristic: bio length as proxy for experience description
        $len = strlen($app['bio'] ?? '');
        if ($len > 500) return 80.0;
        if ($len > 200) return 60.0;
        if ($len > 50)  return 40.0;
        return 20.0;
    }

    private function locationMatch(array $app): float
    {
        $candidateLocation = $app['bio'] ?? ''; // à améliorer avec un champ dédié
        $offerLocation     = strtolower($app['offer_location'] ?? '');

        if (!$offerLocation) return 70.0; // remote or unspecified

        return stripos($candidateLocation, $offerLocation) !== false ? 100.0 : 20.0;
    }

    // ── Admin helpers ─────────────────────────────────────────

    /**
     * Recalcule tous les scores d'une offre.
     */
    public function recomputeOffer(int $offerId): int
    {
        $apps = $this->db->fetchAll(
            "SELECT id FROM applications WHERE offer_id = ?", [$offerId]
        );
        foreach ($apps as $app) {
            $this->computeAndStore((int)$app['id']);
        }
        return count($apps);
    }

    /**
     * Top N candidats pour une offre.
     */
    public function topCandidates(int $offerId, int $limit = 10): array
    {
        return $this->db->fetchAll(
            "SELECT a.*, u.first_name, u.last_name, u.email, u.avatar
             FROM applications a
             JOIN users u ON u.id = a.candidate_id
             WHERE a.offer_id = ?
             ORDER BY a.match_score DESC
             LIMIT ?",
            [$offerId, $limit]
        );
    }
}
