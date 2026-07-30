<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use RuntimeException;
use PDO;
use Throwable;

final class View
{
    public static function render(string $view, array $data = []): void
    {
        $file = dirname(__DIR__) . '/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("View nicht gefunden: {$view}");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $html=(string)ob_get_clean();
        $user=Session::get('auth_user');
        if (is_array($user) && !empty($user['id']) && str_contains($html, '<body')) {
            try {
                $stmt=Database::connection()->prepare('SELECT password_expires_at,force_password_change,security_level FROM users WHERE id=:id LIMIT 1');
                $stmt->execute(['id'=>(int)$user['id']]);
                $row=$stmt->fetch(PDO::FETCH_ASSOC) ?: [];
                $state=(int)($row['force_password_change']??0)===1 ? 'required' : PasswordPolicy::expiryState($row['password_expires_at']??null,(string)($row['security_level']??'standard'));
                if (in_array($state,['warning','expired','required'],true)) {
                    $base=defined('BASE_URL')?BASE_URL:'';
                    $date=htmlspecialchars((string)($row['password_expires_at']??'unbekannt'),ENT_QUOTES,'UTF-8');
                    $text=$state==='warning' ? 'Ihr Passwort läuft am '.$date.' ab.' : 'Ihr Passwort muss jetzt geändert werden.';
                    $banner='<div class="container"><div class="notice '.($state==='warning'?'warning':'error').'" role="alert"><strong>Passworthinweis:</strong> '.$text.' <a href="'.htmlspecialchars($base.'/account/password',ENT_QUOTES,'UTF-8').'">Passwort ändern</a></div></div>';
                    $html=preg_replace('/(<body[^>]*>)/i','$1'.$banner,$html,1) ?? $html;
                }
            } catch (Throwable) { }
        }
        echo $html;
    }
}
