# NN Chess Android Testing Key

This directory contains a dedicated **testing-only** signing key encoded as Base64 so GitHub Actions and local debug builds produce the same certificate fingerprint.

Do not use this key for a Play Store or production release.

## Google Cloud Android OAuth client

Register an Android OAuth client with:

- Package name: `in.naukarinotice.nnchessarena.debug`
- SHA-1: `00:60:EF:38:2E:FB:3A:C5:66:59:1F:99:D6:F6:E1:83:FE:4F:57:93`
- SHA-256: `DE:F5:0E:A5:45:5A:5A:4D:B9:F7:F8:EC:6F:15:FD:18:5B:CA:B2:46:02:4B:5F:76:98:3D:98:0B:99:5D:EE:27`

The native Credential Manager request still uses the existing **Web OAuth client ID** from `private/nn-chess-config.php` as its server client ID. The Android OAuth client authorizes this signed package to request that ID token.

Create a separate production signing key and production Android OAuth client before publishing the app.
