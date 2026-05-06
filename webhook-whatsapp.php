<?php

include_once('connection.php');

$SID = getenv('TWILIO_SID') ?: '';
$TOKEN = getenv('TWILIO_TOKEN') ?: '';

if ($SID === '' || $TOKEN === '') {
    http_response_code(500);
    exit('Missing Twilio credentials.');
}

file_put_contents('log.txt', print_r($_POST, true), FILE_APPEND);

if (!empty($_POST['NumMedia']) && $_POST['NumMedia'] > 0) {

    for ($i = 0; $i < $_POST['NumMedia']; $i++) {

        $mediaUrl  = $_POST["MediaUrl{$i}"];
        $mediaType = $_POST["MediaContentType{$i}"];

        $ch = curl_init($mediaUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_BINARYTRANSFER => true,
            CURLOPT_USERPWD        => "$SID:$TOKEN",
            CURLOPT_HTTPAUTH       => CURLAUTH_BASIC,
            CURLOPT_FAILONERROR    => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);

        $file = curl_exec($ch);

        if ($file === false) {
            file_put_contents('error.log', curl_error($ch), FILE_APPEND);
        }

        curl_close($ch);

        $ext = getExtensionFromMime($mediaType);
        $filename = uniqid('media_') . '.' . $ext;

        $caminhoFinal = "uploads/" . $filename;

        $id = 50;

        if (file_put_contents("uploads/$filename", $file)) {
            $stmtFiles = $mysqli->prepare("INSERT INTO ANEXOS_OBRA (LEAD_ID, NOME_ARQUIVO, CAMINHO_ARQUIVO) VALUES (
                ?, ?, ?
            )");
            $stmtFiles->bind_param(
                'iis',
                $id,
                $filename,
                $caminhoFinal

            );

            $stmtFiles->execute();
            $stmtFiles->close();
        }

        if (filesize("uploads/$filename") < 1000) {
            file_put_contents('error.log', "Arquivo muito pequeno: $filename\n", FILE_APPEND);
        }
    }
}

function getExtensionFromMime($mime)
{
    $map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'video/mp4'  => 'mp4',
        'audio/ogg'  => 'ogg',
        'audio/opus' => 'opus',
        'application/pdf' => 'pdf'
    ];

    return $map[$mime] ?? 'bin';
}

header('Content-Type: text/xml');
echo "<Response>
        <Message>Mensagem recebida com sucesso</Message>
      </Response>";
