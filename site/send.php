<?php
// Modtager "Ring mig op"-formularen og sender den som e-mail.
//
// Mailen sendes via Microsoft 365 (Microsoft Graph), så den kommer indefra
// organisationen og ikke bliver stoppet af spamfilter eller DMARC.
// Nøglerne ligger i mail-config.php, som deploy-workflowet skriver ud fra
// GitHub-secrets (M365_TENANT_ID, M365_CLIENT_ID, M365_CLIENT_SECRET).
// Findes filen ikke, bruges webhotellets PHP mail() som reserve.
header('Content-Type: application/json; charset=utf-8');

$modtager = 'info@ransel.dk';
$afsender = 'noreply@ransel.dk'; // kun til reserveløsningen med mail()

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('{"ok":false}');
}

// Spam-fælde: feltet er skjult for mennesker
if (!empty($_POST['website'])) {
    exit('{"ok":true}');
}

$navn = trim(strip_tags($_POST['navn'] ?? ''));
$navn = mb_substr(str_replace(["\r", "\n"], ' ', $navn), 0, 100);
$tlf  = mb_substr(preg_replace('/[^0-9+ ]/', '', $_POST['tlf'] ?? ''), 0, 30);

if ($navn === '' || strlen(preg_replace('/\D/', '', $tlf)) < 8) {
    http_response_code(400);
    exit('{"ok":false}');
}

date_default_timezone_set('Europe/Copenhagen');
$emne  = 'Ring mig op: ' . $navn;
$tekst = "Ny henvendelse fra ransel.dk\n\n"
       . "Navn: $navn\n"
       . "Telefon: $tlf\n"
       . "Tidspunkt: " . date('d-m-Y H:i') . "\n";

function http_post(string $url, $body, array $headers): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $svar = curl_exec($ch);
    $kode = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $fejl = curl_error($ch);
    curl_close($ch);
    return [$kode, $svar === false ? $fejl : $svar];
}

function send_via_graph(array $cfg, string $til, string $emne, string $tekst): bool
{
    [$kode, $svar] = http_post(
        'https://login.microsoftonline.com/' . rawurlencode($cfg['tenant']) . '/oauth2/v2.0/token',
        http_build_query([
            'grant_type'    => 'client_credentials',
            'client_id'     => $cfg['client'],
            'client_secret' => $cfg['secret'],
            'scope'         => 'https://graph.microsoft.com/.default',
        ]),
        ['Content-Type: application/x-www-form-urlencoded']
    );
    $token = json_decode((string)$svar, true)['access_token'] ?? '';
    if ($kode !== 200 || $token === '') {
        error_log("send.php: kunne ikke hente token fra Microsoft ($kode): " . substr((string)$svar, 0, 300));
        return false;
    }

    $besked = [
        'message' => [
            'subject'      => $emne,
            'body'         => ['contentType' => 'Text', 'content' => $tekst],
            'toRecipients' => [['emailAddress' => ['address' => $til]]],
        ],
        'saveToSentItems' => false,
    ];
    [$kode, $svar] = http_post(
        'https://graph.microsoft.com/v1.0/users/' . rawurlencode($cfg['sender']) . '/sendMail',
        json_encode($besked, JSON_UNESCAPED_UNICODE),
        ['Authorization: Bearer ' . $token, 'Content-Type: application/json']
    );
    if ($kode !== 202) {
        error_log("send.php: Microsoft Graph afviste mailen ($kode): " . substr((string)$svar, 0, 300));
        return false;
    }
    return true;
}

$cfgFil = __DIR__ . '/mail-config.php';
$cfg = is_file($cfgFil) ? require $cfgFil : null;

if (is_array($cfg) && !empty($cfg['secret'])) {
    $ok = send_via_graph($cfg, $modtager, $emne, $tekst);
} else {
    $headers = "From: Ransel hjemmeside <$afsender>\r\n"
             . "MIME-Version: 1.0\r\n"
             . "Content-Type: text/plain; charset=UTF-8\r\n"
             . "Content-Transfer-Encoding: 8bit";
    $ok = mail($modtager, '=?UTF-8?B?' . base64_encode($emne) . '?=', $tekst, $headers, '-f' . $afsender);
    if (!$ok) {
        error_log('send.php: mail() fejlede for henvendelse fra ' . $navn);
    }
}

http_response_code($ok ? 200 : 500);
echo json_encode(['ok' => $ok]);
