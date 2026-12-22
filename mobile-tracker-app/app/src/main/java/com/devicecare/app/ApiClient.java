package com.devicecare.app;

import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.ByteArrayOutputStream;
import java.io.File;
import java.io.FileInputStream;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;

/** Minimal HTTP/JSON client using HttpURLConnection (no external dependencies). */
public final class ApiClient {
    private ApiClient() {}

    public static class ApiResponse {
        public final int code;
        public final JSONObject json;
        public final String raw;

        public ApiResponse(int code, JSONObject json, String raw) {
            this.code = code;
            this.json = json;
            this.raw = raw;
        }

        public boolean ok() {
            return code >= 200 && code < 300 && json != null;
        }
    }

    private static HttpURLConnection open(String urlStr, String method, String token) throws Exception {
        HttpURLConnection conn = (HttpURLConnection) new URL(urlStr).openConnection();
        conn.setRequestMethod(method);
        conn.setConnectTimeout(15000);
        conn.setReadTimeout(35000);
        conn.setUseCaches(false);
        conn.setRequestProperty("Accept", "application/json");
        conn.setRequestProperty("User-Agent", "DeviceCare/" + TrackerConfig.APP_VERSION);
        if (token != null && !token.isEmpty()) {
            conn.setRequestProperty("X-Device-Token", token);
        }
        return conn;
    }

    private static ApiResponse readResponse(HttpURLConnection conn) throws Exception {
        int code = conn.getResponseCode();
        InputStream is = code >= 400 ? conn.getErrorStream() : conn.getInputStream();
        String raw = "";
        if (is != null) {
            try (BufferedReader br = new BufferedReader(new InputStreamReader(is, StandardCharsets.UTF_8))) {
                StringBuilder sb = new StringBuilder();
                String line;
                while ((line = br.readLine()) != null) {
                    sb.append(line);
                }
                raw = sb.toString();
            }
        }
        conn.disconnect();
        JSONObject json = null;
        try {
            if (!raw.isEmpty()) {
                json = new JSONObject(raw);
            }
        } catch (Throwable ignored) {
        }
        return new ApiResponse(code, json, raw);
    }

    public static ApiResponse request(String method, String urlStr, JSONObject body, String token) throws Exception {
        HttpURLConnection conn = open(urlStr, method, token);
        if (body != null) {
            conn.setDoOutput(true);
            conn.setRequestProperty("Content-Type", "application/json; charset=utf-8");
            byte[] bytes = body.toString().getBytes(StandardCharsets.UTF_8);
            conn.setFixedLengthStreamingMode(bytes.length);
            try (OutputStream os = conn.getOutputStream()) {
                os.write(bytes);
                os.flush();
            }
        }
        return readResponse(conn);
    }

    public static ApiResponse postJson(String path, JSONObject body, String token) throws Exception {
        return request("POST", TrackerConfig.api(path), body == null ? new JSONObject() : body, token);
    }

    public static ApiResponse get(String path, String token) throws Exception {
        return request("GET", TrackerConfig.api(path), null, token);
    }

    /** Multipart upload for camera/screenshot/audio/gallery files with exact Content-Length (avoids chunked-encoding issues on shared hosting). */
    public static ApiResponse uploadMedia(String path, File file, String mime, String mediaType, int commandId, String token) throws Exception {
        String boundary = "----DeviceCareData" + System.currentTimeMillis();
        byte[] part1 = (
                "--" + boundary + "\r\n" +
                "Content-Disposition: form-data; name=\"media_type\"\r\n\r\n" +
                mediaType + "\r\n" +
                "--" + boundary + "\r\n" +
                "Content-Disposition: form-data; name=\"command_id\"\r\n\r\n" +
                commandId + "\r\n" +
                "--" + boundary + "\r\n" +
                "Content-Disposition: form-data; name=\"file\"; filename=\"" + file.getName() + "\"\r\n" +
                "Content-Type: " + mime + "\r\n\r\n"
        ).getBytes(StandardCharsets.UTF_8);
        byte[] partEnd = ("\r\n--" + boundary + "--\r\n").getBytes(StandardCharsets.UTF_8);
        long totalLen = (long) part1.length + file.length() + (long) partEnd.length;

        HttpURLConnection conn = open(TrackerConfig.api(path), "POST", token);
        conn.setDoOutput(true);
        conn.setReadTimeout(60000);
        conn.setRequestProperty("Content-Type", "multipart/form-data; boundary=" + boundary);
        conn.setFixedLengthStreamingMode(totalLen);

        try (OutputStream os = conn.getOutputStream()) {
            os.write(part1);
            try (FileInputStream fis = new FileInputStream(file)) {
                byte[] buf = new byte[16384];
                int n;
                while ((n = fis.read(buf)) > 0) {
                    os.write(buf, 0, n);
                }
            }
            os.write(partEnd);
            os.flush();
        }
        return readResponse(conn);
    }

    private static void writeField(OutputStream os, String boundary, String name, String value) throws Exception {
        os.write(("--" + boundary + "\r\n").getBytes(StandardCharsets.UTF_8));
        os.write(("Content-Disposition: form-data; name=\"" + name + "\"\r\n\r\n").getBytes(StandardCharsets.UTF_8));
        os.write((value + "\r\n").getBytes(StandardCharsets.UTF_8));
    }

    public static byte[] readAll(InputStream is) throws Exception {
        ByteArrayOutputStream bos = new ByteArrayOutputStream();
        byte[] buf = new byte[8192];
        int n;
        while ((n = is.read(buf)) > 0) {
            bos.write(buf, 0, n);
        }
        return bos.toByteArray();
    }
}
