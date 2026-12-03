package com.nexasam.mymtnbioharness;

import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;

final class MtnApi {
    static final String AUTH_BASE = "https://auth.mtnonline.com";
    static final String BIOMETRIC_BASE = "https://mtn-dxl-biometrics-authorization.mymtnnxgeaprod.mtnnigeria.net";
    static final String CLIENT_ID = "WO5BbTyEWLSFvFPw5TsYoioTQqcq8Mq3";
    static final String AUDIENCE = "NextGenAPI";
    static final String SCOPE = "openid profile email offline_access";
    static final String CHANNEL = "MTNAPPNXG";

    static final class ApiException extends Exception {
        final int statusCode;
        final String safeDetail;

        ApiException(int statusCode, String safeDetail) {
            super("Remote service returned HTTP " + statusCode);
            this.statusCode = statusCode;
            this.safeDetail = safeDetail;
        }
    }

    JSONObject requestOtp(String clientId, String phoneNumber) throws Exception {
        JSONObject body = new JSONObject()
                .put("client_id", clientId)
                .put("connection", "sms")
                .put("phone_number", phoneNumber)
                .put("send", "code");
        return post(AUTH_BASE + "/passwordless/start", body, null, false);
    }

    JSONObject verifyOtp(String clientId, String audience, String phoneNumber, String otp) throws Exception {
        JSONObject body = new JSONObject()
                .put("client_id", clientId)
                .put("grant_type", "http://auth0.com/oauth/grant-type/passwordless/otp")
                .put("realm", "sms")
                .put("username", phoneNumber)
                .put("otp", otp)
                .put("scope", SCOPE);
        if (!audience.isEmpty()) body.put("audience", audience);
        return post(AUTH_BASE + "/oauth/token", body, null, false);
    }

    JSONObject storePublicKey(String accessToken, String publicKey) throws Exception {
        JSONObject body = new JSONObject().put("publicKey", publicKey);
        return post(BIOMETRIC_BASE + "/v1/biometrics/storePublicKey", body, accessToken, true);
    }

    JSONObject biometricSignIn(String msisdn, String signature) throws Exception {
        JSONObject body = new JSONObject()
                .put("signature", signature)
                .put("msisdn", msisdn);
        return post(BIOMETRIC_BASE + "/v1/biometrics/signIn", body, null, true);
    }

    JSONObject refresh(String clientId, String refreshToken) throws Exception {
        JSONObject body = new JSONObject()
                .put("client_id", clientId)
                .put("grant_type", "refresh_token")
                .put("refresh_token", refreshToken)
                .put("scope", SCOPE);
        return post(AUTH_BASE + "/oauth/token", body, null, false);
    }

    private JSONObject post(String endpoint, JSONObject body, String bearer, boolean channel) throws Exception {
        HttpURLConnection connection = (HttpURLConnection) new URL(endpoint).openConnection();
        connection.setRequestMethod("POST");
        connection.setConnectTimeout(20_000);
        connection.setReadTimeout(30_000);
        connection.setDoOutput(true);
        connection.setRequestProperty("Accept", "application/json");
        connection.setRequestProperty("Content-Type", "application/json");
        if (channel) connection.setRequestProperty("channel", CHANNEL);
        if (bearer != null) connection.setRequestProperty("Authorization", "Bearer " + bearer);

        byte[] bytes = body.toString().getBytes(StandardCharsets.UTF_8);
        connection.setFixedLengthStreamingMode(bytes.length);
        try (OutputStream output = connection.getOutputStream()) {
            output.write(bytes);
        }

        int status = connection.getResponseCode();
        InputStream stream = status >= 200 && status < 300
                ? connection.getInputStream() : connection.getErrorStream();
        String response = read(stream);
        connection.disconnect();
        if (status < 200 || status >= 300) throw new ApiException(status, safeErrorDetail(response));
        return response.isEmpty() ? new JSONObject() : new JSONObject(response);
    }

    private String safeErrorDetail(String response) {
        if (response == null || response.isEmpty()) return null;
        try {
            JSONObject json = new JSONObject(response);
            String[] allowed = {"message", "error_description", "error"};
            for (String key : allowed) {
                String value = json.optString(key, "").replaceAll("[\\r\\n\\t]", " ").trim();
                if (!value.isEmpty()) return value.substring(0, Math.min(value.length(), 180));
            }
        } catch (Exception ignored) {
            // Raw response bodies are deliberately not surfaced because they may contain credentials.
        }
        return null;
    }

    private String read(InputStream stream) throws Exception {
        if (stream == null) return "";
        StringBuilder result = new StringBuilder();
        try (BufferedReader reader = new BufferedReader(new InputStreamReader(stream, StandardCharsets.UTF_8))) {
            String line;
            while ((line = reader.readLine()) != null) result.append(line);
        }
        return result.toString();
    }
}
