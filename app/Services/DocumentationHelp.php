<?php
declare(strict_types=1);

namespace EasyDidak\Services;

/**
 * Liest kurze Hilfetexte direkt aus den mitgelieferten Markdown-Dokumentationen.
 * Damit bleibt die Adminhilfe an die Projektdokumentation gekoppelt.
 */
final class DocumentationHelp
{
    public function __construct(private readonly string $projectRoot)
    {
    }

    /**
     * @return array{title:string,text:string,source:string,available:bool,version:string,checksum:string,modified:string,status:string}
     */
    public function excerpt(
        string $relativeFile,
        string $sectionHeading,
        string $fallbackTitle,
        string $fallbackText
    ): array {
        $relativeFile = ltrim(str_replace('\\', '/', $relativeFile), '/');
        $file = $this->projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeFile);

        if (!is_file($file) || !is_readable($file)) {
            return $this->fallback($relativeFile, $fallbackTitle, $fallbackText);
        }

        $content = file_get_contents($file);
        if ($content === false || trim($content) === '') {
            return $this->fallback($relativeFile, $fallbackTitle, $fallbackText);
        }

        $section = $this->findSection($content, $sectionHeading);
        $text = $this->markdownToPlainText($section);

        if ($text === '') {
            return $this->fallback($relativeFile, $fallbackTitle, $fallbackText);
        }

        $meta = $this->metadata($relativeFile);

        return [
            'title' => $sectionHeading,
            'text' => $this->limit($text, 430),
            'source' => $relativeFile,
            'available' => true,
            'version' => $meta['version'],
            'checksum' => $meta['checksum'],
            'modified' => $meta['modified'],
            'status' => $meta['status'],
        ];
    }


    /**
     * Liefert einen reproduzierbaren Dokumentationsstand für die Hilfeanzeige.
     *
     * @return array{version:string,checksum:string,modified:string,status:string}
     */
    public function metadata(string $relativeFile): array
    {
        $relativeFile = ltrim(str_replace('\\', '/', $relativeFile), '/');
        $file = $this->projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeFile);

        if (!is_file($file) || !is_readable($file)) {
            return [
                'version' => 'nicht verfügbar',
                'checksum' => 'missing',
                'modified' => 'unbekannt',
                'status' => 'missing',
            ];
        }

        $mtime = filemtime($file) ?: 0;
        $checksum = hash_file('sha256', $file) ?: 'unknown';
        $ageDays = $mtime > 0 ? (int) floor((time() - $mtime) / 86400) : 9999;
        $status = $ageDays <= 180 ? 'current' : ($ageDays <= 365 ? 'review' : 'outdated');

        return [
            'version' => $mtime > 0 ? date('Y.m.d-His', $mtime) : 'unbekannt',
            'checksum' => substr($checksum, 0, 12),
            'modified' => $mtime > 0 ? date('d.m.Y H:i', $mtime) : 'unbekannt',
            'status' => $status,
        ];
    }

    private function findSection(string $content, string $sectionHeading): string
    {
        $quotedHeading = preg_quote(trim($sectionHeading), '~');
        $pattern = '~^#{1,6}\s+(?:\d+(?:\.\d+)*\.?\s+)?' . $quotedHeading . '\s*$\R(.*?)(?=^#{1,6}\s+|\z)~ims';

        if (preg_match($pattern, $content, $matches) === 1) {
            return trim((string) ($matches[1] ?? ''));
        }

        // Wenn eine Überschrift anders nummeriert ist, wird der erste inhaltliche
        // Abschnitt der Datei verwendet.
        if (preg_match('~^#{1,6}\s+.+$\R(.*?)(?=^#{1,6}\s+|\z)~ims', $content, $matches) === 1) {
            return trim((string) ($matches[1] ?? ''));
        }

        return trim($content);
    }

    private function markdownToPlainText(string $markdown): string
    {
        $markdown = preg_replace('~```.*?```~s', ' ', $markdown) ?? $markdown;
        $markdown = preg_replace('~`([^`]*)`~', '$1', $markdown) ?? $markdown;
        $markdown = preg_replace('~!\[[^\]]*\]\([^)]*\)~', ' ', $markdown) ?? $markdown;
        $markdown = preg_replace('~\[([^\]]+)\]\([^)]*\)~', '$1', $markdown) ?? $markdown;
        $markdown = preg_replace('~^\s*[-*+]\s+~m', '', $markdown) ?? $markdown;
        $markdown = preg_replace('~^\s*\d+[.)]\s+~m', '', $markdown) ?? $markdown;
        $markdown = preg_replace('~[*_>#|]~', ' ', $markdown) ?? $markdown;
        $markdown = preg_replace('~\s+~u', ' ', $markdown) ?? $markdown;

        return trim($markdown);
    }

    private function limit(string $text, int $maxLength): string
    {
        $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
        if ($length <= $maxLength) {
            return $text;
        }

        $short = function_exists('mb_substr')
            ? mb_substr($text, 0, $maxLength - 1, 'UTF-8')
            : substr($text, 0, $maxLength - 1);
        $lastSpace = function_exists('mb_strrpos')
            ? mb_strrpos($short, ' ', 0, 'UTF-8')
            : strrpos($short, ' ');
        if ($lastSpace !== false && $lastSpace > 250) {
            $short = function_exists('mb_substr')
                ? mb_substr($short, 0, $lastSpace, 'UTF-8')
                : substr($short, 0, $lastSpace);
        }

        return rtrim($short, " \t\n\r\0\x0B,.;:") . '…';
    }

    /**
     * @return array{title:string,text:string,source:string,available:bool,version:string,checksum:string,modified:string,status:string}
     */
    private function fallback(string $source, string $title, string $text): array
    {
        $meta = $this->metadata($source);

        return [
            'title' => $title,
            'text' => $text,
            'source' => $source,
            'available' => false,
            'version' => $meta['version'],
            'checksum' => $meta['checksum'],
            'modified' => $meta['modified'],
            'status' => $meta['status'],
        ];
    }

    /**
     * Liefert alle für die Adminhilfe verfügbaren Markdown-Dokumente.
     *
     * @return list<array{file:string,title:string,modified:string,version:string,checksum:string,status:string,size:int,headings:int}>
     */
    public function catalog(string $query = '', string $status = ''): array
    {
        $patterns = [
            $this->projectRoot . DIRECTORY_SEPARATOR . 'TUTORIAL_*.md',
            $this->projectRoot . DIRECTORY_SEPARATOR . 'PHASE_*.md',
            $this->projectRoot . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . '*.md',
        ];
        $files = [];
        foreach ($patterns as $pattern) {
            foreach (glob($pattern) ?: [] as $file) {
                if (is_file($file)) {
                    $files[$file] = true;
                }
            }
        }

        $queryLower = function_exists('mb_strtolower') ? mb_strtolower($query, 'UTF-8') : strtolower($query);
        $items = [];
        foreach (array_keys($files) as $file) {
            $relative = str_replace('\\', '/', ltrim(substr($file, strlen($this->projectRoot)), DIRECTORY_SEPARATOR));
            $content = file_get_contents($file) ?: '';
            $title = $this->firstHeading($content, basename($relative));
            $meta = $this->metadata($relative);
            if ($status !== '' && $meta['status'] !== $status) {
                continue;
            }
            if ($queryLower !== '') {
                $haystack = function_exists('mb_strtolower')
                    ? mb_strtolower($relative . ' ' . $title . ' ' . $content, 'UTF-8')
                    : strtolower($relative . ' ' . $title . ' ' . $content);
                if (!str_contains($haystack, $queryLower)) {
                    continue;
                }
            }
            preg_match_all('~^#{1,6}\\s+.+$~m', $content, $matches);
            $items[] = [
                'file' => $relative,
                'title' => $title,
                'modified' => $meta['modified'],
                'version' => $meta['version'],
                'checksum' => $meta['checksum'],
                'status' => $meta['status'],
                'size' => filesize($file) ?: 0,
                'headings' => count($matches[0] ?? []),
                'workflow' => $this->workflow($relative),
            ];
        }
        usort($items, static fn(array $a, array $b): int => strcasecmp($a['file'], $b['file']));
        return $items;
    }

    /** @param list<array{status:string}> $documents
     *  @return array{total:int,current:int,review:int,outdated:int,missing:int}
     */
    public function catalogSummary(array $documents): array
    {
        $summary = ['total' => count($documents), 'current' => 0, 'review' => 0, 'outdated' => 0, 'missing' => 0];
        foreach ($documents as $document) {
            $key = $document['status'] ?? 'missing';
            if (array_key_exists($key, $summary)) {
                $summary[$key]++;
            }
        }
        return $summary;
    }

    /**
     * @return array{file:string,title:string,content:string,modified:string,version:string,checksum:string,status:string,size:int,headings:list<string>}|null
     */
    public function document(string $relativeFile): ?array
    {
        $relativeFile = ltrim(str_replace('\\', '/', $relativeFile), '/');
        if ($relativeFile === '' || str_contains($relativeFile, '..') || !preg_match('~^(?:TUTORIAL_|PHASE_|docs/)~', $relativeFile)) {
            return null;
        }
        $file = $this->projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeFile);
        if (!is_file($file) || !is_readable($file) || strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'md') {
            return null;
        }
        $content = file_get_contents($file);
        if ($content === false) {
            return null;
        }
        preg_match_all('~^#{1,6}\\s+(.+)$~m', $content, $matches);
        $meta = $this->metadata($relativeFile);
        return [
            'file' => $relativeFile,
            'title' => $this->firstHeading($content, basename($relativeFile)),
            'content' => $content,
            'modified' => $meta['modified'],
            'version' => $meta['version'],
            'checksum' => $meta['checksum'],
            'status' => $meta['status'],
            'size' => filesize($file) ?: 0,
            'headings' => array_values(array_map('trim', $matches[1] ?? [])),
            'workflow' => $this->workflow($relativeFile),
        ];
    }

    private function firstHeading(string $content, string $fallback): string
    {
        if (preg_match('~^#{1,6}\\s+(.+)$~m', $content, $matches) === 1) {
            return trim((string)$matches[1]);
        }
        return pathinfo($fallback, PATHINFO_FILENAME);
    }

    /**
     * Speichert eine freigegebene Markdown-Dokumentation mit Sicherung und Protokoll.
     *
     * @return array{ok:bool,message:string,backup:?string,checksum:?string}
     */
    public function saveDocument(string $relativeFile, string $content, string $expectedChecksum = ''): array
    {
        $document = $this->document($relativeFile);
        if ($document === null) {
            return ['ok' => false, 'message' => 'Die Dokumentationsdatei ist nicht freigegeben oder nicht vorhanden.', 'backup' => null, 'checksum' => null];
        }

        $content = str_replace(["\r\n", "\r"], "\n", $content);
        if (trim($content) === '') {
            return ['ok' => false, 'message' => 'Leere Dokumentationsdateien werden nicht gespeichert.', 'backup' => null, 'checksum' => null];
        }
        if (strlen($content) > 2_000_000) {
            return ['ok' => false, 'message' => 'Die Dokumentation überschreitet die zulässige Größe von 2 MB.', 'backup' => null, 'checksum' => null];
        }
        if (!preg_match('~^#{1,6}\s+.+$~m', $content)) {
            return ['ok' => false, 'message' => 'Mindestens eine Markdown-Überschrift ist erforderlich.', 'backup' => null, 'checksum' => null];
        }

        $relativeFile = ltrim(str_replace('\\', '/', $relativeFile), '/');
        $file = $this->projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeFile);
        $currentFullChecksum = hash_file('sha256', $file) ?: '';
        if ($expectedChecksum !== '' && !hash_equals(substr($currentFullChecksum, 0, 12), $expectedChecksum)) {
            return ['ok' => false, 'message' => 'Die Datei wurde zwischenzeitlich geändert. Bitte neu laden und die Änderungen erneut prüfen.', 'backup' => null, 'checksum' => substr($currentFullChecksum, 0, 12)];
        }

        $historyDir = $this->projectRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'help-doc-history';
        if (!is_dir($historyDir) && !mkdir($historyDir, 0775, true) && !is_dir($historyDir)) {
            return ['ok' => false, 'message' => 'Das Sicherungsverzeichnis konnte nicht angelegt werden.', 'backup' => null, 'checksum' => null];
        }

        $safeName = preg_replace('~[^A-Za-z0-9._-]+~', '_', str_replace('/', '__', $relativeFile)) ?: 'document.md';
        $backupName = date('Ymd_His') . '__' . $safeName;
        $backupFile = $historyDir . DIRECTORY_SEPARATOR . $backupName;
        if (!copy($file, $backupFile)) {
            return ['ok' => false, 'message' => 'Die Sicherungskopie konnte nicht erstellt werden.', 'backup' => null, 'checksum' => null];
        }

        $temporary = $file . '.tmp-' . bin2hex(random_bytes(4));
        if (file_put_contents($temporary, $content, LOCK_EX) === false || !rename($temporary, $file)) {
            @unlink($temporary);
            return ['ok' => false, 'message' => 'Die Dokumentationsdatei konnte nicht atomar gespeichert werden.', 'backup' => $backupName, 'checksum' => null];
        }

        $newChecksum = hash_file('sha256', $file) ?: '';
        $log = [
            'time' => date(DATE_ATOM),
            'file' => $relativeFile,
            'backup' => $backupName,
            'before' => substr($currentFullChecksum, 0, 12),
            'after' => substr($newChecksum, 0, 12),
            'bytes' => strlen($content),
        ];
        file_put_contents($historyDir . DIRECTORY_SEPARATOR . 'changes.jsonl', json_encode($log, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
        $this->setWorkflow($relativeFile, 'draft', 'Inhalt wurde bearbeitet und muss erneut geprüft werden.');

        return ['ok' => true, 'message' => 'Die Hilfedokumentation wurde gespeichert.', 'backup' => $backupName, 'checksum' => substr($newChecksum, 0, 12)];
    }

    /** @return list<array{time:string,file:string,backup:string,before:string,after:string,bytes:int}> */
    public function changeHistory(int $limit = 50): array
    {
        $logFile = $this->projectRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'help-doc-history' . DIRECTORY_SEPARATOR . 'changes.jsonl';
        if (!is_file($logFile) || !is_readable($logFile)) {
            return [];
        }
        $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $items = [];
        foreach (array_reverse($lines) as $line) {
            $item = json_decode($line, true);
            if (is_array($item)) {
                $items[] = $item;
            }
            if (count($items) >= $limit) {
                break;
            }
        }
        return $items;
    }


    /**
     * Liefert die protokollierten Sicherungen eines Dokuments.
     *
     * @return list<array{time:string,file:string,backup:string,before:string,after:string,bytes:int}>
     */
    public function revisions(string $relativeFile): array
    {
        $relativeFile = ltrim(str_replace('\\', '/', $relativeFile), '/');
        if ($this->document($relativeFile) === null) {
            return [];
        }
        return array_values(array_filter(
            $this->changeHistory(1000),
            static fn(array $entry): bool => ($entry['file'] ?? '') === $relativeFile
        ));
    }

    /**
     * Lädt eine freigegebene Sicherung.
     *
     * @return array{file:string,backup:string,content:string,checksum:string,size:int,modified:string}|null
     */
    public function revision(string $relativeFile, string $backupName): ?array
    {
        $relativeFile = ltrim(str_replace('\\', '/', $relativeFile), '/');
        if ($this->document($relativeFile) === null || !$this->validBackupName($backupName)) {
            return null;
        }
        $allowed = false;
        foreach ($this->revisions($relativeFile) as $entry) {
            if (($entry['backup'] ?? '') === $backupName) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed) {
            return null;
        }
        $file = $this->historyDirectory() . DIRECTORY_SEPARATOR . $backupName;
        if (!is_file($file) || !is_readable($file)) {
            return null;
        }
        $content = file_get_contents($file);
        if ($content === false) {
            return null;
        }
        $mtime = filemtime($file) ?: 0;
        return [
            'file' => $relativeFile,
            'backup' => $backupName,
            'content' => $content,
            'checksum' => substr(hash('sha256', $content), 0, 12),
            'size' => strlen($content),
            'modified' => $mtime > 0 ? date('d.m.Y H:i:s', $mtime) : 'unbekannt',
        ];
    }

    /**
     * Erstellt einen zeilenweisen Vergleich zwischen Sicherung und aktuellem Stand.
     *
     * @return array{old:list<string>,new:list<string>,rows:list<array{type:string,old:?string,new:?string}>,added:int,removed:int,unchanged:int}|null
     */
    public function compareRevision(string $relativeFile, string $backupName): ?array
    {
        $revision = $this->revision($relativeFile, $backupName);
        $current = $this->document($relativeFile);
        if ($revision === null || $current === null) {
            return null;
        }
        $old = preg_split('~\R~u', $revision['content']) ?: [];
        $new = preg_split('~\R~u', $current['content']) ?: [];
        $rows = $this->lineDiff($old, $new);
        $summary = ['added' => 0, 'removed' => 0, 'unchanged' => 0];
        foreach ($rows as $row) {
            if ($row['type'] === 'add') $summary['added']++;
            elseif ($row['type'] === 'remove') $summary['removed']++;
            else $summary['unchanged']++;
        }
        return ['old' => $old, 'new' => $new, 'rows' => $rows] + $summary;
    }

    /**
     * Stellt eine Sicherung wieder her. Der bisherige aktuelle Stand wird zuvor erneut gesichert.
     *
     * @return array{ok:bool,message:string,backup:?string,checksum:?string}
     */
    public function restoreRevision(string $relativeFile, string $backupName, string $expectedChecksum = ''): array
    {
        $revision = $this->revision($relativeFile, $backupName);
        if ($revision === null) {
            return ['ok' => false, 'message' => 'Die ausgewählte Sicherung ist nicht verfügbar oder nicht freigegeben.', 'backup' => null, 'checksum' => null];
        }
        $result = $this->saveDocument($relativeFile, $revision['content'], $expectedChecksum);
        if (!$result['ok']) {
            return $result;
        }
        $historyDir = $this->historyDirectory();
        $restoreLog = [
            'time' => date(DATE_ATOM),
            'file' => $relativeFile,
            'backup' => $result['backup'],
            'before' => $expectedChecksum,
            'after' => $result['checksum'],
            'bytes' => strlen($revision['content']),
            'action' => 'restore',
            'restored_from' => $backupName,
        ];
        file_put_contents($historyDir . DIRECTORY_SEPARATOR . 'changes.jsonl', json_encode($restoreLog, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
        return ['ok' => true, 'message' => 'Die ausgewählte Dokumentationsversion wurde wiederhergestellt.', 'backup' => $result['backup'], 'checksum' => $result['checksum']];
    }

    private function historyDirectory(): string
    {
        return $this->projectRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'help-doc-history';
    }

    private function validBackupName(string $backupName): bool
    {
        return $backupName !== ''
            && !str_contains($backupName, '..')
            && basename($backupName) === $backupName
            && preg_match('~^[A-Za-z0-9._-]+$~', $backupName) === 1;
    }

    /** @param list<string> $old @param list<string> $new
     *  @return list<array{type:string,old:?string,new:?string}>
     */
    private function lineDiff(array $old, array $new): array
    {
        $n = count($old); $m = count($new);
        if ($n * $m > 1_000_000) {
            $rows = [];
            foreach ($old as $line) $rows[] = ['type' => 'remove', 'old' => $line, 'new' => null];
            foreach ($new as $line) $rows[] = ['type' => 'add', 'old' => null, 'new' => $line];
            return $rows;
        }
        $dp = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $dp[$i][$j] = $old[$i] === $new[$j]
                    ? $dp[$i + 1][$j + 1] + 1
                    : max($dp[$i + 1][$j], $dp[$i][$j + 1]);
            }
        }
        $rows = []; $i = 0; $j = 0;
        while ($i < $n && $j < $m) {
            if ($old[$i] === $new[$j]) {
                $rows[] = ['type' => 'same', 'old' => $old[$i], 'new' => $new[$j]]; $i++; $j++;
            } elseif ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) {
                $rows[] = ['type' => 'remove', 'old' => $old[$i], 'new' => null]; $i++;
            } else {
                $rows[] = ['type' => 'add', 'old' => null, 'new' => $new[$j]]; $j++;
            }
        }
        while ($i < $n) { $rows[] = ['type' => 'remove', 'old' => $old[$i++], 'new' => null]; }
        while ($j < $m) { $rows[] = ['type' => 'add', 'old' => null, 'new' => $new[$j++]]; }
        return $rows;
    }


    /** @return array{status:string,label:string,updated:string,note:string,checksum:string} */
    public function workflow(string $relativeFile): array
    {
        $all = $this->workflowData();
        $item = $all[$relativeFile] ?? [];
        $status = (string)($item['status'] ?? 'draft');
        $labels = ['draft' => 'Entwurf', 'review' => 'in Prüfung', 'approved' => 'freigegeben', 'published' => 'veröffentlicht'];
        return [
            'status' => array_key_exists($status, $labels) ? $status : 'draft',
            'label' => $labels[$status] ?? 'Entwurf',
            'updated' => (string)($item['updated'] ?? 'noch nicht gesetzt'),
            'note' => (string)($item['note'] ?? ''),
            'checksum' => (string)($item['checksum'] ?? ''),
        ];
    }

    /** @return array{ok:bool,message:string} */
    public function setWorkflow(string $relativeFile, string $status, string $note = ''): array
    {
        $relativeFile = ltrim(str_replace('\\', '/', $relativeFile), '/');
        if ($relativeFile === '' || str_contains($relativeFile, '..') || !preg_match('~^(?:TUTORIAL_|PHASE_|docs/)~', $relativeFile)) {
            return ['ok' => false, 'message' => 'Dokument nicht gefunden oder nicht freigegeben.'];
        }
        $absoluteFile = $this->projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeFile);
        if (!is_file($absoluteFile) || !is_readable($absoluteFile) || strtolower(pathinfo($absoluteFile, PATHINFO_EXTENSION)) !== 'md') {
            return ['ok' => false, 'message' => 'Dokument nicht gefunden oder nicht freigegeben.'];
        }
        $documentChecksum = substr(hash_file('sha256', $absoluteFile) ?: '', 0, 12);
        $allowed = ['draft', 'review', 'approved', 'published'];
        if (!in_array($status, $allowed, true)) {
            return ['ok' => false, 'message' => 'Unzulässiger Workflowstatus.'];
        }
        $all = $this->workflowData();
        $all[$relativeFile] = [
            'status' => $status,
            'updated' => date('d.m.Y H:i'),
            'note' => trim($note),
            'checksum' => $documentChecksum,
        ];
        $file = $this->workflowFile();
        $dir = dirname($file);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'message' => 'Workflow-Verzeichnis konnte nicht angelegt werden.'];
        }
        $json = json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || file_put_contents($file, $json . PHP_EOL, LOCK_EX) === false) {
            return ['ok' => false, 'message' => 'Workflowstatus konnte nicht gespeichert werden.'];
        }
        return ['ok' => true, 'message' => 'Workflowstatus wurde aktualisiert.'];
    }

    /** @return array<string,array<string,string>> */
    private function workflowData(): array
    {
        $file = $this->workflowFile();
        if (!is_file($file) || !is_readable($file)) return [];
        $data = json_decode((string)file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }

    private function workflowFile(): string
    {
        return $this->projectRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'help-doc-workflow.json';
    }

}
