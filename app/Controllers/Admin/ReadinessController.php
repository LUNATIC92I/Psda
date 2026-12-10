<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Env;

/**
 * Go-live checklist. Every check reads the actual configuration or recorded data; secret values are never
 * displayed, only whether they are set. Nothing here changes data: each item links to the page that does.
 */
final class ReadinessController extends Controller
{
    public function index(): void
    {
        $groups = [
            'Configuration du serveur' => $this->configuration(),
            'Établissement' => $this->institution(),
            'Contenus de démonstration' => $this->demo(),
            'Programme et calendrier' => $this->programme(),
        ];
        $counts = ['blocker' => 0, 'warning' => 0, 'ok' => 0];
        foreach ($groups as $items) {
            foreach ($items as $i) {
                $counts[$i['level']]++;
            }
        }
        $this->view('admin/readiness', ['groups' => $groups, 'counts' => $counts, 'pageTitle' => 'Mise en service'], 'dashboard');
    }

    private static function item(string $level, string $title, string $detail, ?string $link = null, ?string $action = null): array
    {
        return compact('level', 'title', 'detail', 'link', 'action');
    }

    private function configuration(): array
    {
        $env = (string) Env::get('APP_ENV', 'local');
        $debug = Env::get('APP_DEBUG', false) === true;
        $url = (string) Env::get('APP_URL', '');
        $secure = Env::get('SESSION_SECURE_COOKIE', false) === true;
        $provider = (string) Env::get('PAYMENT_PROVIDER', 'sandbox');
        $keys = array_filter(['CINETPAY_API_KEY', 'CINETPAY_SITE_ID', 'CINETPAY_SECRET_KEY'], fn ($k) => (string) Env::get($k, '') === '');
        $mail = (string) Env::get('MAIL_DRIVER', 'log');
        $from = (string) Env::get('MAIL_FROM_ADDRESS', '');
        $file = 'Fichier .env du serveur';

        return [
            $env === 'production'
                ? self::item('ok', 'Environnement de production', 'APP_ENV vaut production.')
                : self::item('blocker', 'Environnement de production', 'APP_ENV vaut « ' . $env . ' ». Passez-le à production sur le serveur public : les comptes et données de démonstration y sont alors refusés.', null, $file),
            $debug
                ? self::item('blocker', 'Mode débogage désactivé', 'APP_DEBUG est actif : les erreurs détaillées seraient visibles des visiteurs.', null, $file)
                : self::item('ok', 'Mode débogage désactivé', 'APP_DEBUG est désactivé.'),
            str_starts_with($url, 'https://') && $secure
                ? self::item('ok', 'Connexion chiffrée', 'APP_URL est en https et les cookies de session sont sécurisés.')
                : self::item('blocker', 'Connexion chiffrée', 'APP_URL doit commencer par https:// et SESSION_SECURE_COOKIE valoir true.', null, $file),
            $provider === 'cinetpay' && !$keys
                ? self::item('ok', 'Paiements CinetPay', 'Le prestataire CinetPay est sélectionné et ses trois clés sont renseignées (valeurs non affichées).')
                : self::item('blocker', 'Paiements CinetPay', $provider !== 'cinetpay'
                    ? 'Le prestataire de test est actif : aucun paiement réel ne peut être encaissé. Indiquez PAYMENT_PROVIDER=cinetpay et les clés de votre compte marchand.'
                    : 'Clé(s) manquante(s) : ' . implode(', ', $keys) . '.', null, $file),
            $mail === 'smtp' && (string) Env::get('MAIL_HOST', '') !== ''
                ? self::item('ok', 'Envoi des e-mails', 'Un serveur SMTP est configuré.')
                : self::item('blocker', 'Envoi des e-mails', 'Les e-mails sont seulement écrits dans storage/mail : candidats et participants ne les reçoivent pas. Configurez MAIL_DRIVER=smtp et le serveur d\'envoi.', null, $file),
            $from !== '' && !str_ends_with($from, '.local')
                ? self::item('ok', 'Adresse d\'expédition', 'Les e-mails partent de ' . $from . '.')
                : self::item('warning', 'Adresse d\'expédition', 'MAIL_FROM_ADDRESS doit être une adresse réelle du domaine de l\'académie.', null, $file),
        ];
    }

    private function institution(): array
    {
        $missing = legal_missing();
        $defaultAdmin = (int) Database::value('SELECT COUNT(*) FROM users WHERE email LIKE "%@psda.local" AND deleted_at IS NULL AND status = "active"');
        return [
            $missing
                ? self::item('blocker', 'Identité légale', 'À renseigner d\'après vos documents officiels : ' . implode(', ', $missing) . '.', '/admin/etablissement', 'Compléter')
                : self::item('ok', 'Identité légale', 'Les informations obligatoires des mentions légales et des factures sont renseignées.', '/admin/etablissement', 'Consulter'),
            $defaultAdmin
                ? self::item('warning', 'Comptes d\'installation', $defaultAdmin . ' compte(s) actif(s) utilisent encore une adresse en psda.local. Remplacez-la par une adresse réelle pour recevoir les alertes et réinitialiser le mot de passe.', '/admin/utilisateurs', 'Utilisateurs')
                : self::item('ok', 'Comptes d\'installation', 'Aucun compte actif n\'utilise d\'adresse d\'installation.'),
        ];
    }

    private function demo(): array
    {
        $courses = (int) Database::value('SELECT COUNT(*) FROM courses WHERE is_demo = 1 AND status <> "archived"');
        $users = (int) Database::value('SELECT COUNT(*) FROM users WHERE is_demo = 1 AND status = "active" AND deleted_at IS NULL');
        $sessions = (int) Database::value('SELECT COUNT(*) FROM course_sessions WHERE is_demo = 1 AND status <> "cancelled" AND starts_at >= ?', [now()]);
        return [
            demo_public()
                ? self::item('blocker', 'Démonstration masquée au public', 'Les contenus de démonstration sont visibles sur le site public.', '/admin/demo', 'Masquer')
                : self::item('ok', 'Démonstration masquée au public', 'Les contenus de démonstration ne sont pas visibles sur le site public.'),
            $courses
                ? self::item('warning', 'Programme officiel', $courses . ' formation(s) portent encore l\'indicateur DÉMO. Adoptez le programme après relecture, ou archivez ces formations.', '/admin/demo', 'Gérer')
                : self::item('ok', 'Programme officiel', 'Aucune formation active ne porte l\'indicateur DÉMO.'),
            $users
                ? self::item('warning', 'Comptes de démonstration', $users . ' compte(s) de démonstration sont actifs. Supprimez-les avant l\'ouverture.', '/admin/demo', 'Gérer')
                : self::item('ok', 'Comptes de démonstration', 'Aucun compte de démonstration actif.'),
            $sessions
                ? self::item('warning', 'Séances de démonstration', $sessions . ' séance(s) à venir sont fictives. Elles sont cachées aux vrais participants ; supprimez-les une fois le calendrier réel saisi.', '/admin/demo', 'Gérer')
                : self::item('ok', 'Séances de démonstration', 'Aucune séance de démonstration à venir.'),
        ];
    }

    private function programme(): array
    {
        $items = [];
        $published = (int) Database::value('SELECT COUNT(*) FROM courses WHERE status = "published" AND is_demo = 0');
        $items[] = $published
            ? self::item('ok', 'Formations publiées', $published . ' formation(s) officielle(s) publiée(s).', '/admin/formations', 'Formations')
            : self::item('blocker', 'Formations publiées', 'Aucune formation officielle n\'est publiée : le catalogue public est vide.', '/admin/formations', 'Formations');

        $official = (int) Database::value('SELECT COUNT(*) FROM courses WHERE status <> "archived" AND is_demo = 0');
        if ($official === 0) {
            $items[] = self::item('warning', 'Dates et formateurs', 'Aucune formation officielle n\'existe encore : les dates et les formateurs seront contrôlés une fois le programme adopté ou créé.');
            return array_merge($items, $this->calendarAndUnits());
        }
        $undated = Database::all('SELECT id, title FROM courses WHERE status <> "archived" AND is_demo = 0 AND (starts_on IS NULL OR ends_on IS NULL) ORDER BY position, id');
        $items[] = $undated
            ? self::item('warning', 'Dates des formations', 'Sans date de début ou de fin : ' . implode(', ', array_column($undated, 'title')) . '. Ne les saisissez qu\'une fois arrêtées.', '/admin/formations/' . $undated[0]['id'], 'Renseigner')
            : self::item('ok', 'Dates des formations', 'Chaque formation officielle a ses dates.');

        $noTrainer = Database::all(
            'SELECT m.id, m.title FROM modules m
             WHERE m.status <> "archived" AND m.is_demo = 0
               AND NOT EXISTS (SELECT 1 FROM trainers t WHERE t.id = m.trainer_id AND t.is_demo = 0 AND t.status = "active")
               AND NOT EXISTS (SELECT 1 FROM module_trainers mt JOIN trainers t ON t.id = mt.trainer_id WHERE mt.module_id = m.id AND t.is_demo = 0 AND t.status = "active")
             ORDER BY m.id'
        );
        $items[] = $noTrainer
            ? self::item('warning', 'Formateurs affectés', count($noTrainer) . ' module(s) sans formateur réel : ' . implode(', ', array_column($noTrainer, 'title')) . '.', '/admin/modules/' . $noTrainer[0]['id'], 'Affecter')
            : self::item('ok', 'Formateurs affectés', 'Chaque module officiel a au moins un formateur réel.');
        return array_merge($items, $this->calendarAndUnits());
    }

    private function calendarAndUnits(): array
    {
        $items = [];

        $sessions = (int) Database::value('SELECT COUNT(*) FROM course_sessions WHERE is_demo = 0 AND status <> "cancelled" AND starts_at >= ?', [now()]);
        $items[] = $sessions
            ? self::item('ok', 'Calendrier des séances', $sessions . ' séance(s) réelle(s) à venir.', '/admin/calendrier', 'Calendrier')
            : self::item('warning', 'Calendrier des séances', 'Aucune séance réelle n\'est planifiée.', '/admin/calendrier', 'Planifier');

        $units = Database::all(
            'SELECT u.id, u.course_id, u.code, u.title, u.hours, c.title AS course,
                COUNT(cm.module_id) AS modules, SUM(m.duration_hours) AS module_hours
             FROM teaching_units u JOIN courses c ON c.id = u.course_id
             LEFT JOIN course_modules cm ON cm.unit_id = u.id AND cm.course_id = u.course_id
             LEFT JOIN modules m ON m.id = cm.module_id AND m.status <> "archived"
             WHERE c.status <> "archived"
             GROUP BY u.id, u.course_id, u.code, u.title, u.hours, c.title, c.position
             ORDER BY c.position, u.position, u.id'
        );
        $gaps = $transversal = [];
        $gapCourse = $transCourse = null;
        foreach ($units as $u) {
            $name = trim(($u['code'] ? $u['code'] . ' ' : '') . $u['title']);
            if ((int) $u['modules'] === 0) {
                $transversal[] = $name;
                $transCourse ??= $u['course_id'];
            } elseif ($u['hours'] !== null && (int) $u['hours'] !== (int) $u['module_hours']) {
                $gaps[] = $name . ' : ' . (int) $u['hours'] . ' h prévues, ' . (int) $u['module_hours'] . ' h de modules';
                $gapCourse ??= $u['course_id'];
            }
        }
        $items[] = $gaps
            ? self::item('warning', 'Volumes horaires des unités', 'Écart entre le volume de l\'unité et celui de ses modules : ' . implode(' ; ', $gaps) . '.', '/admin/formations/' . $gapCourse, 'Vérifier')
            : self::item('ok', 'Volumes horaires des unités', 'Les volumes des unités correspondent à ceux de leurs modules.');
        if ($transversal) {
            $items[] = self::item('warning', 'Unités sans module', 'À confirmer comme enseignement transversal, ou à compléter d\'un module : ' . implode(', ', $transversal) . '.', '/admin/formations/' . $transCourse, 'Vérifier');
        }
        return $items;
    }
}
