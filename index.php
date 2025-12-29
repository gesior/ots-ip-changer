<?php

include_once(__DIR__ . '/exeEditor.php');

$generatedExePath = './generated-exe/';

function cleanupDownloadDirectory($path)
{
    if (!is_dir($path)) {
        mkdir($path, 0777, true);
        return;
    }
    $list = scandir($path);
    $archiveFilesList = [];
    foreach ($list as $file) {
        if (substr($file, -4, 4) === '.zip') {
            $archiveFilesList[$file] = $file;
        }
    }
    sort($archiveFilesList);

    // remove older than 1 hour
    foreach ($archiveFilesList as $archiveFile) {
        $archiveFilePath = $path . $archiveFile;
        $timeSinceFileCreation = time() - filemtime($archiveFilePath);
        if ($timeSinceFileCreation > 3600) {
            unlink($archiveFilePath);
        }
    }

    // remove oldest, if there is over 10 files
    while (count($archiveFilesList) > 10) {
        $archiveFile = array_shift($archiveFilesList);
        $archiveFilePath = $path . $archiveFile;
        unlink($archiveFilePath);
    }
}

cleanupDownloadDirectory($generatedExePath);

$exeEditor = new ExeEditor();
$error = '';

if (isset($_POST['rsa'])) {
    $exeEditor->setRsa($_POST['rsa']);
    if (isset($_POST['new_host'])) {
        $exeEditor->setNewHost((string)$_POST['new_host']);
    }

    if (isset($_FILES['client_exe']['tmp_name']) && is_uploaded_file($_FILES['client_exe']['tmp_name'])) {
        $exeFilePath = $_FILES['client_exe']['tmp_name'];

        $newExeZipFilePath = $generatedExePath . 'tibia_' . microtime(true) . '.zip';
        try {
            $progressText = $exeEditor->process($exeFilePath, $newExeZipFilePath);

            echo '<html><head><title>OTS IP Changer for Tibia 7.x to 10.98</title>' .
                '<link rel="stylesheet" type="text/css" href="style.css" media="screen"></head><body>';
            echo '<h2>CLICK TO DOWNLOAD CLIENT: <a href="' . $newExeZipFilePath . '">' . $newExeZipFilePath . '</a></h2>';
            echo '<br /><br />';
            echo '<h2>REPORT: </h2>' . $progressText;
            echo '</body></html>';
            return;
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    } else {
        $error = 'You did not pick Tibia.exe file or it was too big to upload';
    }
}

echo '<html>
<head>
<title>OTS IP Changer for Tibia 7.x to 10.98</title>
<link rel="stylesheet" type="text/css" href="style.css" media="screen">
</head>
<body>';
echo '<div class="title">OTS IP Changer for Tibia Client 7.x to 10.98</div>';

if (!empty($error)) {
    echo '<div class="error"><h3>Error occured!</h3><p>' . $error . '</p></div>';
}

echo '<form action="index.php" method="post" enctype="multipart/form-data">
Select file <b>Tibia.exe</b> file:<br/>
<input type="file" name="client_exe"><br/>';

echo '<h3>RSA (decimal format)</h3><textarea class="rsa" name="rsa" rows="4" style="width: 100%;">' . htmlspecialchars($exeEditor->getRsa()) . '</textarea>';

echo '<h3>New IP / Domain (max 17 chars)</h3>';
echo '<div class="service">Host:';
echo '<input type="text" class="service" name="new_host" maxlength="17" value="' .
    htmlspecialchars($exeEditor->getNewHost()) . '" /></div>';

echo '<br>';
echo '<div class="submit"><input type="submit" value="Change IP/RSA in Tibia.exe" name="submit"></div>';
echo '</form>';
echo '<br />Code available on <a href="https://github.com/gesior/ots-ip-changer">https://github.com/gesior/ots-ip-changer</a>
| For Tibia Client 12+ use <a href="https://ots.me/ots-ip-changer-12/">https://ots.me/ots-ip-changer-12/</a>';
echo '</body></html>';
