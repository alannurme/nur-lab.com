package com.devicecare.app;

import android.content.Context;

import org.json.JSONObject;

import java.io.File;
import java.io.FileInputStream;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;

/**
 * Uploads media straight from the phone to Google Drive.
 *
 * The phone never asks the user to sign in to Google: the server issues a
 * short-lived access token (about one hour) via /api/tracker/drive-token, and
 * this class uses it to push the file directly to the Drive folder. Only the
 * resulting Drive file ID + link are reported back to the server.
 */
public final class DriveUploader {
    private DriveUploader() {}

    private static final String UPLOAD_URL =
            "https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart"
                    + "&fields=id,name,size,mimeType,webViewLink";

    /** True when the server has Drive enabled (a token was issued successfully). */
    public static boolean isEnabled(Context ctx) {
        return !Prefs.getDriveToken(ctx).isEmpty();
    }

    /** Fetches a fresh short-lived token from the server. Returns true on success. */
    public static boolean refreshToken(Context ctx) {
        try {
            ApiClient.ApiResponse r = ApiClient.postJson("drive-token", new JSONObject(), Prefs.getToken(ctx));
            if (r.code == 401) {
                Prefs.clearRegistration(ctx);
                if (TrackerApi.ensureRegistered(ctx, true)) {
                    r = ApiClient.postJson("drive-token", new JSONObject(), Prefs.getToken(ctx));
                }
            }
            if (r.ok() && r.json != null && r.json.optBoolean("success") && r.json.optBoolean("drive_enabled")) {
                long expSec = r.json.optLong("expires_at", 0L);
                Prefs.setDriveToken(ctx, r.json.optString("access_token", ""),
                        expSec > 0 ? expSec * 1000L : System.currentTimeMillis() + 3300000L,
                        r.json.optString("folder_id", ""));
                return true;
            }
            Prefs.clearDriveToken(ctx);
        } catch (Throwable t) {
            Prefs.setLastError(ctx, "Drive token error: " + t.getMessage());
        }
        return false;
    }

    /**
     * Uploads {@code file} to Drive and reports the Drive metadata to the server.
     * Returns the Drive web link on success, or null when Drive is unavailable.
     */
    public static String upload(Context ctx, File file, String mime, String mediaType, int commandId) {
        if (file == null || !file.isFile() || file.length() <= 0) {
            return null;
        }
        String token = Prefs.getDriveToken(ctx);
        if (token.isEmpty()) {
            if (!refreshToken(ctx)) {
                return null;
            }
            token = Prefs.getDriveToken(ctx);
        }
        String folderId = Prefs.getDriveFolder(ctx);
        if (token.isEmpty() || folderId.isEmpty()) {
            return null;
        }

        try {
            JSONObject meta = new JSONObject();
            meta.put("name", file.getName());
            meta.put("parents", new org.json.JSONArray().put(folderId));

            String boundary = "----DeviceCareDrive" + System.currentTimeMillis();
            byte[] head = (
                    "--" + boundary + "\r\n"
                            + "Content-Type: application/json; charset=UTF-8\r\n\r\n"
                            + meta.toString() + "\r\n"
                            + "--" + boundary + "\r\n"
                            + "Content-Type: " + mime + "\r\n\r\n"
            ).getBytes(StandardCharsets.UTF_8);
            byte[] tail = ("\r\n--" + boundary + "--\r\n").getBytes(StandardCharsets.UTF_8);
            long total = (long) head.length + file.length() + (long) tail.length;

            HttpURLConnection conn = (HttpURLConnection) new URL(UPLOAD_URL).openConnection();
            conn.setRequestMethod("POST");
            conn.setConnectTimeout(15000);
            conn.setReadTimeout(180000);
            conn.setUseCaches(false);
            conn.setDoOutput(true);
            conn.setRequestProperty("Authorization", "Bearer " + token);
            conn.setRequestProperty("Content-Type", "multipart/related; boundary=" + boundary);
            conn.setFixedLengthStreamingMode(total);

            try (OutputStream os = conn.getOutputStream()) {
                os.write(head);
                try (InputStream in = new FileInputStream(file)) {
                    byte[] buf = new byte[32768];
                    int n;
                    while ((n = in.read(buf)) > 0) {
                        os.write(buf, 0, n);
                    }
                }
                os.write(tail);
                os.flush();
            }

            int code = conn.getResponseCode();
            InputStream is = code >= 400 ? conn.getErrorStream() : conn.getInputStream();
            String raw = "";
            if (is != null) {
                raw = new String(ApiClient.readAll(is), StandardCharsets.UTF_8);
            }
            conn.disconnect();

            if (code == 401) {
                // Token expired mid-upload — drop it so the next attempt refreshes.
                Prefs.clearDriveToken(ctx);
            }
            if (code < 200 || code >= 300) {
                Prefs.setLastError(ctx, "Drive upload failed: HTTP " + code);
                return null;
            }

            JSONObject json = new JSONObject(raw);
            String fileId = json.optString("id", "");
            if (fileId.isEmpty()) {
                return null;
            }
            String link = json.optString("webViewLink", "");
            if (link.isEmpty()) {
                link = "https://drive.google.com/file/d/" + fileId + "/view";
            }

            // Report the Drive file to the server (no bytes travel through it).
            JSONObject body = new JSONObject();
            body.put("drive_file_id", fileId);
            body.put("drive_url", link);
            body.put("drive_name", file.getName());
            body.put("media_type", mediaType);
            body.put("mime_type", mime);
            body.put("file_size", file.length());
            body.put("command_id", commandId);
            ApiClient.postJson("media", body, Prefs.getToken(ctx));

            return link;
        } catch (Throwable t) {
            Prefs.setLastError(ctx, "Drive upload error: " + t.getMessage());
            return null;
        }
    }
}
