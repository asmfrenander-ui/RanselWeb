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

$emne = '=?UTF-8?B?' . base64_encode('Ring mig op: ' . $navn) . '?=';
$tekst = "Ny henvendelse fra ransel.dk\n\n"
       . "Navn: $navn\n"
       . "Telefon: $tlf\n"
       . "Tidspunkt: " . date('d-m-Y H:i') . "\n";
$headers = "From: Ransel hjemmeside <$afsender>\r\n"
         . "Content-Type: text/plain; charset=UTF-8";

$ok = mail($modtager, $emne, $tekst, $headers);
http_response_code($ok ? 200 : 500);
echo json_encode(['ok' => $ok]);
