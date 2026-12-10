<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Pedagogical completeness of a formation, computed only from what is actually recorded.
 * Archived items are ignored. A formation with no module scores 0 on module-based criteria.
 */
final class Completeness
{
    public const PROGRAMME_FIELDS = [
        'summary' => 'Présentation', 'description' => 'Description complète', 'objectives' => 'Objectifs pédagogiques',
        'target_audience' => 'Public cible', 'admission_requirements' => 'Conditions d\'admission', 'prerequisites' => 'Prérequis',
        'skills' => 'Compétences visées', 'programme' => 'Programme détaillé', 'duration_months' => 'Durée totale',
        'total_hours' => 'Volume horaire', 'lead_user_id' => 'Responsable pédagogique', 'starts_on' => 'Date de début', 'ends_on' => 'Date de fin',
    ];

    public static function course(array $c): array
    {
        $filled = 0;
        $missingFields = [];
        foreach (self::PROGRAMME_FIELDS as $k => $label) {
            $v = $c[$k] ?? null;
            if ($v !== null && trim(strip_tags((string) $v)) !== '' && (string) $v !== '0') {
                $filled++;
            } else {
                $missingFields[] = $label;
            }
        }
        $programme = (int) round($filled * 100 / count(self::PROGRAMME_FIELDS));

        $modules = Database::all(
            'SELECT m.id, m.summary, m.objectives, m.trainer_id, m.status,
                (SELECT COUNT(*) FROM lessons l WHERE l.module_id = m.id AND l.status <> "archived") AS lessons,
                (SELECT COUNT(*) FROM lessons l WHERE l.module_id = m.id AND l.status <> "archived"
                    AND (TRIM(COALESCE(l.body, "")) <> "" OR l.file_path IS NOT NULL OR l.video_url IS NOT NULL)) AS lessons_filled,
                (SELECT COUNT(*) FROM assessments a WHERE a.module_id = m.id AND a.status <> "archived"
                    AND EXISTS (SELECT 1 FROM questions q WHERE q.assessment_id = a.id)) AS assessments,
                (SELECT COUNT(*) FROM module_trainers mt WHERE mt.module_id = m.id) AS co_trainers
             FROM course_modules cm JOIN modules m ON m.id = cm.module_id
             WHERE cm.course_id = ? AND m.status <> "archived"',
            [$c['id']]
        );
        $n = count($modules);
        $moduleOk = $trainerOk = $assessOk = $lessons = $lessonsFilled = 0;
        foreach ($modules as $m) {
            if (trim((string) $m['summary']) !== '' && trim((string) $m['objectives']) !== '' && (int) $m['lessons'] > 0) {
                $moduleOk++;
            }
            if ($m['trainer_id'] || (int) $m['co_trainers'] > 0) {
                $trainerOk++;
            }
            if ((int) $m['assessments'] > 0) {
                $assessOk++;
            }
            $lessons += (int) $m['lessons'];
            $lessonsFilled += (int) $m['lessons_filled'];
        }
        $pct = fn (int $part, int $total): int => $total ? (int) round($part * 100 / $total) : 0;
        $scores = [
            'programme' => $programme,
            'modules' => $pct($moduleOk, $n),
            'chapters' => $pct($lessonsFilled, $lessons),
            'trainers' => $pct($trainerOk, $n),
            'assessments' => $pct($assessOk, $n),
        ];
        $avg = (int) round(array_sum($scores) / count($scores));
        $state = match (true) {
            $c['status'] === 'archived' => 'Archivée',
            min($scores) === 100 && $c['status'] === 'published' => 'Complète et publiée',
            min($scores) === 100 => 'Prête pour validation',
            $avg >= 70 => 'Bien avancée',
            $avg > 0 => 'En préparation',
            default => 'À construire',
        };
        return $scores + [
            'average' => $avg, 'state' => $state, 'module_count' => $n, 'lesson_count' => $lessons,
            'incomplete_lessons' => $lessons - $lessonsFilled, 'missing_fields' => $missingFields,
        ];
    }

    public const LABELS = [
        'programme' => 'Programme renseigné', 'modules' => 'Modules renseignés', 'chapters' => 'Chapitres et leçons rédigés',
        'trainers' => 'Formateurs affectés', 'assessments' => 'Évaluations configurées',
    ];
}
