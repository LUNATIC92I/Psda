<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Upload;

/**
 * Public trainer profiles. Only active trainers whose publication was authorised are shown;
 * demonstration profiles never are. Contact details, CV and availability stay private.
 */
final class TrainerProfileController extends Controller
{
    private const PUBLIC = 't.is_public = 1 AND t.is_demo = 0 AND t.status = "active" AND u.status = "active"';

    public function index(): void
    {
        $trainers = Database::all('SELECT t.slug, t.title, t.specialty, t.country, t.photo_path, u.first_name, u.last_name FROM trainers t JOIN users u ON u.id = t.user_id WHERE ' . self::PUBLIC . ' ORDER BY u.last_name');
        $this->view('public/trainers', ['trainers' => $trainers, 'pageTitle' => 'Les formateurs']);
    }

    public function show(string $slug): void
    {
        $t = Database::one('SELECT t.id, t.slug, t.title, t.specialty, t.bio, t.diplomas, t.certifications, t.experience, t.country, t.languages, t.photo_path, u.first_name, u.last_name FROM trainers t JOIN users u ON u.id = t.user_id WHERE t.slug = ? AND ' . self::PUBLIC, [$slug]);
        $this->notFoundUnless($t);
        $courses = Database::all('SELECT DISTINCT c.title, c.slug FROM courses c LEFT JOIN course_trainers ct ON ct.course_id = c.id LEFT JOIN course_modules cm ON cm.course_id = c.id LEFT JOIN modules m ON m.id = cm.module_id
            WHERE c.status = "published" AND c.is_demo = 0 AND (ct.trainer_id = ? OR m.trainer_id = ?) ORDER BY c.title', [$t['id'], $t['id']]);
        $this->view('public/trainer', ['t' => $t, 'courses' => $courses, 'pageTitle' => $t['first_name'] . ' ' . $t['last_name']]);
    }

    public function photo(string $slug): void
    {
        $t = Database::one('SELECT t.photo_path FROM trainers t JOIN users u ON u.id = t.user_id WHERE t.slug = ? AND t.photo_path IS NOT NULL AND ' . self::PUBLIC, [$slug]);
        $this->notFoundUnless($t);
        $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][strtolower(pathinfo($t['photo_path'], PATHINFO_EXTENSION))] ?? 'image/jpeg';
        Upload::stream($t['photo_path'], 'photo', $mime);
    }
}
