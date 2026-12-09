<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database;

/**
 * Certificates are issued only when:
 *  1. every mandatory module of the course is completed (all published lessons),
 *  2. every published assessment of those modules is passed,
 *  3. an authorised trainer (trainers.can_certify = 1) validates the file.
 * PSDA certificates attest an academic course followed at the academy. They are not State diploma
 * and confer no government clearance nor any right to join a protection or protocol service.
 */
final class CertificateService
{
    public static function eligibility(int $enrollmentId): array
    {
        $e = Database::one('SELECT * FROM enrollments WHERE id = ?', [$enrollmentId]);
        if (!$e) {
            return ['eligible' => false, 'missing' => ['Inscription introuvable'], 'average' => null];
        }
        $missing = [];
        $scores = [];
        foreach (LearningService::modulesForCourse((int) $e['course_id']) as $m) {
            if (!$m['is_mandatory']) {
                continue;
            }
            if (LearningService::moduleProgress((int) $e['user_id'], (int) $m['id']) < 100) {
                $missing[] = 'Module ' . $m['number'] . ' : leçons non terminées';
            }
            foreach (Database::all('SELECT id, title FROM assessments WHERE module_id = ? AND status = "published"', [$m['id']]) as $a) {
                $best = LearningService::bestResult((int) $e['user_id'], (int) $a['id']);
                if (!$best || !$best['passed']) {
                    $missing[] = 'Évaluation non validée : ' . $a['title'];
                } else {
                    $scores[] = (float) $best['percent'];
                }
            }
        }
        $sub = Database::one('SELECT status FROM subscriptions WHERE enrollment_id = ? ORDER BY id DESC LIMIT 1', [$enrollmentId]);
        if ($sub && in_array($sub['status'], ['past_due', 'suspended'], true)) {
            $missing[] = 'Échéance de paiement en retard';
        }
        return [
            'eligible' => $missing === [],
            'missing' => $missing,
            'average' => $scores ? round(array_sum($scores) / count($scores), 2) : null,
        ];
    }

    public static function issue(int $enrollmentId, int $trainerUserId): int
    {
        $trainer = Database::one('SELECT t.*, CONCAT(u.first_name, " ", u.last_name) AS full_name FROM trainers t JOIN users u ON u.id = t.user_id WHERE t.user_id = ? AND t.status = "active"', [$trainerUserId]);
        if (!$trainer || !$trainer['can_certify']) {
            throw new \RuntimeException('Seul un formateur habilité peut valider une certification.');
        }
        $elig = self::eligibility($enrollmentId);
        if (!$elig['eligible']) {
            throw new \RuntimeException('Conditions non remplies : ' . implode(' ; ', $elig['missing']));
        }
        $e = Database::one(
            'SELECT e.*, c.title AS course_title, CONCAT(u.first_name, " ", UPPER(u.last_name)) AS holder FROM enrollments e
             JOIN courses c ON c.id = e.course_id JOIN users u ON u.id = e.user_id WHERE e.id = ?',
            [$enrollmentId]
        );
        if (Database::value('SELECT id FROM certificates WHERE enrollment_id = ? AND kind = "certificate"', [$enrollmentId])) {
            throw new \RuntimeException('Un certificat a déjà été délivré pour cette inscription.');
        }
        $id = Database::transaction(function () use ($e, $trainer, $elig, $enrollmentId) {
            $id = Database::insert('certificates', [
                'number' => Numbers::certificate(),
                'verification_code' => Numbers::verificationCode(),
                'user_id' => $e['user_id'],
                'course_id' => $e['course_id'],
                'enrollment_id' => $enrollmentId,
                'kind' => 'certificate',
                'holder_name' => $e['holder'],
                'course_title' => $e['course_title'],
                'final_score' => $elig['average'],
                'validated_by' => $trainer['id'],
                'signatory_name' => $trainer['signature_name'] ?: $trainer['full_name'],
                'status' => 'issued',
                'issued_at' => now(),
            ]);
            Database::update('enrollments', ['status' => 'completed', 'completed_at' => now(), 'progress' => 100], 'id = :id', ['id' => $enrollmentId]);
            return $id;
        });
        NotificationService::notify((int) $e['user_id'], 'certificate', 'Votre certificat est disponible',
            'Le jury pédagogique a validé votre parcours « ' . $e['course_title'] . ' ». Votre certificat peut être téléchargé depuis votre espace.', '/espace/certificats');
        Audit::log('certificate.issued', 'certificate', $id, ['enrollment' => $enrollmentId]);
        return $id;
    }

    public static function revoke(int $certificateId, string $reason): void
    {
        Database::update('certificates', ['status' => 'revoked', 'revoked_reason' => mb_substr($reason, 0, 255), 'revoked_at' => now()], 'id = :id', ['id' => $certificateId]);
        Audit::log('certificate.revoked', 'certificate', $certificateId, ['reason' => $reason]);
    }

    public static function verificationUrl(array $cert): string
    {
        return absolute_url('/verification/' . $cert['verification_code']);
    }
}
