<?php
declare(strict_types=1);

use App\Controllers\HomeController;
use App\Controllers\TrainerProfileController;
use App\Controllers\AuthController;
use App\Controllers\ApplicationController;
use App\Controllers\PaymentController;
use App\Controllers\Student;
use App\Controllers\Admin;

/** @var App\Core\Router $router */

// Public site
$router->get('/', [HomeController::class, 'home']);
$router->get('/formations', [HomeController::class, 'catalogue']);
$router->get('/formations/{slug}', [HomeController::class, 'module']);
$router->get('/departements/{slug}', [HomeController::class, 'department']);
$router->get('/academie', [HomeController::class, 'academy']);
$router->get('/formateurs', [TrainerProfileController::class, 'index']);
$router->get('/formateurs/{slug}', [TrainerProfileController::class, 'show']);
$router->get('/formateurs/{slug}/photo', [TrainerProfileController::class, 'photo']);
$router->get('/informations/{slug}', [HomeController::class, 'legal']);
$router->get('/verification', [HomeController::class, 'verifyForm']);
$router->get('/verification/{code}', [HomeController::class, 'verify']);

// Application & first payment
$router->get('/inscription', [ApplicationController::class, 'form']);
$router->post('/inscription', [ApplicationController::class, 'submit']);
$router->get('/inscription/paiement/{number}', [ApplicationController::class, 'payment'], ['auth']);
$router->post('/inscription/paiement/{number}', [ApplicationController::class, 'pay'], ['auth']);

// Payments
$router->get('/paiement/retour/{reference}', [PaymentController::class, 'return']);
$router->webhook('/webhooks/{provider}', [PaymentController::class, 'webhook']);
$router->get('/paiement/test/{reference}', [PaymentController::class, 'sandbox'], ['auth']);
$router->post('/paiement/test/{reference}', [PaymentController::class, 'sandboxDecide'], ['auth']);

// Authentication
$router->get('/connexion', [AuthController::class, 'loginForm'], ['guest']);
$router->post('/connexion', [AuthController::class, 'login'], ['guest']);
$router->post('/deconnexion', [AuthController::class, 'logout']);
$router->get('/mot-de-passe', [AuthController::class, 'forgotForm'], ['guest']);
$router->post('/mot-de-passe', [AuthController::class, 'forgot'], ['guest']);
$router->get('/mot-de-passe/{token}', [AuthController::class, 'resetForm'], ['guest']);
$router->post('/mot-de-passe/{token}', [AuthController::class, 'reset'], ['guest']);

// Student area
$router->get('/espace', [Student\DashboardController::class, 'index'], ['student']);
$router->get('/espace/profil', [Student\DashboardController::class, 'profile'], ['student']);
$router->post('/espace/profil', [Student\DashboardController::class, 'updateProfile'], ['student']);
$router->post('/espace/profil/mot-de-passe', [Student\DashboardController::class, 'password'], ['student']);
$router->get('/espace/notifications', [Student\DashboardController::class, 'notifications'], ['student']);
$router->post('/espace/notifications/{id}/lue', [Student\DashboardController::class, 'readNotification'], ['auth']);
$router->post('/espace/notifications/tout-lire', [Student\DashboardController::class, 'readAll'], ['auth']);
$router->get('/espace/formations', [Student\LearningController::class, 'courses'], ['student']);
$router->get('/espace/modules/{slug}', [Student\LearningController::class, 'module'], ['student']);
$router->get('/espace/lecons/{id}', [Student\LearningController::class, 'lesson'], ['student']);
$router->get('/espace/ressources/{id}', [Admin\ResourceController::class, 'studentDownload'], ['student']);
$router->get('/espace/lecons/{id}/fichier', [Student\LearningController::class, 'lessonFile'], ['student']);
$router->post('/espace/lecons/{id}/terminer', [Student\LearningController::class, 'completeLesson'], ['student']);
$router->get('/espace/evaluations', [Student\LearningController::class, 'assessments'], ['student']);
$router->get('/espace/evaluations/{id}', [Student\LearningController::class, 'assessment'], ['student']);
$router->post('/espace/evaluations/{id}', [Student\LearningController::class, 'submitAssessment'], ['student']);
$router->get('/espace/resultats', [Student\LearningController::class, 'results'], ['student']);
$router->get('/espace/calendrier', [Student\LearningController::class, 'calendar'], ['student']);
$router->get('/espace/paiements', [Student\BillingController::class, 'payments'], ['student']);
$router->get('/espace/factures/{number}', [Student\BillingController::class, 'invoice'], ['auth']);
$router->get('/espace/abonnement', [Student\BillingController::class, 'subscription'], ['student']);
$router->post('/espace/abonnement/echeances/{id}/payer', [Student\BillingController::class, 'payInstallment'], ['student']);
$router->post('/espace/abonnement/resilier', [Student\BillingController::class, 'cancel'], ['student']);
$router->post('/espace/abonnement/reprendre', [Student\BillingController::class, 'resume'], ['student']);
$router->post('/espace/abonnement/manuel', [Student\BillingController::class, 'disableAuto'], ['student']);
$router->get('/espace/certificats', [Student\DocumentController::class, 'certificates'], ['student']);
$router->get('/espace/certificats/{number}', [Student\DocumentController::class, 'certificate'], ['auth']);
$router->get('/espace/carte', [Student\DocumentController::class, 'card'], ['student']);

// Administration
$router->get('/admin', [Admin\DashboardController::class, 'index'], ['staff']);
$router->get('/admin/rapports', [Admin\DashboardController::class, 'reports'], ['staff', 'perm:reports.view']);
$router->get('/admin/candidatures', [Admin\ApplicationController::class, 'index'], ['staff', 'perm:applications.manage']);
$router->get('/admin/candidatures/{id}', [Admin\ApplicationController::class, 'show'], ['staff', 'perm:applications.manage']);
$router->post('/admin/candidatures/{id}/decision', [Admin\ApplicationController::class, 'decide'], ['staff', 'perm:applications.manage']);
$router->get('/admin/documents/{id}', [Admin\ApplicationController::class, 'document'], ['staff', 'perm:applications.manage']);
$router->get('/admin/etudiants', [Admin\StudentController::class, 'index'], ['staff', 'perm:students.view']);
$router->get('/admin/etudiants/{id}', [Admin\StudentController::class, 'show'], ['staff', 'perm:students.view']);
$router->post('/admin/etudiants/{id}/statut', [Admin\StudentController::class, 'toggle'], ['staff', 'perm:students.manage']);
$router->get('/admin/personnel', [Admin\StaffController::class, 'index'], ['staff', 'perm:staff.view']);
$router->get('/admin/personnel/nouveau', [Admin\StaffController::class, 'create'], ['staff', 'perm:staff.manage']);
$router->post('/admin/personnel', [Admin\StaffController::class, 'store'], ['staff', 'perm:staff.manage']);
$router->get('/admin/personnel/{id}', [Admin\StaffController::class, 'show'], ['staff', 'perm:staff.view']);
$router->post('/admin/personnel/{id}', [Admin\StaffController::class, 'update'], ['staff', 'perm:staff.manage']);
$router->get('/admin/personnel/{id}/photo', [Admin\StaffController::class, 'photoFile'], ['staff', 'perm:staff.view']);
$router->get('/admin/formateurs', [Admin\TrainerController::class, 'index'], ['staff', 'perm:trainers.manage']);
$router->get('/admin/formateurs/nouveau', [Admin\TrainerController::class, 'create'], ['staff', 'perm:trainers.manage']);
$router->get('/admin/formateurs/{id}', [Admin\TrainerController::class, 'show'], ['staff', 'perm:trainers.manage']);
$router->get('/admin/formateurs/{id}/photo', [Admin\TrainerController::class, 'photo'], ['staff']);
$router->get('/admin/formateurs/{id}/cv', [Admin\TrainerController::class, 'cv'], ['staff', 'perm:trainers.manage']);
$router->post('/admin/formateurs', [Admin\TrainerController::class, 'store'], ['staff', 'perm:trainers.manage']);
$router->post('/admin/formateurs/{id}', [Admin\TrainerController::class, 'update'], ['staff', 'perm:trainers.manage']);
$router->get('/admin/formateurs/{id}/carte', [Admin\TrainerController::class, 'card'], ['staff', 'perm:trainers.manage']);
// Programme: formations, parcours, unités, modules, chapitres, leçons, ressources
$router->get('/admin/formations', [Admin\ProgrammeController::class, 'index'], ['staff', 'perm:courses.manage']);
$router->get('/admin/formations/nouvelle', [Admin\ProgrammeController::class, 'create'], ['staff', 'perm:programmes.manage']);
$router->post('/admin/formations', [Admin\ProgrammeController::class, 'store'], ['staff', 'perm:programmes.manage']);
$router->get('/admin/formations/{id}', [Admin\ProgrammeController::class, 'show'], ['staff', 'perm:courses.manage']);
$router->post('/admin/formations/{id}', [Admin\ProgrammeController::class, 'update'], ['staff', 'perm:programmes.manage']);
$router->post('/admin/formations/{id}/formateurs', [Admin\ProgrammeController::class, 'syncTrainers'], ['staff', 'perm:programmes.manage']);
$router->post('/admin/formations/{id}/modules', [Admin\ProgrammeController::class, 'attachModule'], ['staff', 'perm:programmes.manage']);
$router->post('/admin/formations/{id}/modules/{module}/retirer', [Admin\ProgrammeController::class, 'detachModule'], ['staff', 'perm:programmes.manage']);
$router->post('/admin/formations/{id}/modules/{module}/deplacer', [Admin\ProgrammeController::class, 'moveModule'], ['staff', 'perm:programmes.manage']);
$router->post('/admin/formations/{id}/modules/{module}/obligatoire', [Admin\ProgrammeController::class, 'toggleMandatory'], ['staff', 'perm:programmes.manage']);
$router->post('/admin/formations/{id}/parcours', [Admin\ProgrammeController::class, 'storeTrack'], ['staff', 'perm:programmes.manage']);
$router->post('/admin/parcours/{id}', [Admin\ProgrammeController::class, 'updateTrack'], ['staff', 'perm:programmes.manage']);
$router->post('/admin/parcours/{id}/supprimer', [Admin\ProgrammeController::class, 'deleteTrack'], ['staff', 'perm:programmes.manage']);
$router->post('/admin/formations/{id}/ue', [Admin\ProgrammeController::class, 'storeUnit'], ['staff', 'perm:programmes.manage']);
$router->post('/admin/ue/{id}', [Admin\ProgrammeController::class, 'updateUnit'], ['staff', 'perm:programmes.manage']);
$router->post('/admin/ue/{id}/supprimer', [Admin\ProgrammeController::class, 'deleteUnit'], ['staff', 'perm:programmes.manage']);
$router->get('/admin/modules/{id}', [Admin\CourseController::class, 'module'], ['staff', 'perm:courses.manage']);
$router->post('/admin/modules', [Admin\CourseController::class, 'createModule'], ['staff', 'perm:courses.manage']);
$router->post('/admin/modules/{id}', [Admin\CourseController::class, 'updateModule'], ['staff', 'perm:courses.manage']);
$router->post('/admin/modules/{id}/chapitres', [Admin\CourseController::class, 'storeChapter'], ['staff', 'perm:courses.manage']);
$router->post('/admin/chapitres/{id}', [Admin\CourseController::class, 'updateChapter'], ['staff', 'perm:courses.manage']);
$router->post('/admin/chapitres/{id}/supprimer', [Admin\CourseController::class, 'deleteChapter'], ['staff', 'perm:courses.manage']);
$router->post('/admin/chapitres/{id}/deplacer', [Admin\CourseController::class, 'moveChapter'], ['staff', 'perm:courses.manage']);
$router->post('/admin/modules/{id}/lecons', [Admin\CourseController::class, 'storeLesson'], ['staff', 'perm:courses.manage']);
$router->get('/admin/lecons/{id}', [Admin\CourseController::class, 'editLesson'], ['staff', 'perm:courses.manage']);
$router->get('/admin/lecons/{id}/apercu', [Admin\CourseController::class, 'previewLesson'], ['staff', 'perm:courses.manage']);
$router->get('/admin/lecons/{id}/fichier', [Admin\CourseController::class, 'lessonFile'], ['staff', 'perm:courses.manage']);
$router->post('/admin/lecons/{id}', [Admin\CourseController::class, 'updateLesson'], ['staff', 'perm:courses.manage']);
$router->post('/admin/lecons/{id}/deplacer', [Admin\CourseController::class, 'moveLesson'], ['staff', 'perm:courses.manage']);
$router->post('/admin/lecons/{id}/supprimer', [Admin\CourseController::class, 'deleteLesson'], ['staff', 'perm:courses.manage']);
$router->post('/admin/ressources', [Admin\ResourceController::class, 'store'], ['staff']);
$router->get('/admin/ressources/{id}', [Admin\ResourceController::class, 'download'], ['staff']);
$router->post('/admin/ressources/{id}/supprimer', [Admin\ResourceController::class, 'delete'], ['staff']);
$router->post('/admin/medias', [Admin\ResourceController::class, 'uploadMedia'], ['staff']);
$router->get('/medias/{id}', [Admin\ResourceController::class, 'media'], ['auth']);
$router->post('/admin/contenus/{entity}/{id}/{action}', [Admin\WorkflowController::class, 'apply'], ['staff']);
$router->get('/admin/validation', [Admin\WorkflowController::class, 'queue'], ['staff', 'perm:courses.manage']);
$router->get('/admin/calendrier', [Admin\SessionController::class, 'index'], ['staff', 'perm:sessions.manage']);
$router->post('/admin/calendrier', [Admin\SessionController::class, 'store'], ['staff', 'perm:sessions.manage']);
$router->get('/admin/calendrier/{id}', [Admin\SessionController::class, 'show'], ['staff', 'perm:sessions.manage']);
$router->post('/admin/calendrier/{id}', [Admin\SessionController::class, 'update'], ['staff', 'perm:sessions.manage']);
$router->post('/admin/calendrier/{id}/reporter', [Admin\SessionController::class, 'postpone'], ['staff', 'perm:sessions.manage']);
$router->post('/admin/calendrier/{id}/annuler', [Admin\SessionController::class, 'cancel'], ['staff', 'perm:sessions.manage']);
$router->post('/admin/calendrier/{id}/maintenir', [Admin\SessionController::class, 'restore'], ['staff', 'perm:sessions.manage']);
$router->post('/admin/calendrier/{id}/supprimer', [Admin\SessionController::class, 'delete'], ['staff', 'perm:sessions.manage']);
$router->get('/admin/evaluations', [Admin\AssessmentController::class, 'index'], ['staff', 'perm:assessments.manage']);
$router->post('/admin/evaluations', [Admin\AssessmentController::class, 'store'], ['staff', 'perm:assessments.manage']);
$router->get('/admin/evaluations/{id}', [Admin\AssessmentController::class, 'edit'], ['staff', 'perm:assessments.manage']);
$router->post('/admin/evaluations/{id}', [Admin\AssessmentController::class, 'update'], ['staff', 'perm:assessments.manage']);
$router->post('/admin/evaluations/{id}/questions', [Admin\AssessmentController::class, 'storeQuestion'], ['staff', 'perm:assessments.manage']);
$router->post('/admin/questions/{id}/supprimer', [Admin\AssessmentController::class, 'deleteQuestion'], ['staff', 'perm:assessments.manage']);
$router->get('/admin/corrections', [Admin\GradingController::class, 'queue'], ['staff', 'perm:grading.manage']);
$router->get('/admin/corrections/{id}', [Admin\GradingController::class, 'show'], ['staff']);
$router->post('/admin/corrections/{id}', [Admin\GradingController::class, 'grade'], ['staff', 'perm:grading.manage']);
$router->get('/admin/resultats', [Admin\GradingController::class, 'results'], ['staff', 'perm:results.view']);
$router->get('/admin/certifications', [Admin\CertificateController::class, 'index'], ['staff', 'perm:certificates.view']);
$router->post('/admin/certifications/{enrollment}/delivrer', [Admin\CertificateController::class, 'issue'], ['staff', 'perm:certificates.issue']);
$router->post('/admin/certifications/{id}/revoquer', [Admin\CertificateController::class, 'revoke'], ['staff', 'perm:certificates.revoke']);
$router->get('/admin/abonnements', [Admin\BillingController::class, 'subscriptions'], ['staff', 'perm:billing.view']);
$router->post('/admin/abonnements/{id}/resilier', [Admin\BillingController::class, 'cancel'], ['staff', 'perm:billing.manage']);
$router->get('/admin/echeances', [Admin\BillingController::class, 'installments'], ['staff', 'perm:billing.view']);
$router->post('/admin/echeances/{id}/relance', [Admin\BillingController::class, 'remind'], ['staff', 'perm:billing.manage']);
$router->get('/admin/transactions', [Admin\BillingController::class, 'transactions'], ['staff', 'perm:billing.view']);
$router->post('/admin/transactions/{id}/verifier', [Admin\BillingController::class, 'verify'], ['staff', 'perm:billing.manage']);
$router->post('/admin/transactions/{id}/rembourser', [Admin\BillingController::class, 'requestRefund'], ['staff', 'perm:billing.manage']);
$router->get('/admin/remboursements', [Admin\BillingController::class, 'refunds'], ['staff', 'perm:billing.view']);
$router->post('/admin/remboursements/{id}', [Admin\BillingController::class, 'processRefund'], ['staff', 'perm:billing.refund']);
$router->get('/admin/webhooks', [Admin\BillingController::class, 'webhooks'], ['staff', 'perm:billing.view']);
$router->get('/admin/notifications', [Admin\NotificationController::class, 'index'], ['staff', 'perm:notifications.send']);
$router->post('/admin/notifications', [Admin\NotificationController::class, 'send'], ['staff', 'perm:notifications.send']);
$router->get('/admin/utilisateurs', [Admin\UserController::class, 'index'], ['staff', 'perm:users.manage']);
$router->post('/admin/utilisateurs', [Admin\UserController::class, 'store'], ['staff', 'perm:users.manage']);
$router->post('/admin/roles', [Admin\UserController::class, 'permissions'], ['staff', 'perm:roles.manage']);
$router->get('/admin/journal', [Admin\UserController::class, 'audit'], ['staff', 'perm:audit.view']);
$router->get('/admin/export/{dataset}', [Admin\ExportController::class, 'export'], ['staff', 'perm:exports.run']);
