<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Support\XlsxWriter;

final class ExportController extends Controller
{
    /** dataset => [required permission, title, header, SQL] */
    private function datasets(bool $tests): array
    {
        $t = $tests ? '' : ' WHERE t.is_test = 0';
        return [
            'candidatures' => ['applications.manage', 'Candidatures', ['Numéro', 'Date', 'Nom', 'Prénom', 'E-mail', 'Téléphone', 'Nationalité', 'Pays de résidence', 'Profession', 'Formation', 'Statut'],
                'SELECT a.number, a.created_at, a.last_name, a.first_name, a.email, a.phone, a.nationality, a.country_of_residence, a.profession, c.title, a.status FROM applications a JOIN courses c ON c.id = a.course_id ORDER BY a.id'],
            'etudiants' => ['students.view', 'Étudiants', ['N° étudiant', 'Nom', 'Prénom', 'E-mail', 'Pays', 'Formation', 'Statut inscription', 'Progression (%)'],
                'SELECT sp.student_number, u.last_name, u.first_name, u.email, sp.country_of_residence, c.title, e.status, e.progress FROM users u JOIN student_profiles sp ON sp.user_id = u.id LEFT JOIN enrollments e ON e.user_id = u.id LEFT JOIN courses c ON c.id = e.course_id ORDER BY u.last_name'],
            'transactions' => ['billing.view', 'Transactions', ['Référence', 'Date', 'Participant', 'E-mail', 'Type', 'Prestataire', 'Moyen', 'Montant (FCFA)', 'Statut', 'Test', 'Réf. prestataire'],
                'SELECT t.reference, t.created_at, CONCAT(u.last_name, " ", u.first_name), u.email, t.type, t.provider, t.channel, t.amount, t.status, IF(t.is_test, "oui", "non"), t.provider_transaction_id FROM transactions t JOIN users u ON u.id = t.user_id' . $t . ' ORDER BY t.id'],
            'factures' => ['billing.view', 'Factures', ['Numéro', 'Date', 'Participant', 'Désignation', 'Début période', 'Fin période', 'Montant (FCFA)', 'Statut', 'Test'],
                'SELECT i.number, i.issued_at, CONCAT(u.last_name, " ", u.first_name), i.description, i.period_start, i.period_end, i.amount, i.status, IF(i.is_test, "oui", "non") FROM invoices i JOIN users u ON u.id = i.user_id' . ($tests ? '' : ' WHERE i.is_test = 0') . ' ORDER BY i.id'],
            'echeances' => ['billing.view', 'Échéances', ['Abonnement', 'Participant', 'N°', 'Échéance', 'Début', 'Fin', 'Montant (FCFA)', 'Statut', 'Tentatives', 'Réglée le'],
                'SELECT s.reference, CONCAT(u.last_name, " ", u.first_name), i.sequence, i.due_date, i.period_start, i.period_end, i.amount, i.status, i.attempts, i.paid_at FROM subscription_installments i JOIN subscriptions s ON s.id = i.subscription_id JOIN users u ON u.id = s.user_id ORDER BY i.due_date'],
            'resultats' => ['assessments.manage', 'Résultats', ['Participant', 'Évaluation', 'Tentative', 'Score', 'Sur', 'Pourcentage', 'Réussite', 'Remise'],
                'SELECT CONCAT(u.last_name, " ", u.first_name), a.title, r.attempt, r.score, r.max_score, r.percent, IF(r.passed, "oui", "non"), r.submitted_at FROM results r JOIN users u ON u.id = r.user_id JOIN assessments a ON a.id = r.assessment_id ORDER BY r.id'],
            'certificats' => ['certificates.view', 'Certificats', ['Numéro', 'Code de vérification', 'Titulaire', 'Formation', 'Moyenne', 'Signataire', 'Statut', 'Délivré le'],
                'SELECT number, verification_code, holder_name, course_title, final_score, signatory_name, status, issued_at FROM certificates ORDER BY id'],
        ];
    }

    public function export(string $dataset): void
    {
        $sets = $this->datasets(isset($_GET['tests']));
        if (!isset($sets[$dataset])) {
            throw new HttpException(404);
        }
        [$perm, $title, $header, $sql] = $sets[$dataset];
        if (!Auth::can($perm)) {
            throw new HttpException(403);
        }
        $rows = Database::pdo()->query($sql)->fetchAll(\PDO::FETCH_NUM);
        $format = ($_GET['format'] ?? 'csv') === 'xlsx' ? 'xlsx' : 'csv';
        Audit::log('export.' . $dataset, 'export', null, ['format' => $format, 'rows' => count($rows)]);
        $file = 'psda-' . $dataset . '-' . gmdate('Ymd-His') . '.' . $format;
        header('Cache-Control: no-store');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        if ($format === 'xlsx') {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            echo XlsxWriter::build($title, $header, $rows);
            return;
        }
        header('Content-Type: text/csv; charset=UTF-8');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header, ';', '"', '\\');
        foreach ($rows as $r) {
            // Neutralise spreadsheet formula injection.
            fputcsv($out, array_map(fn ($v) => is_string($v) && $v !== '' && strpbrk($v[0], '=+-@') !== false && !is_numeric($v) ? "'" . $v : $v, $r), ';', '"', '\\');
        }
        fclose($out);
    }
}
