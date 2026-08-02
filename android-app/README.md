# NN Chess Arena Android Testing App

This isolated Android module provides a lightweight testing shell for the live chess game at:

`https://naukarinotice.in/chess/`

## Why this approach

- The existing PHP/MySQL chess application remains the source of truth.
- Web deployments appear automatically in the Android app without rebuilding the APK.
- The app uses the exact production chess URL rather than a copied offline bundle.
- A native offline screen replaces the default WebView network-error page.
- Connection recovery retries automatically when the device comes back online.

## Included behavior

- JavaScript, first-party cookies and DOM storage for the existing chess application
- HTTPS-only network policy
- fresh top-level reload headers to reduce stale test builds
- Android back-button navigation
- external links opened in the user's browser
- profile image/file chooser support
- downloadable links handed to an external app
- native Google Sign-In through Android Credential Manager
- secure Google ID-token exchange with the existing chess PHP session
- preservation of the temporary player's coins, rating, profile and history when Google is linked

## Native Google login

The app intercepts the existing `/chess/auth/google.php` action before it can open Google inside WebView. Android Credential Manager returns a Google ID token with a cryptographic nonce. The app posts that token to `/chess/api/v1/android-google.php` with the current WebView cookie and CSRF token. The backend verifies:

- Google's RS256 signature using Google's current public certificate
- audience against the configured Web OAuth client ID
- issuer and expiration
- issue time
- one-time nonce
- immutable Google `sub` account identifier

The backend then reuses the existing social-account linking code and rotates the chess session securely.

## Required Google Cloud configuration

Keep the existing Web OAuth client ID and secret in `private/nn-chess-config.php`.

Create an additional **Android OAuth client** in the same Google Cloud project:

- Package name: `in.naukarinotice.nnchessarena.debug`
- SHA-1: `00:60:EF:38:2E:FB:3A:C5:66:59:1F:99:D6:F6:E1:83:FE:4F:57:93`

The testing certificate is stable across GitHub Actions builds. Its details are documented in `keystore/README.md`. If the OAuth consent screen is in Testing mode, add each real-device tester's Google account as a test user.

## Build locally

Requirements:

- Android Studio compatible with Android Gradle Plugin 9.3
- JDK 17
- Android SDK 37
- Gradle 9.5 when building outside Android Studio

From this directory:

```bash
gradle :app:assembleDebug
```

The APK is generated at:

`app/build/outputs/apk/debug/app-debug.apk`

## GitHub testing APK

The workflow `.github/workflows/android-debug-apk.yml` builds a debug APK whenever this module changes. Download the `nn-chess-arena-debug-apk` artifact from the completed workflow run.

## Important scope

The committed signing key is for private testing only. Never use it for a Play Store release. Native notifications, billing, app links, production signing and store packaging remain separate modules after the multiplayer backend is stable.
