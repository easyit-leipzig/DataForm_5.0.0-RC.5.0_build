<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$currentBuild = (string)($version['version'] ?? '');
$targetFile = $root . '/tests/target_environment/RESULTS.json';
$checks = [];
$add = static function (string $name, string $status, string $detail = '') use (&$checks): void {
    $checks[] = ['name' => $name, 'status' => $status, 'detail' => $detail];
};

$requiredFiles = [
    'INSTALLATION.md', 'UPGRADE.md', 'ROLLBACK.md', 'PRODUCTION_CONFIGURATION.md',
    'XAMPP_TARGET_TEST.md', 'XAMPP_ACCEPTANCE_PROTOCOL.md', '.env.target.example',
    'tests/database_preflight/run.php', 'tests/database_acceptance/run.php',
    'tests/browser_smoke/run.sh', 'tests/target_environment/run.php',
    'tests/database_acceptance/full_run.php', 'tests/database_acceptance_status/run.php',
    'tests/evidence_seal/run.php', 'tests/reproducible_build/run.php',
    'tests/installation_compare/run.php',
    'tests/build_metadata/run.php',
    'tests/configuration_consistency/run.php',
    'tests/release_inventory/run.php',
    'tests/release_notes_consistency/run.php',
    'tests/result_freshness/run.php',
    'tests/package_manifest_validation/run.php',
    'tests/active_documentation_index/run.php',
    'tests/active_documentation_integrity/run.php',
    'tests/build_provenance/run.php',
    'tests/distribution_hygiene/run.php',
    'tests/environment_template_safety/run.php',
    'tests/web_exposure_safety/run.php',
    'tests/http_security_headers/run.php',
    'tests/session_cookie_policy/run.php',
    'tests/session_integrity_policy/run.php',
    'tests/session_network_binding/run.php',
    'tests/error_disclosure_policy/run.php',
    'tests/request_security_policy/run.php',
    'tests/content_encoding_policy/run.php',
    'tests/content_type_policy/run.php',
    'tests/host_header_policy/run.php',
    'tests/trusted_host_resolver/run.php',
    'tests/cors_policy/run.php',
    'tests/search_engine_policy/run.php',
    'tests/request_path_policy/run.php',
    'tests/request_query_policy/run.php',
    'tests/request_header_policy/run.php',
    'tests/request_framing_policy/run.php',
    'tests/method_override_policy/run.php',
    'tests/via_header_policy/run.php',
    'tests/forwarded_header_policy/run.php',
    'tests/proxy_header_policy/run.php',
    'tests/cookie_header_policy/run.php',
    'tests/origin_referer_policy/run.php',
    'tests/request_protocol_policy/run.php',
    'tests/client_address_resolver/run.php',
    'tests/expect_header_policy/run.php',
    'tests/trailer_header_policy/run.php',
    'tests/connection_header_policy/run.php',
    'tests/content_digest_policy/run.php',
    'tests/conditional_request_policy/run.php',
    'tests/transaction_manager/run.php',
    'tests/database_query_policy/run.php',
    'tests/database_schema_policy/run.php',
    'tests/database_migration_policy/run.php',
];
foreach ($requiredFiles as $file) {
    $add("Datei vorhanden: {$file}", is_file($root . '/' . $file) ? 'PASS' : 'FAIL');
}

if (!is_file($targetFile)) {
    $add('Zielumgebungsprotokoll vorhanden', 'BLOCKED', 'tests/target_environment/RESULTS.json fehlt.');
} else {
    $raw = file_get_contents($targetFile);
    $result = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($result)) {
        $add('Zielumgebungsprotokoll lesbar', 'FAIL', 'Ungültiges JSON.');
    } else {
        $add('Zielumgebungsprotokoll lesbar', 'PASS');
        foreach (($result['steps'] ?? []) as $step) {
            $status = (string)($step['status'] ?? 'FAIL');
            $name = (string)($step['name'] ?? 'Unbekannter Prüfschritt');
            $detail = trim((string)($step['output'] ?? ''));
            $add($name, $status, $detail);
        }
    }
}















$databaseMigrationFile = $root . '/tests/database_migration_policy/RESULTS.json';
if (!is_file($databaseMigrationFile)) {
    $add('Database-Migration-Policy', 'BLOCKED', 'tests/database_migration_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($databaseMigrationFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['database_migration_policy_valid'] ?? false) === true;
    $add('Database-Migration-Policy', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$queryPolicyFile = $root . '/tests/database_query_policy/RESULTS.json';
if (!is_file($queryPolicyFile)) {
    $add('Database-Query-Policy', 'BLOCKED', 'tests/database_query_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($queryPolicyFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['database_query_policy_valid'] ?? false) === true;
    $add('Database-Query-Policy', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$acceptCharsetFile = $root . '/tests/accept_charset_policy/RESULTS.json';
if (!is_file($acceptCharsetFile)) {
    $add('Accept-Charset-Richtlinie', 'BLOCKED', 'tests/accept_charset_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($acceptCharsetFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['accept_charset_policy_valid'] ?? false) === true;
    $add('Accept-Charset-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$contentDigestFile = $root . '/tests/content_digest_policy/RESULTS.json';
if (!is_file($contentDigestFile)) {
    $add('Content-Digest-Richtlinie', 'BLOCKED', 'tests/content_digest_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($contentDigestFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['content_digest_policy_valid'] ?? false) === true;
    $add('Content-Digest-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$conditionalRequestFile = $root . '/tests/conditional_request_policy/RESULTS.json';
if (!is_file($conditionalRequestFile)) {
    $add('Conditional-Request-Richtlinie', 'BLOCKED', 'tests/conditional_request_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($conditionalRequestFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['conditional_request_policy_valid'] ?? false) === true;
    $add('Conditional-Request-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$connectionHeaderFile = $root . '/tests/connection_header_policy/RESULTS.json';
if (!is_file($connectionHeaderFile)) {
    $add('Connection-Header-Richtlinie', 'BLOCKED', 'tests/connection_header_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($connectionHeaderFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['connection_header_policy_valid'] ?? false) === true;
    $add('Connection-Header-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$trailerHeaderFile = $root . '/tests/trailer_header_policy/RESULTS.json';
if (!is_file($trailerHeaderFile)) {
    $add('Trailer-Header-Richtlinie', 'BLOCKED', 'tests/trailer_header_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($trailerHeaderFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['trailer_header_policy_valid'] ?? false) === true;
    $add('Trailer-Header-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}


$rangeHeaderFile = $root . '/tests/range_header_policy/RESULTS.json';
if (!is_file($rangeHeaderFile)) {
    $add('Range-Header-Richtlinie', 'BLOCKED', 'tests/range_header_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($rangeHeaderFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['range_header_policy_valid'] ?? false) === true;
    $add('Range-Header-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$expectHeaderFile = $root . '/tests/expect_header_policy/RESULTS.json';
if (!is_file($expectHeaderFile)) {
    $add('Expect-Header-Richtlinie', 'BLOCKED', 'tests/expect_header_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($expectHeaderFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['expect_header_policy_valid'] ?? false) === true;
    $add('Expect-Header-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$clientAddressFile = $root . '/tests/client_address_resolver/RESULTS.json';
if (!is_file($clientAddressFile)) {
    $add('Client-Address-Resolver', 'BLOCKED', 'tests/client_address_resolver/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($clientAddressFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['client_address_resolver_valid'] ?? false) === true;
    $add('Client-Address-Resolver', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$requestProtocolFile = $root . '/tests/request_protocol_policy/RESULTS.json';
if (!is_file($requestProtocolFile)) {
    $add('HTTP-Protokoll-/Request-Target-Richtlinie', 'BLOCKED', 'tests/request_protocol_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($requestProtocolFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['request_protocol_policy_valid'] ?? false) === true;
    $add('HTTP-Protokoll-/Request-Target-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$originRefererFile = $root . '/tests/origin_referer_policy/RESULTS.json';
if (!is_file($originRefererFile)) {
    $add('Origin-/Referer-Richtlinie', 'BLOCKED', 'tests/origin_referer_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($originRefererFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['origin_referer_policy_valid'] ?? false) === true;
    $add('Origin-/Referer-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$requestFramingFile = $root . '/tests/request_framing_policy/RESULTS.json';
if (!is_file($requestFramingFile)) {
    $add('Request-Framing-Richtlinie', 'BLOCKED', 'tests/request_framing_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($requestFramingFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['request_framing_policy_valid'] ?? false) === true;
    $add('Request-Framing-Richtlinie', $ok ? 'PASS' : 'FAIL', $ok ? 'gültig' : 'ungültig oder falscher Build');
}


$viaHeaderFile = $root . '/tests/via_header_policy/RESULTS.json';
if (!is_file($viaHeaderFile)) {
    $add('Via-Header-Richtlinie', 'BLOCKED', 'tests/via_header_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($viaHeaderFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['via_header_policy_valid'] ?? false) === true;
    $add('Via-Header-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$forwardedHeaderFile = $root . '/tests/forwarded_header_policy/RESULTS.json';
if (!is_file($forwardedHeaderFile)) {
    $add('Forwarded-Header-Richtlinie', 'BLOCKED', 'tests/forwarded_header_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($forwardedHeaderFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['forwarded_header_policy_valid'] ?? false) === true;
    $add('Forwarded-Header-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$proxyHeaderFile = $root . '/tests/proxy_header_policy/RESULTS.json';
if (!is_file($proxyHeaderFile)) {
    $add('Proxy-Header-Richtlinie', 'BLOCKED', 'tests/proxy_header_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($proxyHeaderFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['proxy_header_policy_valid'] ?? false) === true;
    $add('Proxy-Header-Richtlinie', $ok ? 'PASS' : 'FAIL', $ok ? 'Proxy-Header sicher validiert.' : 'Proxy-Header-Prüfung fehlgeschlagen.');
}

$methodOverrideFile = $root . '/tests/method_override_policy/RESULTS.json';
if (!is_file($methodOverrideFile)) {
    $add('HTTP-Methodenüberschreibungs-Richtlinie', 'BLOCKED', 'tests/method_override_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($methodOverrideFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['method_override_policy_valid'] ?? false) === true;
    $add('HTTP-Methodenüberschreibungs-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}


$authorizationHeaderFile = $root . '/tests/authorization_header_policy/RESULTS.json';
if (!is_file($authorizationHeaderFile)) {
    $add('Authorization-Header-Richtlinie', 'BLOCKED', 'tests/authorization_header_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($authorizationHeaderFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['authorization_header_policy_valid'] ?? false) === true;
    $add('Authorization-Header-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$cookieHeaderFile = $root . '/tests/cookie_header_policy/RESULTS.json';
if (!is_file($cookieHeaderFile)) {
    $add('Cookie-Header-Richtlinie', 'BLOCKED', 'tests/cookie_header_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($cookieHeaderFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['cookie_header_policy_valid'] ?? false) === true;
    $add('Cookie-Header-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$requestHeaderFile = $root . '/tests/request_header_policy/RESULTS.json';
if (!is_file($requestHeaderFile)) {
    $add('Request-Header-Richtlinie', 'BLOCKED', 'tests/request_header_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($requestHeaderFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['request_header_policy_valid'] ?? false) === true;
    $add('Request-Header-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$requestQueryFile = $root . '/tests/request_query_policy/RESULTS.json';
if (!is_file($requestQueryFile)) {
    $add('Request-Query-Richtlinie', 'BLOCKED', 'tests/request_query_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($requestQueryFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['request_query_policy_valid'] ?? false) === true;
    $add('Request-Query-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$requestPathFile = $root . '/tests/request_path_policy/RESULTS.json';
if (!is_file($requestPathFile)) {
    $add('Request-Path-Richtlinie', 'BLOCKED', 'tests/request_path_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($requestPathFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['request_path_policy_valid'] ?? false) === true;
    $add('Request-Path-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$searchPolicyFile = $root . '/tests/search_engine_policy/RESULTS.json';
if (!is_file($searchPolicyFile)) {
    $add('Suchmaschinenrichtlinie', 'BLOCKED', 'tests/search_engine_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($searchPolicyFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['search_engine_policy_valid'] ?? false) === true;
    $add('Suchmaschinenrichtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}


$corsFile = $root . '/tests/cors_policy/RESULTS.json';
if (!is_file($corsFile)) {
    $add('CORS-Richtlinie', 'BLOCKED', 'tests/cors_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($corsFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['cors_policy_valid'] ?? false) === true;
    $add('CORS-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$trustedHostResolverFile = $root . '/tests/trusted_host_resolver/RESULTS.json';
if (!is_file($trustedHostResolverFile)) {
    $add('Trusted-Host-Resolver', 'BLOCKED', 'tests/trusted_host_resolver/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($trustedHostResolverFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['trusted_host_resolver_valid'] ?? false) === true;
    $add('Trusted-Host-Resolver', $ok ? 'PASS' : 'FAIL', $ok ? 'Resolver ist gültig.' : 'Resolver-Prüfung fehlgeschlagen oder gehört zu anderem Build.');
}

$hostPolicyFile = $root . '/tests/host_header_policy/RESULTS.json';
if (!is_file($hostPolicyFile)) {
    $add('Host-Header-Richtlinie', 'BLOCKED', 'tests/host_header_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($hostPolicyFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['host_header_policy_valid'] ?? false) === true;
    $add('Host-Header-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}


$contentTypeFile = $root . '/tests/content_type_policy/RESULTS.json';
if (!is_file($contentTypeFile)) {
    $add('Content-Type-Richtlinie', 'BLOCKED', 'tests/content_type_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($contentTypeFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['content_type_policy_valid'] ?? false) === true;
    $add('Content-Type-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$requestPolicyFile = $root . '/tests/request_security_policy/RESULTS.json';
if (!is_file($requestPolicyFile)) {
    $add('HTTP-Anfragesicherheitsrichtlinie', 'BLOCKED', 'tests/request_security_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($requestPolicyFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['request_security_valid'] ?? false) === true;
    $add('HTTP-Anfragesicherheitsrichtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}

$errorPolicyFile = $root . '/tests/error_disclosure_policy/RESULTS.json';
if (!is_file($errorPolicyFile)) {
    $add('Fehleroffenlegungsrichtlinie', 'BLOCKED', 'tests/error_disclosure_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($errorPolicyFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['policy_ready'] ?? false) === true;
    $add('Fehleroffenlegungsrichtlinie', $ok ? 'PASS' : 'FAIL', $ok ? 'Produktive Fehlerausgabe und Log-Redaktion geprüft.' : 'Richtlinie nicht bestätigt.');
}

$sealFile = $root . '/tests/evidence_seal/RESULTS.json';
if (!is_file($sealFile)) {
    $add('Nachweissiegel vorhanden', 'BLOCKED', 'tests/evidence_seal/RESULTS.json fehlt.');
} else {
    $sealRaw = file_get_contents($sealFile);
    $sealData = is_string($sealRaw) ? json_decode($sealRaw, true) : null;
    if (!is_array($sealData)) {
        $add('Nachweissiegel lesbar', 'FAIL', 'Ungültiges JSON.');
    } else {
        $sealBuild = (string)($sealData['build'] ?? '');
        $sealValue = (string)($sealData['evidence_seal'] ?? '');
        $validSeal = $sealBuild === $currentBuild && preg_match('/^[a-f0-9]{64}$/', $sealValue) === 1;
        $add('Nachweissiegel an Build gebunden', $validSeal ? 'PASS' : 'BLOCKED', $sealValue);
    }
}

$statusFile = $root . '/tests/database_acceptance_status/RESULTS.json';
if (!is_file($statusFile)) {
    $add('Verifizierte Datenbankabnahme', 'BLOCKED', 'tests/database_acceptance_status/RESULTS.json fehlt.');
} else {
    $statusRaw = file_get_contents($statusFile);
    $statusData = is_string($statusRaw) ? json_decode($statusRaw, true) : null;
    if (!is_array($statusData)) {
        $add('Verifizierte Datenbankabnahme', 'FAIL', 'Auswertungsdatei enthält ungültiges JSON.');
    } else {
        $verified = ($statusData['database_acceptance_verified'] ?? false) === true
            && ($statusData['build'] ?? '') === $currentBuild;
        $add('Verifizierte Datenbankabnahme', $verified ? 'PASS' : 'BLOCKED', (string)($statusData['status'] ?? 'unbekannt'));
    }
}




$requestIdFile = $root . '/tests/request_id_policy/RESULTS.json';
if (!is_file($requestIdFile)) {
    $add('Request-ID-Richtlinie', 'BLOCKED', 'tests/request_id_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($requestIdFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['request_id_policy_valid'] ?? false) === true;
    $add('Request-ID-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$browserIsolationFile = $root . '/tests/browser_isolation_policy/RESULTS.json';
if (!is_file($browserIsolationFile)) {
    $add('Browser-Isolationsrichtlinie', 'BLOCKED', 'tests/browser_isolation_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($browserIsolationFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['browser_isolation_valid'] ?? false) === true;
    $add('Browser-Isolationsrichtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}


$acceptFile = $root . '/tests/accept_header_policy/RESULTS.json';
if (!is_file($acceptFile)) {
    $add('Accept-Header-Richtlinie', 'BLOCKED', 'tests/accept_header_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($acceptFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['accept_header_policy_valid'] ?? false) === true;
    $add('Accept-Header-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$fetchMetadataFile = $root . '/tests/fetch_metadata_policy/RESULTS.json';
if (!is_file($fetchMetadataFile)) {
    $add('Fetch-Metadata-Richtlinie', 'BLOCKED', 'tests/fetch_metadata_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($fetchMetadataFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['fetch_metadata_policy_valid'] ?? false) === true;
    $add('Fetch-Metadata-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$reproFile = $root . '/tests/reproducible_build/RESULTS.json';
if (!is_file($reproFile)) {
    $add('Reproduzierbarkeitsprüfung', 'BLOCKED', 'tests/reproducible_build/RESULTS.json fehlt.');
} else {
    $reproRaw = file_get_contents($reproFile);
    $reproData = is_string($reproRaw) ? json_decode($reproRaw, true) : null;
    $reproOk = is_array($reproData)
        && ($reproData['build'] ?? '') === $currentBuild
        && ($reproData['reproducible_build_ready'] ?? false) === true
        && preg_match('/^[a-f0-9]{64}$/', (string)($reproData['inventory_sha256'] ?? '')) === 1;
    $add('Reproduzierbarkeitsprüfung', $reproOk ? 'PASS' : 'FAIL', (string)($reproData['inventory_sha256'] ?? 'ungültig'));
}




$logSafetyFile = $root . '/tests/log_safety_policy/RESULTS.json';
if (!is_file($logSafetyFile)) {
    $add('Log-Sicherheitsrichtlinie', 'BLOCKED', 'tests/log_safety_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($logSafetyFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['log_safety_valid'] ?? false) === true;
    $add('Log-Sicherheitsrichtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}

$configConsistencyFile = $root . '/tests/configuration_consistency/RESULTS.json';
if (!is_file($configConsistencyFile)) {
    $add('Konfiguration konsistent', 'BLOCKED', 'tests/configuration_consistency/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($configConsistencyFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['configuration_consistent'] ?? false) === true;
    $add('Konfiguration konsistent', $ok ? 'PASS' : 'FAIL', $ok ? 'Aktive Build- und Konfigurationsmetadaten stimmen überein.' : 'Konfigurationskonsistenz nicht bestätigt.');
}

$metadataFile = $root . '/tests/build_metadata/RESULTS.json';
if (!is_file($metadataFile)) {
    $add('Build-Metadaten konsistent', 'BLOCKED', 'tests/build_metadata/RESULTS.json fehlt.');
} else {
    $metadataRaw = file_get_contents($metadataFile);
    $metadataData = is_string($metadataRaw) ? json_decode($metadataRaw, true) : null;
    $metadataOk = is_array($metadataData)
        && ($metadataData['build'] ?? '') === $currentBuild
        && ($metadataData['metadata_consistent'] ?? false) === true;
    $add('Build-Metadaten konsistent', $metadataOk ? 'PASS' : 'FAIL', is_array($metadataData) ? (string)($metadataData['status'] ?? 'unbekannt') : 'ungültig');
}




$notesFile = $root . '/tests/release_notes_consistency/RESULTS.json';
if (!is_file($notesFile)) {
    $add('Release-Notes konsistent', 'BLOCKED', 'tests/release_notes_consistency/RESULTS.json fehlt.');
} else {
    $notesRaw = file_get_contents($notesFile);
    $notesData = is_string($notesRaw) ? json_decode($notesRaw, true) : null;
    $notesOk = is_array($notesData)
        && ($notesData['build'] ?? '') === $currentBuild
        && ($notesData['release_notes_consistent'] ?? false) === true;
    $add('Release-Notes konsistent', $notesOk ? 'PASS' : 'FAIL', is_array($notesData) ? (string)($notesData['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}

$freshFile = $root . '/tests/result_freshness/RESULTS.json';
if (!is_file($freshFile)) {
    $add('Prüfergebnisse aktuell', 'BLOCKED', 'tests/result_freshness/RESULTS.json fehlt.');
} else {
    $freshRaw = file_get_contents($freshFile);
    $freshData = is_string($freshRaw) ? json_decode($freshRaw, true) : null;
    $freshOk = is_array($freshData)
        && ($freshData['build'] ?? '') === $currentBuild
        && ($freshData['result_freshness_valid'] ?? false) === true;
    $add('Prüfergebnisse aktuell', $freshOk ? 'PASS' : 'FAIL', is_array($freshData) ? (string)($freshData['passed'] ?? 0) . ' aktuell' : 'ungültig');
}

$inventoryFile = $root . '/tests/release_inventory/RESULTS.json';
if (!is_file($inventoryFile)) {
    $add('Release-Inventar vollständig', 'BLOCKED', 'tests/release_inventory/RESULTS.json fehlt.');
} else {
    $inventoryRaw = file_get_contents($inventoryFile);
    $inventoryData = is_string($inventoryRaw) ? json_decode($inventoryRaw, true) : null;
    $inventoryOk = is_array($inventoryData)
        && ($inventoryData['build'] ?? '') === $currentBuild
        && ($inventoryData['inventory_complete'] ?? false) === true
        && preg_match('/^[a-f0-9]{64}$/', (string)($inventoryData['inventory_sha256'] ?? '')) === 1;
    $add('Release-Inventar vollständig', $inventoryOk ? 'PASS' : 'FAIL', is_array($inventoryData) ? (string)($inventoryData['inventory_sha256'] ?? '') : 'ungültig');
}

$artifactFile = $root . '/tests/distribution_artifact/RESULTS.json';
if (!is_file($artifactFile)) {
    $add('Distributionsartefakt vorbereitet', 'BLOCKED', 'tests/distribution_artifact/RESULTS.json fehlt.');
} else {
    $artifactRaw = file_get_contents($artifactFile);
    $artifactData = is_string($artifactRaw) ? json_decode($artifactRaw, true) : null;
    $artifactOk = is_array($artifactData)
        && ($artifactData['version'] ?? '') === $currentBuild
        && ($artifactData['artifact_ready'] ?? false) === true;
    $add('Distributionsartefakt vorbereitet', $artifactOk ? 'PASS' : 'FAIL', is_array($artifactData) ? (string)($artifactData['expected_package_directory'] ?? '') : 'ungültig');
}

$compareFile = $root . '/tests/installation_compare/RESULTS.json';
if (!is_file($compareFile)) {
    $add('Installationsvergleich', 'BLOCKED', 'tests/installation_compare/RESULTS.json fehlt.');
} else {
    $compareRaw = file_get_contents($compareFile);
    $compareData = is_string($compareRaw) ? json_decode($compareRaw, true) : null;
    $compareOk = is_array($compareData)
        && ($compareData['build'] ?? '') === $currentBuild
        && ($compareData['installation_compare_complete'] ?? false) === true;
    $compareStatus = is_array($compareData) ? (string)($compareData['status'] ?? 'unbekannt') : 'ungültig';
    $add('Installationsvergleich', $compareOk ? 'PASS' : 'BLOCKED', $compareStatus);
}


$activeDocsFile = $root . '/tests/active_documentation_index/RESULTS.json';
if (!is_file($activeDocsFile)) {
    $add('Aktiver Dokumentationsindex', 'BLOCKED', 'tests/active_documentation_index/RESULTS.json fehlt.');
} else {
    $activeDocsRaw = file_get_contents($activeDocsFile);
    $activeDocsData = is_string($activeDocsRaw) ? json_decode($activeDocsRaw, true) : null;
    $activeDocsOk = is_array($activeDocsData)
        && ($activeDocsData['build'] ?? '') === $currentBuild
        && ($activeDocsData['active_documentation_consistent'] ?? false) === true;
    $add('Aktiver Dokumentationsindex', $activeDocsOk ? 'PASS' : 'FAIL', is_array($activeDocsData) ? (string)($activeDocsData['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}


$activeDocsIntegrityFile = $root . '/tests/active_documentation_integrity/RESULTS.json';
if (!is_file($activeDocsIntegrityFile)) {
    $add('Integrität aktiver Dokumente', 'BLOCKED', 'tests/active_documentation_integrity/RESULTS.json fehlt.');
} else {
    $activeDocsIntegrityRaw = file_get_contents($activeDocsIntegrityFile);
    $activeDocsIntegrityData = is_string($activeDocsIntegrityRaw) ? json_decode($activeDocsIntegrityRaw, true) : null;
    $activeDocsIntegrityOk = is_array($activeDocsIntegrityData)
        && ($activeDocsIntegrityData['build'] ?? '') === $currentBuild
        && ($activeDocsIntegrityData['active_documentation_integrity_valid'] ?? false) === true;
    $add('Integrität aktiver Dokumente', $activeDocsIntegrityOk ? 'PASS' : 'FAIL', is_array($activeDocsIntegrityData) ? (string)($activeDocsIntegrityData['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}


$provenanceFile = $root . '/tests/build_provenance/RESULTS.json';
if (!is_file($provenanceFile)) {
    $add('Build-Provenienz gültig', 'BLOCKED', 'tests/build_provenance/RESULTS.json fehlt.');
} else {
    $raw = file_get_contents($provenanceFile);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['provenance_valid'] ?? false) === true;
    $add('Build-Provenienz gültig', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}



$envSafetyFile = $root . '/tests/environment_template_safety/RESULTS.json';
if (!is_file($envSafetyFile)) {
    $add('Umgebungsvorlagen sicher', 'BLOCKED', 'tests/environment_template_safety/RESULTS.json fehlt.');
} else {
    $raw = file_get_contents($envSafetyFile);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['environment_templates_safe'] ?? false) === true;
    $add('Umgebungsvorlagen sicher', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}


$httpsPolicyFile = $root . '/tests/https_deployment_policy/RESULTS.json';
if (!is_file($httpsPolicyFile)) {
    $add('HTTPS-Bereitstellungsrichtlinie', 'BLOCKED', 'tests/https_deployment_policy/RESULTS.json fehlt.');
} else {
    $raw = file_get_contents($httpsPolicyFile);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $ok = is_array($data)
        && ($data['build'] ?? '') === $currentBuild
        && ($data['https_deployment_policy_valid'] ?? false) === true
        && (int)($data['failed'] ?? 1) === 0;
    $add('HTTPS-Bereitstellungsrichtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}

$sessionPolicyFile = $root . '/tests/session_cookie_policy/RESULTS.json';
if (!is_file($sessionPolicyFile)) {
    $add('Session-Cookie-Richtlinie', 'BLOCKED', 'tests/session_cookie_policy/RESULTS.json fehlt.');
} else {
    $raw = file_get_contents($sessionPolicyFile);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $ok = is_array($data)
        && ($data['build'] ?? '') === $currentBuild
        && ($data['session_cookie_policy_valid'] ?? false) === true
        && (int)($data['failed'] ?? 1) === 0;
    $add('Session-Cookie-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}

$hygieneFile = $root . '/tests/distribution_hygiene/RESULTS.json';
if (!is_file($hygieneFile)) {
    $add('Distributionshygiene', 'BLOCKED', 'tests/distribution_hygiene/RESULTS.json fehlt.');
} else {
    $raw = file_get_contents($hygieneFile);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $ok = is_array($data)
        && ($data['build'] ?? '') === $currentBuild
        && ($data['distribution_hygiene_valid'] ?? false) === true
        && (int)($data['failed'] ?? 1) === 0;
    $add('Distributionshygiene', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['scanned_files'] ?? 0) . ' Dateien geprüft' : 'ungültig');
}

$treeSafetyFile = $root . '/tests/source_tree_safety/RESULTS.json';
if (!is_file($treeSafetyFile)) {
    $add('Quellbaum strukturell sicher', 'BLOCKED', 'tests/source_tree_safety/RESULTS.json fehlt.');
} else {
    $raw = file_get_contents($treeSafetyFile);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $ok = is_array($data)
        && ($data['build'] ?? '') === $currentBuild
        && ($data['source_tree_safe'] ?? false) === true
        && (int)($data['failed'] ?? 1) === 0;
    $add('Quellbaum strukturell sicher', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['files'] ?? 0) . ' Dateien geprüft' : 'ungültig');
}

$webExposureFile = $root . '/tests/web_exposure_safety/RESULTS.json';
if (!is_file($webExposureFile)) {
    $add('Web-Exposition sicher', 'BLOCKED', 'tests/web_exposure_safety/RESULTS.json fehlt.');
} else {
    $raw = file_get_contents($webExposureFile);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['web_exposure_safe'] ?? false) === true;
    $add('Web-Exposition sicher', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}


$headersFile = $root . '/tests/http_security_headers/RESULTS.json';
if (!is_file($headersFile)) {
    $add('HTTP-Sicherheitsheader', 'BLOCKED', 'tests/http_security_headers/RESULTS.json fehlt.');
} else {
    $raw = file_get_contents($headersFile);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['http_security_headers_valid'] ?? false) === true;
    $add('HTTP-Sicherheitsheader', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}

$manifestValidationFile = $root . '/tests/package_manifest_validation/RESULTS.json';
if (!is_file($manifestValidationFile)) {
    $add('Paketmanifest gültig', 'BLOCKED', 'tests/package_manifest_validation/RESULTS.json fehlt.');
} else {
    $manifestValidationRaw = file_get_contents($manifestValidationFile);
    $manifestValidationData = is_string($manifestValidationRaw) ? json_decode($manifestValidationRaw, true) : null;
    $manifestValidationOk = is_array($manifestValidationData)
        && ($manifestValidationData['build'] ?? '') === $currentBuild
        && ($manifestValidationData['manifest_valid'] ?? false) === true;
    $add('Paketmanifest gültig', $manifestValidationOk ? 'PASS' : 'FAIL', is_array($manifestValidationData) ? (string)($manifestValidationData['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}


$responseCacheFile = $root . '/tests/response_cache_policy/RESULTS.json';
if (!is_file($responseCacheFile)) {
    $add('Response-Cache-Richtlinie', 'BLOCKED', 'tests/response_cache_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($responseCacheFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['response_cache_policy_valid'] ?? false) === true;
    $add('Response-Cache-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}


$acceptEncodingFile = $root . '/tests/accept_encoding_policy/RESULTS.json';
if (!is_file($acceptEncodingFile)) {
    $add('Accept-Encoding-Richtlinie', 'BLOCKED', 'tests/accept_encoding_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($acceptEncodingFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['accept_encoding_policy_valid'] ?? false) === true;
    $add('Accept-Encoding-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$acceptLanguageFile = $root . '/tests/accept_language_policy/RESULTS.json';
if (!is_file($acceptLanguageFile)) {
    $add('Accept-Language-Richtlinie', 'BLOCKED', 'tests/accept_language_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($acceptLanguageFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['accept_language_policy_valid'] ?? false) === true;
    $add('Accept-Language-Richtlinie', $ok ? 'PASS' : 'FAIL', $ok ? 'Headerprüfung bestanden.' : 'Headerprüfung ungültig oder falscher Build.');
}


$databaseConnectionPolicyFile = $root . '/tests/database_connection_policy/RESULTS.json';
if (!is_file($databaseConnectionPolicyFile)) {
    $add('Datenbankverbindungs-Richtlinie', 'BLOCKED', 'tests/database_connection_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($databaseConnectionPolicyFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['database_connection_policy_valid'] ?? false) === true;
    $add('Datenbankverbindungs-Richtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}


$databaseParameterFile = $root . '/tests/database_parameter_policy/RESULTS.json';
if (!is_file($databaseParameterFile)) {
    $add('Database-Parameter-Policy', 'BLOCKED', 'tests/database_parameter_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($databaseParameterFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['database_parameter_policy_valid'] ?? false) === true;
    $add('Database-Parameter-Policy', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}


$databaseResultFile = $root . '/tests/database_result_policy/RESULTS.json';
if (!is_file($databaseResultFile)) {
    $add('Database-Result-Policy', 'BLOCKED', 'tests/database_result_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($databaseResultFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['database_result_policy_valid'] ?? false) === true;
    $add('Database-Result-Policy', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$passed = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'PASS'));


$sessionNetworkFile = $root . '/tests/session_network_binding/RESULTS.json';
if (!is_file($sessionNetworkFile)) {
    $add('Session-Netzwerkbindung', 'BLOCKED', 'tests/session_network_binding/RESULTS.json fehlt.');
} else {
    $raw = file_get_contents($sessionNetworkFile);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $ok = is_array($data)
        && ($data['build'] ?? '') === $currentBuild
        && ($data['session_network_binding_valid'] ?? false) === true;
    $add('Session-Netzwerkbindung', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}

$sessionIntegrityFile = $root . '/tests/session_integrity_policy/RESULTS.json';
if (!is_file($sessionIntegrityFile)) {
    $add('Session-Integritätsrichtlinie', 'BLOCKED', 'tests/session_integrity_policy/RESULTS.json fehlt.');
} else {
    $raw = file_get_contents($sessionIntegrityFile);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $ok = is_array($data)
        && ($data['build'] ?? '') === $currentBuild
        && ($data['session_integrity_policy_valid'] ?? false) === true;
    $add('Session-Integritätsrichtlinie', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . ' Prüfungen bestanden' : 'ungültig');
}


$transactionManagerFile = $root . '/tests/transaction_manager/RESULTS.json';
if (!is_file($transactionManagerFile)) {
    $add('TransactionManager', 'BLOCKED', 'tests/transaction_manager/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($transactionManagerFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['transaction_manager_valid'] ?? false) === true;
    $add('TransactionManager', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$databaseIdentifierFile = $root . '/tests/database_identifier_policy/RESULTS.json';
if (!is_file($databaseIdentifierFile)) {
    $add('Database-Identifier-Policy', 'BLOCKED', 'tests/database_identifier_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string) file_get_contents($databaseIdentifierFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['database_identifier_policy_valid'] ?? false) === true;
    $add('Database-Identifier-Policy', $ok ? 'PASS' : 'FAIL', $ok ? 'Datenbankbezeichner sind validiert.' : 'Datenbankbezeichnerprüfung nicht bestanden.');
}

$databasePaginationFile = $root . '/tests/database_pagination_policy/RESULTS.json';
if (!is_file($databasePaginationFile)) {
    $add('Database-Pagination-Policy', 'BLOCKED', 'tests/database_pagination_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($databasePaginationFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['database_pagination_policy_valid'] ?? false) === true;
    $add('Database-Pagination-Policy', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}


$databaseSchemaFile = $root . '/tests/database_schema_policy/RESULTS.json';
if (!is_file($databaseSchemaFile)) {
    $add('Database-Schema-Policy', 'BLOCKED', 'tests/database_schema_policy/RESULTS.json fehlt.');
} else {
    $data = json_decode((string)file_get_contents($databaseSchemaFile), true);
    $ok = is_array($data) && ($data['build'] ?? '') === $currentBuild && ($data['database_schema_policy_valid'] ?? false) === true;
    $add('Database-Schema-Policy', $ok ? 'PASS' : 'FAIL', is_array($data) ? (string)($data['passed'] ?? 0) . '/' . (string)($data['total'] ?? 0) : 'ungültig');
}

$failed = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'FAIL'));
$blocked = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'BLOCKED'));
$complete = $failed === 0 && $blocked === 0;
$passed = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'PASS'));

$out = [
    'executed_at' => date(DATE_ATOM),
    'build' => $currentBuild,
    'work_complete' => $complete,
    'passed' => $passed,
    'failed' => $failed,
    'blocked' => $blocked,
    'checks' => $checks,
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$md = "# WORK-Abschluss-Gate {$currentBuild}\n\n";
$md .= '- WORK abgeschlossen: **' . ($complete ? 'JA' : 'NEIN') . "**\n";
$md .= "- Bestanden: **{$passed}**\n- Fehlgeschlagen: **{$failed}**\n- Blockiert: **{$blocked}**\n\n";
$md .= "| Status | Prüfung | Detail |\n|---|---|---|\n";
foreach ($checks as $check) {
    $detail = str_replace(["\r", "\n", '|'], [' ', ' ', '\\|'], $check['detail']);
    if (strlen($detail) > 240) { $detail = substr($detail, 0, 237) . '...'; }
    $md .= "| {$check['status']} | {$check['name']} | {$detail} |\n";
}
file_put_contents(__DIR__ . '/RESULTS.md', $md);
echo $complete ? "WORK abgeschlossen.\n" : "WORK noch nicht abgeschlossen: {$failed} Fehler, {$blocked} blockiert.\n";
exit($failed > 0 ? 1 : ($blocked > 0 ? 3 : 0));
