<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\Config;
use EasyDidak\Core\Database;
use EasyDidak\Core\View;
use EasyDidak\Services\DocumentationHelp;
use Throwable;

final class AdminController
{
    public function index(): void
    {
        $databaseStatus = 'nicht geprüft';
        try {
            Database::connection()->query('SELECT 1');
            $databaseStatus = 'verbunden';
        } catch (Throwable) {
            $databaseStatus = 'nicht verbunden';
        }

        $root = dirname(__DIR__, 2);
        $help = new DocumentationHelp($root);
        $baseUrl = defined('BASE_URL') ? BASE_URL : '';

        $adminItems = [
            [
                'title' => 'Sicherheitsrichtlinien',
                'description' => 'Sitzungsdauer, Sperrregeln, Passwortvorgaben und automatische Bereinigung zentral konfigurieren.',
                'value' => null,
                'url' => $baseUrl . '/admin/security-settings',
                'button' => 'Richtlinien verwalten',
                'help' => ['title'=>'Sicherheitsrichtlinien','text'=>'Zentrale Laufzeitkonfiguration für Sitzungen, Login-Sperren und Passwortanforderungen.','source'=>'RC.5.build.0002'],
            ],
            [
                'title' => 'Aktive Sitzungen',
                'description' => 'Eigene und administrative Sitzungsverwaltung mit sofortigem Widerruf.',
                'value' => null,
                'url' => $baseUrl . '/admin/sessions',
                'button' => 'Sitzungen verwalten',
                'help' => ['title'=>'Aktive Sitzungen','text'=>'Zeigt alle serverseitig registrierten Anmeldesitzungen. Einzelne Sitzungen oder sämtliche Sitzungen eines Benutzers können sofort beendet werden.','source'=>'RC.5.1 Unterphase 7'],
            ],
            [
                'title' => 'Zwei-Faktor-Authentifizierung',
                'description' => 'TOTP-Schutz für das eigene Konto einrichten und verwalten.',
                'value' => null,
                'url' => $baseUrl . '/account/2fa',
                'button' => '2FA verwalten',
                'help' => ['title'=>'Zwei-Faktor-Authentifizierung','text'=>'Optionaler zweiter Anmeldefaktor mit Authenticator-App und einmal verwendbaren Backup-Codes.','source'=>'RC.5.1 Unterphase 5'],
            ],
            [
                'title' => 'Sicherheitsübersicht',
                'description' => 'Login-Historie, Fehlanmeldungen, aktive Sperren und auffällige Konten zentral prüfen.',
                'value' => null,
                'url' => $baseUrl . '/admin/security',
                'button' => 'Sicherheit prüfen',
                'help' => ['title'=>'Sicherheitsübersicht','text'=>'Die Übersicht wertet das bestehende Audit-Log aus und zeigt erfolgreiche und fehlgeschlagene Anmeldungen sowie gesperrte oder deaktivierte Konten.','source'=>'RC.5.1 Unterphase 3'],
            ],
            [
                'title' => 'Benutzer und Rollen',
                'description' => 'Benutzerkonten anlegen, bearbeiten, sperren, Rollen zuweisen und Passwörter erneuern.',
                'value' => null,
                'url' => $baseUrl . '/admin/users',
                'button' => 'Benutzer verwalten',
                'help' => ['title'=>'Benutzerverwaltung','text'=>'Nur Administratoren können Benutzerkonten verwalten. Das eigene aktive Administratorkonto und der letzte aktive Administrator sind besonders geschützt.','source'=>'RC.5.1 Unterphase 1'],
            ],
            [
                'title' => 'Datenbankstatus',
                'description' => 'Aktueller Verbindungsstatus der in der Konfiguration eingetragenen Datenbank.',
                'value' => $databaseStatus,
                'url' => null,
                'button' => null,
                'help' => $help->excerpt(
                    'TUTORIAL_01_PROFESSIONELLES_GRUNDGERUEST.md',
                    'Datenbankverbindung',
                    'Datenbankverbindung',
                    'Die Statusanzeige prüft, ob easyDidak die konfigurierte Datenbank über PDO erreichen kann.'
                ),
            ],
            [
                'title' => 'DataForm-Modul',
                'description' => 'Tabellen der Datenbank anzeigen und neue Tabellen mit Startfeldern anlegen.',
                'value' => null,
                'url' => $baseUrl . '/admin/tables',
                'button' => 'Tabellen verwalten',
                'help' => $help->excerpt(
                    'TUTORIAL_02_TABELLEN_MIT_DATAFORM_ANLEGEN.md',
                    'Ziel dieses Schrittes',
                    'Tabellen verwalten',
                    'Die Tabellenverwaltung kapselt Schemaänderungen im DataForm-Modul und führt sie nicht direkt im Controller aus.'
                ),
            ],
            [
                'title' => 'DataForm-Designer',
                'description' => 'Aus einer vorhandenen Tabelle ein konfigurierbares Eingabeformular erzeugen.',
                'value' => null,
                'url' => $baseUrl . '/admin/forms',
                'button' => 'DataForms verwalten',
                'help' => $help->excerpt(
                    'TUTORIAL_06_DATAFORM_DESIGNER.md',
                    'Funktionsumfang',
                    'DataForms verwalten',
                    'Der Designer erzeugt aus vorhandenen Tabellen konfigurierbare Formulare einschließlich Feldtypen, Sichtbarkeit und Validierung.'
                ),
            ],
            [
                'title' => 'Relationen-Designer',
                'description' => '1:1-, 1:n- und n:m-Beziehungen zentral anlegen und auf DataForms übertragen.',
                'value' => null,
                'url' => $baseUrl . '/admin/relations',
                'button' => 'Beziehungen verwalten',
                'help' => $help->excerpt(
                    'TUTORIAL_10_RELATIONEN_DESIGNER.md',
                    'Antwort auf die zentrale Frage',
                    'Beziehungen verwalten',
                    'Beziehungen werden zentral definiert und anschließend einer DataForm der Haupttabelle zugeordnet.'
                ),
            ],
            [
                'title' => 'Hilfedokumentation',
                'description' => 'Tutorial-, Phasen- und technische Dokumentationsquellen zentral prüfen und durchsuchen.',
                'value' => null,
                'url' => $baseUrl . '/admin/help-docs',
                'button' => 'Hilfedokumentation verwalten',
                'help' => $help->excerpt(
                    'PHASE_12_VERSIONIERTE_DOKUMENTATIONSHILFE.md',
                    'Ziel',
                    'Hilfedokumentation verwalten',
                    'Das Dokumentationsregister zeigt alle eingebundenen Hilfsquellen mit Version, Prüfsumme und Aktualitätsstatus.'
                ),
            ],
            [
                'title' => 'Systemdiagnose und RC-Bereitschaft',
                'description' => 'PHP-Erweiterungen, php.ini, Schreibrechte, Uploadgrenzen und Releasebereitschaft zentral prüfen.',
                'value' => (string)Config::get('app.version', 'unbekannt'),
                'url' => $baseUrl . '/admin/system-check',
                'button' => 'Diagnosecenter öffnen',
                'help' => $help->excerpt(
                    'PHASE_17_KONSOLIDIERUNG_RC_VORBEREITUNG.md',
                    'Ziel',
                    'RC-Bereitschaft',
                    'Die RC-Prüfung bündelt die wichtigsten technischen Abnahmepunkte vor der Erzeugung von RC.5.0.'
                ),
            ],
            [
                'title' => 'Schema- und Migrationsmanager',
                'description' => 'Datenbankschema, verfügbare Migrationen, Versionen und Ausführungsprotokolle verwalten.',
                'value' => null,
                'url' => $baseUrl . '/admin/migrations',
                'button' => 'Migrationen verwalten',
                'help' => $help->excerpt(
                    'docs/SCHEMA_UND_MIGRATIONSMANAGER.md',
                    'Ziel',
                    'Migrationen verwalten',
                    'Der zentrale Manager verwaltet Migrationen, Versionen, Prüfsummen, Ausführungsreihenfolge und Fehlerprotokolle.'
                ),
            ],
        ];

        View::render('admin/dashboard', [
            'title' => 'Administration',
            'adminItems' => $adminItems,
        ]);
    }
}
