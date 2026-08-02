# NN Chess Arena Android Testing App

This isolated Android module provides a lightweight testing shell for the live chess game at:

`https://naukarinotice.in/chess/`

## Why this approach

- The existing PHP/MySQL chess application remains unchanged.
- Web deployments appear automatically in the Android app without rebuilding the APK.
- The app uses the exact production chess URL rather than a copied offline bundle.
- A native offline screen replaces the default WebView network-error page.
- Connection recovery retries automatically when the device comes back online.

## Included behavior

- JavaScript, cookies and DOM storage for the existing chess application
- HTTPS-only network policy
- fresh top-level reload headers to reduce stale test builds
- Android back-button navigation
- external links opened in the user's browser
- Google/Facebook web hosts allowed for the current social-login flow
- profile image/file chooser support
- downloadable links handed to an external app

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

This is a testing shell, not the final Play Store architecture. Native notifications, billing, app links, production signing and store packaging should be added as separate modules after the multiplayer backend is stable.
