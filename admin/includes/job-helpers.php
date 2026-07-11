<?php

function postValue($key, $default = '') {
    return isset($_POST[$key])
        ? trim($_POST[$key])
        : $default;
}

function makeSlug($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);

    return trim($text, '-');
}

function uploadPdf($fieldName, $oldFile = '') {

    if (
        !isset($_FILES[$fieldName]) ||
        $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK
    ) {
        return $oldFile;
    }

    $originalName = basename($_FILES[$fieldName]['name']);
    $extension = strtolower(
        pathinfo($originalName, PATHINFO_EXTENSION)
    );

    if ($extension !== 'pdf') {
        return $oldFile;
    }

    $uploadDirectory = '../../uploads/pdf/';

    if (!is_dir($uploadDirectory)) {
        mkdir($uploadDirectory, 0775, true);
    }

    $safeName = preg_replace(
        '/[^a-zA-Z0-9._-]/',
        '_',
        $originalName
    );

    $fileName = time()
        . '_'
        . uniqid()
        . '_'
        . $safeName;

    $targetPath = $uploadDirectory . $fileName;

    if (
        move_uploaded_file(
            $_FILES[$fieldName]['tmp_name'],
            $targetPath
        )
    ) {
        return $fileName;
    }

    return $oldFile;
}

function currentPostDate() {
    return date('d F Y | h:i A');
}

function moduleUpdatedAt(array $values, $oldValue = null) {

    foreach ($values as $value) {

        if (trim((string)$value) !== '') {
            return date('Y-m-d H:i:s');
        }
    }

    return $oldValue;
}