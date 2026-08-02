<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';

    chessApiRequireMethod('POST');
    chessApiRequireCsrf();
    $player = chessResolvePlayer($chessDb, $config);
    $userId = (int) ($_SESSION['chess_user_id'] ?? 0);
    if ($player === null || $userId < 1 || ($player['accountType'] ?? 'guest') === 'guest') {
        chessApiError('permanent_account_required', 'Connect Facebook or Google before uploading a picture.', 403);
    }

    $upload = $_FILES['avatar'] ?? null;
    if (!is_array($upload) || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        chessApiError('upload_failed', 'Please choose a valid image to upload.', 422);
    }
    $size = (int) ($upload['size'] ?? 0);
    $temporaryFile = (string) ($upload['tmp_name'] ?? '');
    if ($size < 1 || $size > 2 * 1024 * 1024 || !is_uploaded_file($temporaryFile)) {
        chessApiError('invalid_image_size', 'Profile picture must be smaller than 2 MB.', 422);
    }

    $imageInfo = @getimagesize($temporaryFile);
    $mime = strtolower((string) ($imageInfo['mime'] ?? ''));
    $width = (int) ($imageInfo[0] ?? 0);
    $height = (int) ($imageInfo[1] ?? 0);
    if ($width < 64 || $height < 64 || $width > 6000 || $height > 6000) {
        chessApiError('invalid_image_dimensions', 'Choose a JPG, PNG or WebP image of at least 64×64 pixels.', 422);
    }
    if (!extension_loaded('gd')) {
        throw new RuntimeException('The GD image extension is not available.');
    }

    $source = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($temporaryFile),
        'image/png' => @imagecreatefrompng($temporaryFile),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($temporaryFile) : false,
        default => false,
    };
    if (!$source) {
        chessApiError('invalid_image_type', 'Only JPG, PNG and WebP profile pictures are allowed.', 422);
    }

    $edge = min($width, $height);
    $sourceX = (int) floor(($width - $edge) / 2);
    $sourceY = (int) floor(($height - $edge) / 2);
    $canvas = imagecreatetruecolor(256, 256);
    if (!$canvas || !imagecopyresampled($canvas, $source, 0, 0, $sourceX, $sourceY, 256, 256, $edge, $edge)) {
        imagedestroy($source);
        throw new RuntimeException('Unable to resize uploaded profile image.');
    }

    $uploadDirectory = dirname(__DIR__, 2) . '/uploads/avatars';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        imagedestroy($source);
        imagedestroy($canvas);
        throw new RuntimeException('Unable to create the avatar upload directory.');
    }
    $safePublicId = preg_replace('/[^a-f0-9-]/i', '', (string) $player['id']);
    $fileName = $safePublicId . '.webp';
    $absolutePath = $uploadDirectory . '/' . $fileName;
    if (!function_exists('imagewebp') || !imagewebp($canvas, $absolutePath, 82)) {
        imagedestroy($source);
        imagedestroy($canvas);
        throw new RuntimeException('Unable to save the optimized profile image.');
    }
    imagedestroy($source);
    imagedestroy($canvas);
    @chmod($absolutePath, 0644);

    $avatarUrl = 'uploads/avatars/' . $fileName . '?v=' . time();
    $statement = $chessDb->prepare(
        'UPDATE chess_users SET avatar_url = ?, avatar_customized_at = UTC_TIMESTAMP() WHERE id = ?'
    );
    $statement->bind_param('si', $avatarUrl, $userId);
    $statement->execute();
    $statement->close();

    chessApiSuccess(['player' => chessCurrentPlayer($chessDb), 'csrfToken' => chessApiCsrfToken()]);
} catch (Throwable $error) {
    error_log('[NN Chess Avatar][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'The profile picture service is temporarily unavailable.', 503);
}

