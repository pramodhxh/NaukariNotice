<?php
declare(strict_types=1);

const CHESS_GOOGLE_ID_TOKEN_MAX_BYTES = 12288;
const CHESS_GOOGLE_CERT_CACHE_SECONDS = 1800;

function chessGoogleIdTokenConfigReady(array $config): bool
{
    return chessOauthSecretReady($config['google_client_id'] ?? null);
}

function chessGoogleBase64UrlDecode(string $value): string
{
    if ($value === '' || preg_match('/\A[A-Za-z0-9_-]+\z/D', $value) !== 1) {
        throw new UnexpectedValueException('The Google token contains invalid base64url data.');
    }

    $padding = (4 - (strlen($value) % 4)) % 4;
    $decoded = base64_decode(strtr($value . str_repeat('=', $padding), '-_', '+/'), true);
    if ($decoded === false) {
        throw new UnexpectedValueException('The Google token could not be decoded.');
    }

    return $decoded;
}

function chessGoogleJwtJson(string $segment): array
{
    try {
        $decoded = json_decode(chessGoogleBase64UrlDecode($segment), true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new UnexpectedValueException('The Google token contains invalid JSON.', 0, $error);
    }
    if (!is_array($decoded)) {
        throw new UnexpectedValueException('The Google token contains an invalid object.');
    }

    return $decoded;
}

function chessGooglePublicCertificates(): array
{
    static $certificates = null;
    if (is_array($certificates)) {
        return $certificates;
    }

    $cached = $_SESSION['chess_google_certificate_cache'] ?? null;
    if (is_array($cached)
        && (int) ($cached['expires_at'] ?? 0) > time()
        && is_array($cached['certificates'] ?? null)) {
        $certificates = $cached['certificates'];
        return $certificates;
    }

    $response = chessOauthHttpJson('https://www.googleapis.com/oauth2/v1/certs');
    $certificates = [];
    foreach ($response as $keyId => $certificate) {
        if (!is_string($keyId)
            || preg_match('/\A[A-Za-z0-9._-]{1,200}\z/D', $keyId) !== 1
            || !is_string($certificate)
            || !str_contains($certificate, 'BEGIN CERTIFICATE')) {
            continue;
        }
        $certificates[$keyId] = $certificate;
    }
    if ($certificates === []) {
        throw new RuntimeException('Google did not return usable signing certificates.');
    }

    $_SESSION['chess_google_certificate_cache'] = [
        'expires_at' => time() + CHESS_GOOGLE_CERT_CACHE_SECONDS,
        'certificates' => $certificates,
    ];

    return $certificates;
}

function chessGoogleClaimBoolean(mixed $value): bool
{
    return $value === true || $value === 1 || $value === '1' || $value === 'true';
}

function chessGoogleVerifyIdToken(array $config, string $idToken, string $expectedNonce): array
{
    if (!chessGoogleIdTokenConfigReady($config)) {
        throw new RuntimeException('Google mobile login is not configured.');
    }
    if ($idToken === '' || strlen($idToken) > CHESS_GOOGLE_ID_TOKEN_MAX_BYTES) {
        throw new UnexpectedValueException('The Google token is missing or too large.');
    }
    if ($expectedNonce === ''
        || strlen($expectedNonce) > 200
        || preg_match('/\A[A-Za-z0-9_-]{20,200}\z/D', $expectedNonce) !== 1) {
        throw new UnexpectedValueException('The Google sign-in nonce is invalid.');
    }

    $segments = explode('.', $idToken);
    if (count($segments) !== 3) {
        throw new UnexpectedValueException('The Google token format is invalid.');
    }
    [$headerSegment, $payloadSegment, $signatureSegment] = $segments;
    $header = chessGoogleJwtJson($headerSegment);
    $claims = chessGoogleJwtJson($payloadSegment);

    if (($header['alg'] ?? null) !== 'RS256') {
        throw new UnexpectedValueException('The Google token uses an unsupported signature algorithm.');
    }
    $keyId = trim((string) ($header['kid'] ?? ''));
    if ($keyId === '' || preg_match('/\A[A-Za-z0-9._-]{1,200}\z/D', $keyId) !== 1) {
        throw new UnexpectedValueException('The Google token signing key is invalid.');
    }

    $certificates = chessGooglePublicCertificates();
    $certificate = $certificates[$keyId] ?? null;
    if (!is_string($certificate)) {
        unset($_SESSION['chess_google_certificate_cache']);
        $certificates = chessOauthHttpJson('https://www.googleapis.com/oauth2/v1/certs');
        $certificate = $certificates[$keyId] ?? null;
    }
    if (!is_string($certificate) || !str_contains($certificate, 'BEGIN CERTIFICATE')) {
        throw new UnexpectedValueException('The Google token signing key is unavailable.');
    }

    $signature = chessGoogleBase64UrlDecode($signatureSegment);
    $verified = openssl_verify(
        $headerSegment . '.' . $payloadSegment,
        $signature,
        $certificate,
        OPENSSL_ALGO_SHA256
    );
    if ($verified !== 1) {
        throw new UnexpectedValueException('The Google token signature is invalid.');
    }

    $clientId = trim((string) $config['google_client_id']);
    $audience = $claims['aud'] ?? null;
    $audienceValid = is_string($audience)
        ? hash_equals($clientId, $audience)
        : (is_array($audience)
            && in_array($clientId, $audience, true)
            && hash_equals($clientId, (string) ($claims['azp'] ?? '')));
    if (!$audienceValid) {
        throw new UnexpectedValueException('The Google token audience is invalid.');
    }

    $issuer = (string) ($claims['iss'] ?? '');
    if (!in_array($issuer, ['accounts.google.com', 'https://accounts.google.com'], true)) {
        throw new UnexpectedValueException('The Google token issuer is invalid.');
    }

    $now = time();
    $expiresAt = filter_var($claims['exp'] ?? null, FILTER_VALIDATE_INT);
    $issuedAt = filter_var($claims['iat'] ?? null, FILTER_VALIDATE_INT);
    if ($expiresAt === false || (int) $expiresAt <= $now) {
        throw new UnexpectedValueException('The Google token has expired.');
    }
    if ($issuedAt === false || (int) $issuedAt > $now + 300) {
        throw new UnexpectedValueException('The Google token issue time is invalid.');
    }

    $tokenNonce = trim((string) ($claims['nonce'] ?? ''));
    if ($tokenNonce === '' || !hash_equals($expectedNonce, $tokenNonce)) {
        throw new UnexpectedValueException('The Google token nonce does not match.');
    }

    $subject = trim((string) ($claims['sub'] ?? ''));
    if (preg_match('/\A[0-9]{1,255}\z/D', $subject) !== 1) {
        throw new UnexpectedValueException('The Google account identifier is invalid.');
    }

    $name = trim((string) ($claims['name'] ?? ''));
    if ($name === '') {
        $name = trim((string) ($claims['given_name'] ?? '') . ' ' . (string) ($claims['family_name'] ?? ''));
    }

    return [
        'provider' => 'google',
        'providerUserId' => $subject,
        'name' => $name,
        'email' => (string) ($claims['email'] ?? ''),
        'emailVerified' => chessGoogleClaimBoolean($claims['email_verified'] ?? false),
        'avatarUrl' => (string) ($claims['picture'] ?? ''),
    ];
}
