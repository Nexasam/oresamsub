# MyMTN Biometric Test Harness

An isolated, single-authorized-number Android research harness for validating the captured MyMTN 2.0.30 OTP enrollment and biometric sign-in flow.

The confirmed public Auth0 application identifier and `NextGenAPI` audience are prefilled. If enrollment reports HTTP 401/403, repeat OTP verification so the stored access token is issued for `NextGenAPI` before registering the public key.

## Security properties

- The RSA private key is created inside Android Keystore and is non-exportable.
- Every biometric sign-in requires local biometric approval.
- The generated signature is held only in memory and submitted immediately.
- Access, refresh, and ID tokens are encrypted at rest with an Android Keystore AES key.
- Tokens and live authentication signatures are never displayed, copied, exported, or logged.
- A presentation export may include the enrolled public key and only the SHA-256 digest, length, masked payload, and timestamp of the last successful live signature.
- The complete signature in the presentation report is produced by a separate unregistered Android Keystore key over a harmless random presentation payload; it cannot authenticate against MTN.
- The app rejects changing the enrolled number until the local biometric key is explicitly deleted.

Registering this harness's public key may replace the public key associated with the same MTN account and can disable biometric sign-in in the official app until it is re-enrolled there.

## Build

```bash
./gradlew :app:assembleDebug
```

The debug APK is generated at `app/build/outputs/apk/debug/app-debug.apk`.

## Presentation export

After installing version `0.2.0`, complete one successful biometric sign-in so the app can retain the non-replayable digest and metadata of that live signature. Then select **Export public key and presentation proof**, approve the separate presentation biometric prompt, and use the Android share sheet to export the JSON report.
