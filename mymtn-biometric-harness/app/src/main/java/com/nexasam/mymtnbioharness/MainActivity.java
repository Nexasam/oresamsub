package com.nexasam.mymtnbioharness;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.Intent;
import android.hardware.biometrics.BiometricPrompt;
import android.os.Build;
import android.os.Bundle;
import android.os.CancellationSignal;
import android.security.keystore.KeyGenParameterSpec;
import android.security.keystore.KeyProperties;
import android.text.InputType;
import android.util.Base64;
import android.view.Gravity;
import android.view.View;
import android.view.WindowManager;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;

import org.json.JSONObject;

import java.nio.charset.StandardCharsets;
import java.security.KeyFactory;
import java.security.KeyPair;
import java.security.KeyPairGenerator;
import java.security.KeyStore;
import java.security.MessageDigest;
import java.security.PrivateKey;
import java.security.SecureRandom;
import java.security.Signature;
import java.security.interfaces.RSAPublicKey;
import java.security.spec.RSAKeyGenParameterSpec;
import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.Locale;
import java.util.TimeZone;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public final class MainActivity extends Activity {
    private static final String KEYSTORE = "AndroidKeyStore";
    private static final String ACCESS_TOKEN = "access_token";
    private static final String REFRESH_TOKEN = "refresh_token";
    private static final String ID_TOKEN = "id_token";
    private static final String ENROLLED_MSISDN = "enrolled_msisdn";
    private static final String LIVE_SIGNATURE_DIGEST = "live_signature_digest";
    private static final String LIVE_SIGNATURE_LENGTH = "live_signature_length";
    private static final String LIVE_SIGNATURE_AT = "live_signature_at";
    private static final String LIVE_SIGNATURE_PAYLOAD = "live_signature_payload";
    private static final String DEMO_KEY_ALIAS = "mymtn_presentation_demo_v1";

    private final ExecutorService worker = Executors.newSingleThreadExecutor();
    private final MtnApi api = new MtnApi();
    private final java.util.ArrayList<Button> actionButtons = new java.util.ArrayList<>();

    private SecureStore secureStore;
    private EditText phoneInput;
    private EditText clientIdInput;
    private EditText audienceInput;
    private EditText otpInput;
    private TextView statusView;
    private TextView credentialView;
    private CancellationSignal cancellationSignal;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        getWindow().addFlags(WindowManager.LayoutParams.FLAG_SECURE);
        secureStore = new SecureStore(this);
        setContentView(buildUi());
        restoreConfiguration();
        refreshCredentialStatus();
    }

    @Override
    protected void onDestroy() {
        if (cancellationSignal != null) cancellationSignal.cancel();
        worker.shutdownNow();
        super.onDestroy();
    }

    private View buildUi() {
        int pad = dp(20);
        LinearLayout root = new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setPadding(pad, pad, pad, pad);
        root.setBackgroundColor(0xfff8fafc);

        TextView title = text("MyMTN Biometric Test Harness", 24, 0xff111827);
        title.setTypeface(null, android.graphics.Typeface.BOLD);
        root.addView(title);

        TextView subtitle = text(
                "Authorized single-number validation. Keys remain in Android Keystore; live authentication signatures and tokens are never displayed or exported.",
                14,
                0xff475569
        );
        subtitle.setPadding(0, dp(8), 0, dp(16));
        root.addView(subtitle);

        TextView warning = text(
                "Important: registering this key may replace the official MyMTN app's biometric key for the same account.",
                14,
                0xff92400e
        );
        warning.setBackgroundColor(0xfffff7ed);
        warning.setPadding(dp(12), dp(10), dp(12), dp(10));
        root.addView(warning);

        phoneInput = field("Authorized MTN number (e.g. 080… or +234…)", InputType.TYPE_CLASS_PHONE);
        clientIdInput = field("Auth0 client_id from the confirmed capture", InputType.TYPE_CLASS_TEXT);
        audienceInput = field("Auth0 audience (NextGenAPI)", InputType.TYPE_CLASS_TEXT);
        otpInput = field("One-time OTP", InputType.TYPE_CLASS_NUMBER | InputType.TYPE_NUMBER_VARIATION_PASSWORD);
        root.addView(phoneInput);
        root.addView(clientIdInput);
        root.addView(audienceInput);
        root.addView(otpInput);

        root.addView(section("Initial OTP bootstrap"));
        root.addView(button("1. Request SMS OTP", v -> requestOtp()));
        root.addView(button("2. Verify OTP and save initial tokens", v -> verifyOtp()));

        root.addView(section("Biometric enrollment and sign-in"));
        root.addView(button("3. Generate and register device public key", v -> enrollBiometricKey()));
        root.addView(button("4. Fingerprint sign-in and obtain fresh tokens", v -> startBiometricSignIn()));

        root.addView(section("Token maintenance"));
        root.addView(button("Refresh access token with stored refresh token", v -> refreshTokens()));

        root.addView(section("Safe presentation export"));
        root.addView(button("Export public key and presentation proof", v -> startPresentationExport()));

        credentialView = text("", 14, 0xff334155);
        credentialView.setPadding(0, dp(14), 0, dp(8));
        root.addView(credentialView);

        statusView = text("Ready.", 14, 0xff0f172a);
        statusView.setPadding(dp(12), dp(12), dp(12), dp(12));
        statusView.setBackgroundColor(0xffe2e8f0);
        root.addView(statusView);

        Button clearTokens = secondaryButton("Clear locally stored tokens", v -> confirmClearTokens());
        root.addView(clearTokens);
        Button deleteKey = secondaryButton("Delete local biometric key and enrollment", v -> confirmDeleteKey());
        root.addView(deleteKey);

        ScrollView scroll = new ScrollView(this);
        scroll.addView(root);
        return scroll;
    }

    private void requestOtp() {
        final Config config;
        try {
            config = readConfig();
        } catch (Exception error) {
            showError(error);
            return;
        }
        runNetwork("Requesting OTP…", () -> {
            api.requestOtp(config.clientId, "+" + config.msisdn);
            return "OTP requested. Enter the SMS code, then run step 2.";
        });
    }

    private void verifyOtp() {
        final Config config;
        final String otp = otpInput.getText().toString().trim();
        try {
            config = readConfig();
            if (otp.length() < 4 || otp.length() > 10) throw new IllegalArgumentException("Enter the OTP received by the authorized line.");
        } catch (Exception error) {
            showError(error);
            return;
        }
        runNetwork("Verifying OTP…", () -> {
            JSONObject response = api.verifyOtp(config.clientId, config.audience, "+" + config.msisdn, otp);
            saveTokenResponse(response, true);
            runOnUiThread(() -> otpInput.setText(""));
            return "OTP verified. Initial tokens are encrypted on this device.";
        });
    }

    private void enrollBiometricKey() {
        final Config config;
        try {
            config = readConfig();
            requireSameOrUnenrolledNumber(config.msisdn);
        } catch (Exception error) {
            showError(error);
            return;
        }
        runNetwork("Generating and registering public key…", () -> {
            String accessToken = requiredSecret(ACCESS_TOKEN, "Complete OTP authentication first.");
            validateEnrollmentAccessToken(accessToken, config);
            KeyPair pair = getOrCreateBiometricKey(config.msisdn);
            String publicKey = Base64.encodeToString(pair.getPublic().getEncoded(), Base64.NO_WRAP);
            JSONObject response = api.storePublicKey(accessToken, publicKey);
            if (!response.optBoolean("success", false)) {
                throw new IllegalStateException("The service did not confirm biometric enrollment.");
            }
            secureStore.put(ENROLLED_MSISDN, config.msisdn);
            return "Biometric public key registered for " + mask(config.msisdn) + ".";
        });
    }

    private void startBiometricSignIn() {
        final Config config;
        try {
            config = readConfig();
            String enrolled = secureStore.get(ENROLLED_MSISDN);
            if (enrolled == null || !enrolled.equals(config.msisdn)) {
                throw new IllegalStateException("Register the biometric key for this number first.");
            }
            KeyStore keyStore = KeyStore.getInstance(KEYSTORE);
            keyStore.load(null);
            PrivateKey privateKey = (PrivateKey) keyStore.getKey(keyAlias(config.msisdn), null);
            if (privateKey == null) throw new IllegalStateException("The local biometric private key is missing.");

            Signature signature = Signature.getInstance("SHA256withRSA");
            signature.initSign(privateKey);
            showBiometricPrompt(config.msisdn, signature);
        } catch (Exception error) {
            showError(error);
        }
    }

    private void showBiometricPrompt(String msisdn, Signature signature) {
        cancellationSignal = new CancellationSignal();
        BiometricPrompt prompt = new BiometricPrompt.Builder(this)
                .setTitle("Authorize MyMTN biometric sign-in")
                .setSubtitle("Sign in to " + mask(msisdn))
                .setDescription("Your fingerprint unlocks one signing operation. The private key never leaves this phone.")
                .setNegativeButton("Cancel", getMainExecutor(), (dialog, which) -> setStatus("Biometric sign-in cancelled."))
                .build();

        setStatus("Waiting for fingerprint approval…");
        prompt.authenticate(
                new BiometricPrompt.CryptoObject(signature),
                cancellationSignal,
                getMainExecutor(),
                new BiometricPrompt.AuthenticationCallback() {
                    @Override
                    public void onAuthenticationError(int errorCode, CharSequence errString) {
                        setStatus("Biometric authentication was not completed.");
                    }

                    @Override
                    public void onAuthenticationFailed() {
                        setStatus("Fingerprint not recognized. Try again in the system prompt.");
                    }

                    @Override
                    public void onAuthenticationSucceeded(BiometricPrompt.AuthenticationResult result) {
                        BiometricPrompt.CryptoObject crypto = result.getCryptoObject();
                        if (crypto == null || crypto.getSignature() == null) {
                            showError(new IllegalStateException("Android did not return an authorized signing operation."));
                            return;
                        }
                        exchangeBiometricSignature(msisdn, crypto.getSignature());
                    }
                }
        );
    }

    private void exchangeBiometricSignature(String msisdn, Signature authorizedSignature) {
        setBusy(true);
        setStatus("Fingerprint approved. Signing and exchanging immediately…");
        worker.execute(() -> {
            try {
                authorizedSignature.update(msisdn.getBytes(StandardCharsets.UTF_8));
                byte[] signatureBytes = authorizedSignature.sign();
                String signatureDigest = sha256Hex(signatureBytes);
                String signatureLength = Integer.toString(signatureBytes.length);
                String signatureAt = utcNow();
                String signature = Base64.encodeToString(signatureBytes, Base64.NO_WRAP);
                java.util.Arrays.fill(signatureBytes, (byte) 0);
                JSONObject response = api.biometricSignIn(msisdn, signature);
                signature = null;
                saveTokenResponse(response, true);
                secureStore.put(LIVE_SIGNATURE_DIGEST, signatureDigest);
                secureStore.put(LIVE_SIGNATURE_LENGTH, signatureLength);
                secureStore.put(LIVE_SIGNATURE_AT, signatureAt);
                secureStore.put(LIVE_SIGNATURE_PAYLOAD, mask(msisdn));
                finishNetwork("Biometric sign-in succeeded. Fresh tokens are encrypted on this device.", null);
            } catch (Exception error) {
                finishNetwork(null, error);
            }
        });
    }

    private void refreshTokens() {
        final Config config;
        try {
            config = readConfig();
        } catch (Exception error) {
            showError(error);
            return;
        }
        runNetwork("Refreshing access token…", () -> {
            String refreshToken = requiredSecret(REFRESH_TOKEN, "No refresh token is stored. Complete OTP or biometric sign-in.");
            JSONObject response = api.refresh(config.clientId, refreshToken);
            saveTokenResponse(response, false);
            return response.has("refresh_token")
                    ? "Access token refreshed; the returned replacement refresh token was also saved."
                    : "Access token refreshed. No replacement refresh token was returned, so the existing one was retained.";
        });
    }

    private void startPresentationExport() {
        setBusy(true);
        setStatus("Preparing unregistered presentation key…");
        worker.execute(() -> {
            try {
                String enrolled = secureStore.get(ENROLLED_MSISDN);
                if (enrolled == null) throw new IllegalStateException("Register the biometric public key first.");
                KeyStore keyStore = KeyStore.getInstance(KEYSTORE);
                keyStore.load(null);
                if (!keyStore.containsAlias(keyAlias(enrolled))) {
                    throw new IllegalStateException("The enrolled biometric key is missing from Android Keystore.");
                }
                KeyPair demoKey = getOrCreatePresentationKey();
                Signature signature = Signature.getInstance("SHA256withRSA");
                signature.initSign(demoKey.getPrivate());
                byte[] random = new byte[16];
                new SecureRandom().nextBytes(random);
                String payload = "presentation-demo:" + utcNow() + ":"
                        + Base64.encodeToString(random, Base64.URL_SAFE | Base64.NO_WRAP | Base64.NO_PADDING);
                java.util.Arrays.fill(random, (byte) 0);
                runOnUiThread(() -> showPresentationBiometricPrompt(enrolled, payload, signature));
            } catch (Exception error) {
                finishNetwork(null, error);
            }
        });
    }

    private void showPresentationBiometricPrompt(String enrolled, String payload, Signature signature) {
        cancellationSignal = new CancellationSignal();
        BiometricPrompt prompt = new BiometricPrompt.Builder(this)
                .setTitle("Authorize presentation proof")
                .setSubtitle("Create a harmless unregistered demo signature")
                .setDescription("This signature uses a separate key and cannot authenticate against MTN.")
                .setNegativeButton("Cancel", getMainExecutor(), (dialog, which) -> {
                    setBusy(false);
                    setStatus("Presentation export cancelled.");
                })
                .build();
        setStatus("Approve fingerprint to create the unregistered demonstration signature…");
        prompt.authenticate(
                new BiometricPrompt.CryptoObject(signature),
                cancellationSignal,
                getMainExecutor(),
                new BiometricPrompt.AuthenticationCallback() {
                    @Override
                    public void onAuthenticationError(int errorCode, CharSequence errString) {
                        setBusy(false);
                        setStatus("Presentation biometric approval was not completed.");
                    }

                    @Override
                    public void onAuthenticationFailed() {
                        setStatus("Fingerprint not recognized. Try again in the system prompt.");
                    }

                    @Override
                    public void onAuthenticationSucceeded(BiometricPrompt.AuthenticationResult result) {
                        BiometricPrompt.CryptoObject crypto = result.getCryptoObject();
                        if (crypto == null || crypto.getSignature() == null) {
                            setBusy(false);
                            showError(new IllegalStateException("Android did not return an authorized demo signing operation."));
                            return;
                        }
                        createAndSharePresentationReport(enrolled, payload, crypto.getSignature());
                    }
                }
        );
    }

    private void createAndSharePresentationReport(String enrolled, String demoPayload, Signature demoSignature) {
        setStatus("Creating safe presentation report…");
        worker.execute(() -> {
            try {
                demoSignature.update(demoPayload.getBytes(StandardCharsets.UTF_8));
                byte[] demoBytes = demoSignature.sign();
                String demoSignatureBase64 = Base64.encodeToString(demoBytes, Base64.NO_WRAP);
                java.util.Arrays.fill(demoBytes, (byte) 0);

                KeyStore keyStore = KeyStore.getInstance(KEYSTORE);
                keyStore.load(null);
                byte[] enrolledPublicDer = keyStore.getCertificate(keyAlias(enrolled)).getPublicKey().getEncoded();
                byte[] demoPublicDer = keyStore.getCertificate(DEMO_KEY_ALIAS).getPublicKey().getEncoded();

                JSONObject enrolledKey = new JSONObject()
                        .put("public_key_format", "X.509 SubjectPublicKeyInfo DER, standard Base64")
                        .put("public_key_base64", Base64.encodeToString(enrolledPublicDer, Base64.NO_WRAP))
                        .put("public_key_sha256", sha256Hex(enrolledPublicDer))
                        .put("private_key_exportable", false);

                JSONObject liveProof = new JSONObject()
                        .put("raw_signature_exported", false)
                        .put("algorithm", "SHA256withRSA")
                        .put("padding", "PKCS#1 v1.5")
                        .put("masked_payload", nullable(secureStore.get(LIVE_SIGNATURE_PAYLOAD)))
                        .put("signature_sha256", nullable(secureStore.get(LIVE_SIGNATURE_DIGEST)))
                        .put("signature_length_bytes", numberOrNull(secureStore.get(LIVE_SIGNATURE_LENGTH)))
                        .put("biometric_approved_at", nullable(secureStore.get(LIVE_SIGNATURE_AT)));

                JSONObject demoProof = new JSONObject()
                        .put("warning", "Presentation-only key; not registered with MTN and cannot authenticate the enrolled account")
                        .put("algorithm", "SHA256withRSA")
                        .put("payload", demoPayload)
                        .put("signature_base64", demoSignatureBase64)
                        .put("public_key_base64", Base64.encodeToString(demoPublicDer, Base64.NO_WRAP))
                        .put("public_key_sha256", sha256Hex(demoPublicDer));

                JSONObject report = new JSONObject()
                        .put("report_type", "MyMTN biometric presentation proof")
                        .put("generated_at", utcNow())
                        .put("enrolled_account", mask(enrolled))
                        .put("enrolled_key", enrolledKey)
                        .put("last_successful_live_signature", liveProof)
                        .put("unregistered_demo_proof", demoProof);

                String reportText = report.toString(2);
                demoSignatureBase64 = null;
                java.util.Arrays.fill(enrolledPublicDer, (byte) 0);
                java.util.Arrays.fill(demoPublicDer, (byte) 0);
                runOnUiThread(() -> sharePresentationReport(reportText));
            } catch (Exception error) {
                finishNetwork(null, error);
            }
        });
    }

    private void sharePresentationReport(String report) {
        setBusy(false);
        Intent share = new Intent(Intent.ACTION_SEND);
        share.setType("application/json");
        share.putExtra(Intent.EXTRA_SUBJECT, "MyMTN biometric presentation proof");
        share.putExtra(Intent.EXTRA_TEXT, report);
        setStatus("Presentation report created. Choose where to export it.");
        startActivity(Intent.createChooser(share, "Export presentation proof"));
    }

    private void saveTokenResponse(JSONObject response, boolean requireRefreshToken) throws Exception {
        String access = response.optString("access_token", "");
        String refresh = response.optString("refresh_token", "");
        String id = response.optString("id_token", "");
        if (access.isEmpty()) throw new IllegalStateException("The successful response did not contain an access token.");
        if (requireRefreshToken && refresh.isEmpty()) {
            throw new IllegalStateException("The response did not contain the expected refresh token.");
        }
        secureStore.put(ACCESS_TOKEN, access);
        if (!refresh.isEmpty()) secureStore.put(REFRESH_TOKEN, refresh);
        if (!id.isEmpty()) secureStore.put(ID_TOKEN, id);
    }

    private KeyPair getOrCreateBiometricKey(String msisdn) throws Exception {
        String alias = keyAlias(msisdn);
        KeyStore keyStore = KeyStore.getInstance(KEYSTORE);
        keyStore.load(null);
        if (keyStore.containsAlias(alias)) {
            PrivateKey privateKey = (PrivateKey) keyStore.getKey(alias, null);
            RSAPublicKey publicKey = (RSAPublicKey) KeyFactory.getInstance("RSA")
                    .generatePublic(new java.security.spec.X509EncodedKeySpec(keyStore.getCertificate(alias).getPublicKey().getEncoded()));
            return new KeyPair(publicKey, privateKey);
        }

        KeyPairGenerator generator = KeyPairGenerator.getInstance(KeyProperties.KEY_ALGORITHM_RSA, KEYSTORE);
        KeyGenParameterSpec.Builder builder = new KeyGenParameterSpec.Builder(alias, KeyProperties.PURPOSE_SIGN)
                .setAlgorithmParameterSpec(new RSAKeyGenParameterSpec(2048, RSAKeyGenParameterSpec.F4))
                .setDigests(KeyProperties.DIGEST_SHA256)
                .setSignaturePaddings(KeyProperties.SIGNATURE_PADDING_RSA_PKCS1)
                .setUserAuthenticationRequired(true)
                .setInvalidatedByBiometricEnrollment(true);
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            builder.setUserAuthenticationParameters(0, KeyProperties.AUTH_BIOMETRIC_STRONG);
        } else {
            builder.setUserAuthenticationValidityDurationSeconds(-1);
        }
        generator.initialize(builder.build());
        return generator.generateKeyPair();
    }

    private KeyPair getOrCreatePresentationKey() throws Exception {
        KeyStore keyStore = KeyStore.getInstance(KEYSTORE);
        keyStore.load(null);
        if (keyStore.containsAlias(DEMO_KEY_ALIAS)) {
            return new KeyPair(
                    keyStore.getCertificate(DEMO_KEY_ALIAS).getPublicKey(),
                    (PrivateKey) keyStore.getKey(DEMO_KEY_ALIAS, null)
            );
        }
        KeyPairGenerator generator = KeyPairGenerator.getInstance(KeyProperties.KEY_ALGORITHM_RSA, KEYSTORE);
        KeyGenParameterSpec.Builder builder = new KeyGenParameterSpec.Builder(DEMO_KEY_ALIAS, KeyProperties.PURPOSE_SIGN)
                .setAlgorithmParameterSpec(new RSAKeyGenParameterSpec(2048, RSAKeyGenParameterSpec.F4))
                .setDigests(KeyProperties.DIGEST_SHA256)
                .setSignaturePaddings(KeyProperties.SIGNATURE_PADDING_RSA_PKCS1)
                .setUserAuthenticationRequired(true)
                .setInvalidatedByBiometricEnrollment(true);
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            builder.setUserAuthenticationParameters(0, KeyProperties.AUTH_BIOMETRIC_STRONG);
        } else {
            builder.setUserAuthenticationValidityDurationSeconds(-1);
        }
        generator.initialize(builder.build());
        return generator.generateKeyPair();
    }

    private void requireSameOrUnenrolledNumber(String msisdn) throws Exception {
        String enrolled = secureStore.get(ENROLLED_MSISDN);
        if (enrolled != null && !enrolled.equals(msisdn)) {
            throw new IllegalStateException("This installation is enrolled to " + mask(enrolled)
                    + ". Delete the local biometric enrollment before changing numbers.");
        }
    }

    private Config readConfig() {
        String msisdn = normalizeMsisdn(phoneInput.getText().toString());
        String clientId = clientIdInput.getText().toString().trim();
        String audience = audienceInput.getText().toString().trim();
        if (clientId.isEmpty()) throw new IllegalArgumentException("Enter the captured Auth0 client_id.");
        if (!MtnApi.AUDIENCE.equals(audience)) {
            throw new IllegalArgumentException("The confirmed biometric flow requires Auth0 audience NextGenAPI.");
        }
        getPreferences(MODE_PRIVATE).edit()
                .putString("client_id", clientId)
                .putString("audience", audience)
                .apply();
        try {
            secureStore.put("configured_msisdn", msisdn);
        } catch (Exception error) {
            throw new IllegalStateException("Could not securely save the phone number.");
        }
        return new Config(msisdn, clientId, audience);
    }

    private void restoreConfiguration() {
        String savedClientId = getPreferences(MODE_PRIVATE).getString("client_id", MtnApi.CLIENT_ID);
        String savedAudience = getPreferences(MODE_PRIVATE).getString("audience", MtnApi.AUDIENCE);
        clientIdInput.setText(savedClientId == null || savedClientId.isEmpty() ? MtnApi.CLIENT_ID : savedClientId);
        audienceInput.setText(savedAudience == null || savedAudience.isEmpty() ? MtnApi.AUDIENCE : savedAudience);
        try {
            String msisdn = secureStore.get("configured_msisdn");
            if (msisdn != null) phoneInput.setText("+" + msisdn);
        } catch (Exception ignored) {
            setStatus("Secure local state could not be read. Clear local tokens if this persists.");
        }
    }

    static String normalizeMsisdn(String input) {
        String digits = input == null ? "" : input.replaceAll("[^0-9]", "");
        if (digits.startsWith("0") && digits.length() == 11) digits = "234" + digits.substring(1);
        else if (digits.length() == 10 && (digits.startsWith("7") || digits.startsWith("8") || digits.startsWith("9"))) digits = "234" + digits;
        if (!digits.matches("234[789][0-9]{9}")) {
            throw new IllegalArgumentException("Enter a valid Nigerian mobile number.");
        }
        return digits;
    }

    private String keyAlias(String msisdn) throws Exception {
        byte[] digest = MessageDigest.getInstance("SHA-256").digest(msisdn.getBytes(StandardCharsets.UTF_8));
        String shortHash = Base64.encodeToString(digest, Base64.URL_SAFE | Base64.NO_WRAP | Base64.NO_PADDING).substring(0, 16);
        java.util.Arrays.fill(digest, (byte) 0);
        return "mymtn_biometric_" + shortHash;
    }

    private String requiredSecret(String key, String message) throws Exception {
        String value = secureStore.get(key);
        if (value == null || value.isEmpty()) throw new IllegalStateException(message);
        return value;
    }

    private void validateEnrollmentAccessToken(String token, Config config) {
        try {
            String[] pieces = token.split("\\.");
            if (pieces.length < 2) throw new IllegalStateException("The stored access token is not a JWT.");
            JSONObject claims = new JSONObject(new String(
                    Base64.decode(pieces[1], Base64.URL_SAFE | Base64.NO_WRAP | Base64.NO_PADDING),
                    StandardCharsets.UTF_8
            ));
            if (claims.optLong("exp", 0) <= System.currentTimeMillis() / 1000L) {
                throw new IllegalStateException("The stored access token has expired. Verify a new OTP before enrollment.");
            }
            Object audience = claims.opt("aud");
            boolean hasRequiredAudience = MtnApi.AUDIENCE.equals(audience);
            if (audience instanceof org.json.JSONArray) {
                org.json.JSONArray values = (org.json.JSONArray) audience;
                for (int index = 0; index < values.length(); index++) {
                    if (MtnApi.AUDIENCE.equals(values.optString(index))) hasRequiredAudience = true;
                }
            }
            if (!hasRequiredAudience) {
                throw new IllegalStateException("The stored access token was issued for the wrong audience. Set audience to NextGenAPI and repeat OTP verification.");
            }
            String authorizedParty = claims.optString("azp", "");
            if (!authorizedParty.isEmpty() && !authorizedParty.equals(config.clientId)) {
                throw new IllegalStateException("The stored access token belongs to a different Auth0 client. Repeat OTP verification with the confirmed client_id.");
            }
        } catch (IllegalStateException error) {
            throw error;
        } catch (Exception error) {
            throw new IllegalStateException("The stored access token could not be validated. Repeat OTP verification.");
        }
    }

    private void runNetwork(String progress, CheckedTask task) {
        setBusy(true);
        setStatus(progress);
        worker.execute(() -> {
            try {
                finishNetwork(task.run(), null);
            } catch (Exception error) {
                finishNetwork(null, error);
            }
        });
    }

    private void finishNetwork(String success, Exception error) {
        runOnUiThread(() -> {
            setBusy(false);
            if (error == null) setStatus(success);
            else showError(error);
            refreshCredentialStatus();
        });
    }

    private void refreshCredentialStatus() {
        try {
            String enrolled = secureStore.get(ENROLLED_MSISDN);
            String access = secureStore.get(ACCESS_TOKEN);
            StringBuilder summary = new StringBuilder("Local state: ");
            summary.append(access == null ? "no access token" : "access token saved" + expirySuffix(access));
            summary.append(secureStore.contains(REFRESH_TOKEN) ? " • refresh token saved" : " • no refresh token");
            summary.append(secureStore.contains(ID_TOKEN) ? " • ID token saved" : " • no ID token");
            if (enrolled != null) summary.append("\nBiometric enrollment: ").append(mask(enrolled));
            else summary.append("\nBiometric enrollment: none");
            summary.append(secureStore.contains(LIVE_SIGNATURE_DIGEST)
                    ? "\nPresentation metadata: live signature digest available"
                    : "\nPresentation metadata: run biometric sign-in once after this update");
            credentialView.setText(summary.toString());
        } catch (Exception error) {
            credentialView.setText("Local credential status is unavailable.");
        }
    }

    private String expirySuffix(String jwt) {
        try {
            String[] pieces = jwt.split("\\.");
            if (pieces.length < 2) return "";
            JSONObject claims = new JSONObject(new String(
                    Base64.decode(pieces[1], Base64.URL_SAFE | Base64.NO_WRAP | Base64.NO_PADDING),
                    StandardCharsets.UTF_8
            ));
            long expiryMs = claims.optLong("exp", 0) * 1000L;
            if (expiryMs == 0) return "";
            SimpleDateFormat format = new SimpleDateFormat("yyyy-MM-dd HH:mm 'WAT'", Locale.US);
            format.setTimeZone(TimeZone.getTimeZone("Africa/Lagos"));
            return " (expires " + format.format(new Date(expiryMs)) + ")";
        } catch (Exception ignored) {
            return "";
        }
    }

    private void confirmClearTokens() {
        new AlertDialog.Builder(this)
                .setTitle("Clear local tokens?")
                .setMessage("This removes the locally encrypted access, refresh, and ID tokens. It does not revoke server-side tokens or delete the biometric key.")
                .setNegativeButton("Cancel", null)
                .setPositiveButton("Clear", (dialog, which) -> {
                    secureStore.remove(ACCESS_TOKEN);
                    secureStore.remove(REFRESH_TOKEN);
                    secureStore.remove(ID_TOKEN);
                    setStatus("Local tokens cleared.");
                    refreshCredentialStatus();
                }).show();
    }

    private void confirmDeleteKey() {
        new AlertDialog.Builder(this)
                .setTitle("Delete biometric enrollment?")
                .setMessage("This permanently deletes the harness's non-exportable private key and local tokens. A new OTP bootstrap and public-key enrollment will be required.")
                .setNegativeButton("Cancel", null)
                .setPositiveButton("Delete", (dialog, which) -> worker.execute(() -> {
                    try {
                        String enrolled = secureStore.get(ENROLLED_MSISDN);
                        if (enrolled != null) {
                            KeyStore keyStore = KeyStore.getInstance(KEYSTORE);
                            keyStore.load(null);
                            keyStore.deleteEntry(keyAlias(enrolled));
                        }
                        KeyStore keyStore = KeyStore.getInstance(KEYSTORE);
                        keyStore.load(null);
                        keyStore.deleteEntry(DEMO_KEY_ALIAS);
                        secureStore.clear();
                        runOnUiThread(() -> {
                            setStatus("Local biometric key, enrollment, and tokens deleted.");
                            refreshCredentialStatus();
                        });
                    } catch (Exception error) {
                        runOnUiThread(() -> showError(error));
                    }
                })).show();
    }

    private void showError(Exception error) {
        String message;
        if (error instanceof MtnApi.ApiException) {
            MtnApi.ApiException apiError = (MtnApi.ApiException) error;
            message = "The remote service rejected the request (HTTP " + apiError.statusCode + ").";
            if (apiError.safeDetail != null) message += " " + apiError.safeDetail;
            if (apiError.statusCode == 401 || apiError.statusCode == 403) {
                message += " Repeat OTP verification with audience NextGenAPI, then retry enrollment.";
            }
        } else if (error instanceof IllegalArgumentException || error instanceof IllegalStateException) {
            message = error.getMessage();
        } else {
            message = "The operation failed locally or the network could not be reached (" + error.getClass().getSimpleName() + ").";
        }
        setStatus(message == null ? "The operation failed." : message);
    }

    private void setBusy(boolean busy) {
        runOnUiThread(() -> {
            for (Button button : actionButtons) button.setEnabled(!busy);
        });
    }

    private void setStatus(String message) {
        if (statusView != null) statusView.setText(message);
    }

    private static String sha256Hex(byte[] value) throws Exception {
        byte[] digest = MessageDigest.getInstance("SHA-256").digest(value);
        StringBuilder result = new StringBuilder(digest.length * 2);
        for (byte item : digest) result.append(String.format(Locale.US, "%02x", item & 0xff));
        java.util.Arrays.fill(digest, (byte) 0);
        return result.toString();
    }

    private static String utcNow() {
        SimpleDateFormat format = new SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss.SSS'Z'", Locale.US);
        format.setTimeZone(TimeZone.getTimeZone("UTC"));
        return format.format(new Date());
    }

    private static Object nullable(String value) {
        return value == null || value.isEmpty() ? JSONObject.NULL : value;
    }

    private static Object numberOrNull(String value) {
        if (value == null || value.isEmpty()) return JSONObject.NULL;
        try {
            return Integer.parseInt(value);
        } catch (NumberFormatException ignored) {
            return JSONObject.NULL;
        }
    }

    private TextView section(String value) {
        TextView view = text(value, 17, 0xff111827);
        view.setTypeface(null, android.graphics.Typeface.BOLD);
        view.setPadding(0, dp(20), 0, dp(6));
        return view;
    }

    private TextView text(String value, int size, int color) {
        TextView view = new TextView(this);
        view.setText(value);
        view.setTextSize(size);
        view.setTextColor(color);
        view.setLineSpacing(0, 1.1f);
        return view;
    }

    private EditText field(String hint, int inputType) {
        EditText view = new EditText(this);
        view.setHint(hint);
        view.setInputType(inputType);
        view.setSingleLine(true);
        view.setTextSize(15);
        LinearLayout.LayoutParams params = new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                LinearLayout.LayoutParams.WRAP_CONTENT
        );
        params.topMargin = dp(10);
        view.setLayoutParams(params);
        return view;
    }

    private Button button(String label, View.OnClickListener listener) {
        Button button = new Button(this);
        button.setText(label);
        button.setAllCaps(false);
        button.setGravity(Gravity.CENTER);
        button.setOnClickListener(listener);
        LinearLayout.LayoutParams params = new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                dp(52)
        );
        params.topMargin = dp(8);
        button.setLayoutParams(params);
        actionButtons.add(button);
        return button;
    }

    private Button secondaryButton(String label, View.OnClickListener listener) {
        Button button = button(label, listener);
        button.setTextColor(0xff7f1d1d);
        return button;
    }

    private int dp(int value) {
        return Math.round(value * getResources().getDisplayMetrics().density);
    }

    private static String mask(String msisdn) {
        if (msisdn == null || msisdn.length() < 7) return "configured number";
        return "+" + msisdn.substring(0, 6) + "••••" + msisdn.substring(msisdn.length() - 3);
    }

    private interface CheckedTask {
        String run() throws Exception;
    }

    private static final class Config {
        final String msisdn;
        final String clientId;
        final String audience;

        Config(String msisdn, String clientId, String audience) {
            this.msisdn = msisdn;
            this.clientId = clientId;
            this.audience = audience;
        }
    }
}
