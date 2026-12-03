<?php
// Modtager "Ring mig op"-formularen og sender den som e-mail.
header('Content-Type: application/json; charset=utf-8');

$modtager = 'info@ransel.dk';
$afsender = 'noreply@ransel.dk'; // skal være en adresse på jeres eget domæne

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
$emne = '=?UTF-8?B?' . base64_encode('Ring mig op: ' . $navn) . '?=';
$tekst = "Ny henvendelse fra ransel.dk\n\n"
       . "Navn: $navn\n"
       . "Telefon: $tlf\n"
       . "Tidspunkt: " . date('d-m-Y H:i') . "\n";
$headers = "From: Ransel hjemmeside <$afsender>\r\n"
         . "MIME-Version: 1.0\r\n"
         . "Content-Type: text/plain; charset=UTF-8\r\n"
         . "Content-Transfer-Encoding: 8bit";

// -f sætter afsenderen på konvolutten (Return-Path) til vores eget domæne.
// Uden den bruger webhotellet sin egen adresse, og så afviser Microsoft 365
// mailen, fordi ransel.dk har DMARC-politikken p=reject.
$ok = mail($modtager, $emne, $tekst, $headers, '-f' . $afsender);
if (!$ok) {
    error_log('send.php: mail() fejlede for henvendelse fra ' . $navn);
}
http_response_code($ok ? 200 : 500);
echo json_encode(['ok' => $ok]);
