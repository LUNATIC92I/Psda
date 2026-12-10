<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Mailer;
use App\Core\Upload;
use App\Core\Validator;

final class ApplicationService
{
    public const EDUCATION_LEVELS = ['Baccalauréat', 'Licence ou Bachelor', 'Master', 'Doctorat', 'Diplôme d\'école de police ou militaire', 'Autre formation supérieure'];

    public const DOCUMENTS = [
        'identity' => ['label' => 'Pièce d\'identité ou passeport', 'required' => true],
        'cv' => ['label' => 'Curriculum vitae', 'required' => true],
        'diploma' => ['label' => 'Dernier diplôme obtenu', 'required' => true],
        'photo' => ['label' => 'Photographie d\'identité', 'required' => false],
    ];

    public static function rules(): array
    {
        return [
            'last_name' => 'required|name|max:80',
            'first_name' => 'required|name|max:80',
            'birth_date' => 'required|date|adult',
            'nationality' => 'required|max:80',
            'country_of_residence' => 'required|max:80',
            'email' => 'required|email|max:190',
            'phone' => 'required|phone',
            'profession' => 'required|max:120',
            'organization' => 'max:160',
            'education_level' => 'required|in:' . implode(',', self::EDUCATION_LEVELS),
            'experience_years' => 'required|integer',
            'experience_summary' => 'max:2000',
            'course_id' => 'required|integer',
            'password' => 'required|password|confirmed',
            'accept_terms' => 'accepted',
            'accept_privacy' => 'accepted',
        ];
    }

    public static function labels(): array
    {
        return [
            'last_name' => 'Nom', 'first_name' => 'Prénom', 'birth_date' => 'Date de naissance', 'nationality' => 'Nationalité',
            'country_of_residence' => 'Pays de résidence', 'email' => 'Adresse e-mail', 'phone' => 'Téléphone',
            'profession' => 'Profession actuelle', 'organization' => 'Organisme d\'appartenance', 'education_level' => 'Niveau d\'études',
            'experience_years' => 'Années d\'expérience', 'course_id' => 'Formation souhaitée', 'password' => 'Mot de passe',
            'accept_terms' => 'les conditions générales', 'accept_privacy' => 'la politique de confidentialité',
        ];
    }

    /**
     * @return array{ok:bool, errors?:array, application?:array}
     */
    public static function submit(array $input, array $files, string $ip): array
    {
        $v = Validator::make($input, self::rules(), self::labels());
        $errors = $v->errors();
        $data = $v->validated();
        $data['email'] = mb_strtolower((string) $data['email']);
        if (!isset($errors['email']) && Database::value('SELECT 1 FROM users WHERE email = ?', [$data['email']])) {
            $errors['email'] = 'Un compte existe déjà avec cette adresse. Connectez-vous pour suivre votre candidature.';
        }
        $course = Database::one('SELECT * FROM courses WHERE id = ? AND status = "published"' . demo_filter('courses'), [(int) ($data['course_id'] ?? 0)]);
        if (!$course) {
            $errors['course_id'] = 'Veuillez choisir une formation.';
        }
        if ((int) ($data['experience_years'] ?? 0) > 60) {
            $errors['experience_years'] = 'Valeur invalide.';
        }
        foreach (self::DOCUMENTS as $kind => $meta) {
            $f = $files['doc_' . $kind] ?? null;
            $present = $f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if ($meta['required'] && !$present) {
                $errors['doc_' . $kind] = 'Document requis : ' . $meta['label'] . '.';
            }
        }
        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }

        $stored = [];
        try {
            foreach (self::DOCUMENTS as $kind => $meta) {
                $f = $files['doc_' . $kind] ?? null;
                if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $stored[$kind] = Upload::store($f, 'applications/' . gmdate('Y/m'));
                }
            }
        } catch (\RuntimeException $e) {
            foreach ($stored as $s) {
                @unlink((string) Upload::absolute($s['path']));
            }
            return ['ok' => false, 'errors' => ['documents' => $e->getMessage()]];
        }

        $autoRenew = in_array($input['auto_renew'] ?? null, ['1', 'on'], true);
        $app = Database::transaction(function () use ($data, $course, $stored, $ip, $autoRenew) {
            $roleId = (int) Database::value('SELECT id FROM roles WHERE slug = "student"');
            $userId = Database::insert('users', [
                'role_id' => $roleId,
                'email' => $data['email'],
                'password_hash' => Auth::hash((string) $data['password']),
                'first_name' => $data['first_name'],
                'last_name' => mb_strtoupper((string) $data['last_name']),
                'phone' => $data['phone'],
                'status' => 'active',
                // An application to a demonstration programme creates a demonstration account.
                'is_demo' => (int) $course['is_demo'],
                'created_at' => now(),
            ]);
            Database::insert('student_profiles', [
                'user_id' => $userId,
                'student_number' => Numbers::student(),
                'birth_date' => $data['birth_date'],
                'nationality' => $data['nationality'],
                'country_of_residence' => $data['country_of_residence'],
                'profession' => $data['profession'],
                'organization' => $data['organization'] ?: null,
                'education_level' => $data['education_level'],
                'experience_years' => (int) $data['experience_years'],
                'created_at' => now(),
            ]);
            $number = Numbers::application();
            $appId = Database::insert('applications', [
                'number' => $number,
                'user_id' => $userId,
                'course_id' => $course['id'],
                'first_name' => $data['first_name'],
                'last_name' => mb_strtoupper((string) $data['last_name']),
                'birth_date' => $data['birth_date'],
                'nationality' => $data['nationality'],
                'country_of_residence' => $data['country_of_residence'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'profession' => $data['profession'],
                'organization' => $data['organization'] ?: null,
                'education_level' => $data['education_level'],
                'experience_years' => (int) $data['experience_years'],
                'experience_summary' => $data['experience_summary'] ?: null,
                'status' => 'payment_pending',
                'terms_accepted_at' => now(),
                'privacy_accepted_at' => now(),
                'auto_renew_consent' => $autoRenew ? 1 : 0,
                'consent_ip' => $ip,
                'created_at' => now(),
            ]);
            foreach ($stored as $kind => $s) {
                Database::insert('application_documents', [
                    'application_id' => $appId, 'kind' => $kind, 'path' => $s['path'], 'original_name' => $s['original'],
                    'mime' => $s['mime'], 'size' => $s['size'], 'created_at' => now(),
                ]);
            }
            $enrId = Database::insert('enrollments', [
                'user_id' => $userId, 'course_id' => $course['id'], 'application_id' => $appId,
                'status' => 'awaiting_payment', 'created_at' => now(),
            ]);
            SubscriptionService::create($userId, $enrId, $course, $autoRenew, $ip);
            return Database::one('SELECT * FROM applications WHERE id = ?', [$appId]) + ['user_id' => $userId, 'course_title' => $course['title'], 'amount' => $course['price_per_quarter'], 'duration_months' => $course['duration_months']];
        });

        $html = '<p>Nous accusons réception de votre candidature à la formation <strong>' . e($app['course_title']) . '</strong>.</p>'
            . '<p>Numéro de candidature : <strong>' . e($app['number']) . '</strong></p>'
            . '<p>Pour finaliser votre inscription, le premier règlement trimestriel de <strong>' . e(money($app['amount'])) . '</strong> est requis. '
            . 'Votre dossier sera ensuite examiné par la direction pédagogique, qui vous informera de sa décision.</p>'
            . '<p><a href="' . e(absolute_url('/inscription/paiement/' . $app['number'])) . '">Procéder au paiement</a></p>';
        Mailer::send($app['email'], 'PSDA : candidature ' . $app['number'] . ' enregistrée', $html);
        Audit::log('application.submitted', 'application', $app['id']);
        return ['ok' => true, 'application' => $app];
    }

    public static function decide(int $applicationId, string $decision, string $note, int $reviewerId): void
    {
        $app = Database::one('SELECT * FROM applications WHERE id = ?', [$applicationId]);
        if (!$app || !in_array($decision, ['approved', 'rejected'], true)) {
            throw new \InvalidArgumentException('Décision invalide.');
        }
        Database::transaction(function () use ($app, $decision, $note, $reviewerId) {
            Database::update('applications', [
                'status' => $decision, 'reviewed_by' => $reviewerId, 'reviewed_at' => now(), 'review_note' => mb_substr($note, 0, 500), 'updated_at' => now(),
            ], 'id = :id', ['id' => $app['id']]);
            $enr = Database::one('SELECT e.*, s.status AS sub_status, s.id AS sub_id FROM enrollments e LEFT JOIN subscriptions s ON s.enrollment_id = e.id WHERE e.application_id = ?', [$app['id']]);
            if ($decision === 'approved' && $enr && $enr['sub_status'] === 'active') {
                Database::update('enrollments', ['status' => 'active', 'started_at' => now()], 'id = :id', ['id' => $enr['id']]);
            }
            if ($decision === 'rejected' && $enr) {
                Database::update('enrollments', ['status' => 'cancelled'], 'id = :id', ['id' => $enr['id']]);
                if ($enr['sub_id']) {
                    SubscriptionService::cancelRenewal((int) $enr['sub_id'], 'Candidature non retenue');
                    Database::update('subscriptions', ['status' => 'cancelled'], 'id = :id', ['id' => $enr['sub_id']]);
                    // Any amount already collected is queued for refund, processed by accounting.
                    foreach (Database::all('SELECT id, amount FROM transactions WHERE subscription_id = ? AND status = "succeeded"', [$enr['sub_id']]) as $t) {
                        Database::insert('refunds', ['transaction_id' => $t['id'], 'amount' => $t['amount'], 'reason' => 'Candidature non retenue', 'status' => 'requested', 'requested_by' => $reviewerId, 'created_at' => now()]);
                    }
                }
            }
        });
        $body = $decision === 'approved'
            ? 'Votre candidature ' . $app['number'] . ' a été retenue par la direction pédagogique. Vos cours sont accessibles dans votre espace dès que le paiement trimestriel est confirmé.'
            : 'Après examen, votre candidature ' . $app['number'] . ' n\'a pas été retenue.' . ($note ? ' Motif : ' . $note : '') . ' Les sommes versées vous seront intégralement remboursées.';
        NotificationService::notify((int) $app['user_id'], 'application', $decision === 'approved' ? 'Candidature retenue' : 'Décision sur votre candidature', $body, '/espace');
        Audit::log('application.' . $decision, 'application', $app['id']);
    }
}
