<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class LearningService
{
    /** A lesson is visible to students when it is published and so is its chapter (if any). The module is checked by callers. */
    public const VISIBLE = 'l.status = "published" AND (l.chapter_id IS NULL OR EXISTS (SELECT 1 FROM chapters chv WHERE chv.id = l.chapter_id AND chv.status = "published"))';

    /** Module-wide reading order: chapters in their order, then lessons without chapter. */
    public const ORDER = '(SELECT cho.position FROM chapters cho WHERE cho.id = l.chapter_id) IS NULL, (SELECT cho.position FROM chapters cho WHERE cho.id = l.chapter_id), l.position, l.id';

    /** Active enrollment of a user for the course that contains this module, or null. */
    public static function enrollmentForModule(int $userId, int $moduleId): ?array
    {
        return Database::one(
            'SELECT e.* FROM enrollments e JOIN course_modules cm ON cm.course_id = e.course_id
             WHERE e.user_id = ? AND cm.module_id = ? AND e.status IN ("active","completed") LIMIT 1',
            [$userId, $moduleId]
        );
    }

    public static function modulesForCourse(int $courseId, bool $publishedOnly = true): array
    {
        return Database::all(
            'SELECT m.*, cm.is_mandatory, cm.position AS course_position FROM modules m JOIN course_modules cm ON cm.module_id = m.id
             WHERE cm.course_id = ?' . ($publishedOnly ? ' AND m.status = "published"' : '') . ' ORDER BY cm.position',
            [$courseId]
        );
    }

    public static function completeLesson(int $userId, int $lessonId): void
    {
        Database::query('INSERT IGNORE INTO lesson_progress (user_id, lesson_id, completed_at) VALUES (?, ?, ?)', [$userId, $lessonId, now()]);
        $courses = Database::all(
            'SELECT e.id, e.course_id FROM enrollments e JOIN course_modules cm ON cm.course_id = e.course_id JOIN lessons l ON l.module_id = cm.module_id
             WHERE e.user_id = ? AND l.id = ?',
            [$userId, $lessonId]
        );
        foreach ($courses as $c) {
            self::refreshProgress((int) $c['id']);
        }
    }

    /** Progress = completed published lessons and passed published assessments, over the total. */
    public static function refreshProgress(int $enrollmentId): int
    {
        $e = Database::one('SELECT * FROM enrollments WHERE id = ?', [$enrollmentId]);
        $stats = self::courseStats((int) $e['user_id'], (int) $e['course_id']);
        Database::update('enrollments', ['progress' => $stats['percent']], 'id = :id', ['id' => $enrollmentId]);
        return $stats['percent'];
    }

    public static function courseStats(int $userId, int $courseId): array
    {
        $lessons = (int) Database::value(
            'SELECT COUNT(*) FROM lessons l JOIN course_modules cm ON cm.module_id = l.module_id JOIN modules m ON m.id = l.module_id
             WHERE cm.course_id = ? AND ' . self::VISIBLE . ' AND m.status = "published"', [$courseId]);
        $done = (int) Database::value(
            'SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON l.id = lp.lesson_id JOIN course_modules cm ON cm.module_id = l.module_id JOIN modules m ON m.id = l.module_id
             WHERE cm.course_id = ? AND lp.user_id = ? AND ' . self::VISIBLE . ' AND m.status = "published"', [$courseId, $userId]);
        $assessments = (int) Database::value(
            'SELECT COUNT(*) FROM assessments a JOIN course_modules cm ON cm.module_id = a.module_id WHERE cm.course_id = ? AND a.status = "published"', [$courseId]);
        $passed = (int) Database::value(
            'SELECT COUNT(DISTINCT a.id) FROM assessments a JOIN course_modules cm ON cm.module_id = a.module_id JOIN results r ON r.assessment_id = a.id
             WHERE cm.course_id = ? AND a.status = "published" AND r.user_id = ? AND r.passed = 1', [$courseId, $userId]);
        $total = $lessons + $assessments;
        return [
            'lessons' => $lessons, 'lessons_done' => $done, 'assessments' => $assessments, 'assessments_passed' => $passed,
            'percent' => $total ? (int) floor(($done + $passed) * 100 / $total) : 0,
        ];
    }

    public static function moduleProgress(int $userId, int $moduleId): int
    {
        $total = (int) Database::value('SELECT COUNT(*) FROM lessons l WHERE l.module_id = ? AND ' . self::VISIBLE, [$moduleId]);
        if (!$total) {
            return 0;
        }
        $done = (int) Database::value('SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON l.id = lp.lesson_id WHERE l.module_id = ? AND lp.user_id = ? AND ' . self::VISIBLE, [$moduleId, $userId]);
        return (int) floor($done * 100 / $total);
    }

    public static function attemptsUsed(int $userId, int $assessmentId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM results WHERE user_id = ? AND assessment_id = ?', [$userId, $assessmentId]);
    }

    public static function bestResult(int $userId, int $assessmentId): ?array
    {
        return Database::one('SELECT * FROM results WHERE user_id = ? AND assessment_id = ? ORDER BY percent DESC, id ASC LIMIT 1', [$userId, $assessmentId]);
    }

    /**
     * Score a submission. $responses: question_id => answer_id | answer_id[].
     * Multiple-choice questions score only when the selected set equals the correct set.
     */
    public static function grade(int $assessmentId, array $responses): array
    {
        $questions = Database::all('SELECT id, type, points FROM questions WHERE assessment_id = ?', [$assessmentId]);
        $score = 0;
        $max = 0;
        $detail = [];
        foreach ($questions as $q) {
            $max += (int) $q['points'];
            $correct = array_map('intval', array_column(Database::all('SELECT id FROM answers WHERE question_id = ? AND is_correct = 1', [$q['id']]), 'id'));
            $given = $responses[$q['id']] ?? [];
            $given = array_values(array_unique(array_map('intval', is_array($given) ? $given : [$given])));
            sort($correct);
            sort($given);
            $ok = $given !== [] && $given === $correct;
            if ($ok) {
                $score += (int) $q['points'];
            }
            $detail[$q['id']] = ['given' => $given, 'correct' => $ok];
        }
        return ['score' => $score, 'max' => $max, 'percent' => $max ? round($score * 100 / $max, 2) : 0, 'detail' => $detail];
    }

    public static function submit(int $userId, array $assessment, array $responses, string $startedAt): array
    {
        $attempt = self::attemptsUsed($userId, (int) $assessment['id']) + 1;
        if ($attempt > (int) $assessment['max_attempts']) {
            throw new \RuntimeException('Nombre maximal de tentatives atteint.');
        }
        $g = self::grade((int) $assessment['id'], $responses);
        $passed = $g['percent'] >= (int) $assessment['pass_mark'];
        $id = Database::insert('results', [
            'assessment_id' => $assessment['id'],
            'user_id' => $userId,
            'attempt' => $attempt,
            'score' => $g['score'],
            'max_score' => $g['max'],
            'percent' => $g['percent'],
            'passed' => $passed ? 1 : 0,
            'responses' => json_encode($g['detail']),
            'started_at' => $startedAt,
            'submitted_at' => now(),
        ]);
        $enr = self::enrollmentForModule($userId, (int) $assessment['module_id']);
        if ($enr) {
            self::refreshProgress((int) $enr['id']);
        }
        return $g + ['passed' => $passed, 'attempt' => $attempt, 'result_id' => $id];
    }
}
