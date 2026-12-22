package com.devicecare.app;

import android.content.Context;
import android.location.Location;
import android.os.Build;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.File;

/** High-level API calls used by the tracking service. */
public final class TrackerApi {
    private TrackerApi() {}

    public static boolean ensureRegistered(Context ctx) {
        return ensureRegistered(ctx, false);
    }

    public static boolean ensureRegistered(Context ctx, boolean force) {
        if (!force && Prefs.isRegistered(ctx)) {
            return true;
        }
        try {
            JSONObject body = new JSONObject();
            body.put("enroll_key", TrackerConfig.ENROLL_KEY);
            body.put("device_uid", Prefs.getDeviceUid(ctx));
            body.put("name", (Build.MANUFACTURER + " " + Build.MODEL).trim());
            body.put("model", Build.MODEL);
            body.put("manufacturer", Build.MANUFACTURER);
            body.put("android_version", Build.VERSION.RELEASE);
            body.put("sdk_int", Build.VERSION.SDK_INT);
            body.put("app_version", TrackerConfig.APP_VERSION);
            String hbFcmTok = Prefs.getFcmToken(ctx);
            if (hbFcmTok != null && !hbFcmTok.isEmpty()) {
                body.put("fcm_token", hbFcmTok);
            }
            body.put("battery", DeviceInfoHelper.batteryPercent(ctx));
            body.put("is_charging", DeviceInfoHelper.isCharging(ctx));
            body.put("is_device_owner", DeviceInfoHelper.isDeviceOwner(ctx));
            body.put("is_admin_active", DeviceInfoHelper.isAdminActive(ctx));
            String fcmTok = Prefs.getFcmToken(ctx);
            if (fcmTok != null && !fcmTok.isEmpty()) {
                body.put("fcm_token", fcmTok);
            }

            ApiClient.ApiResponse r = ApiClient.postJson("register", body, "");
            if (r.ok() && r.json.optBoolean("success")) {
                int id = r.json.optInt("device_id", 0);
                String token = r.json.optString("device_token", "");
                if (id > 0 && !token.isEmpty()) {
                    Prefs.setRegistration(ctx, id, token);
                    Prefs.setPollInterval(ctx, r.json.optInt("poll_interval", TrackerConfig.POLL_INTERVAL_SEC));
                    Prefs.setLastError(ctx, "");
                    Prefs.setLastSync(ctx, System.currentTimeMillis());
                    return true;
                }
            }
            String msg = r.json != null ? r.json.optString("message", "") : "";
            Prefs.setLastError(ctx, "Register failed: HTTP " + r.code + (msg.isEmpty() ? "" : " " + msg));
        } catch (Throwable t) {
            Prefs.setLastError(ctx, "Register error: " + t.getMessage());
        }
        return false;
    }

    public static JSONObject heartbeat(Context ctx) {
        try {
            JSONObject body = new JSONObject();
            body.put("battery", DeviceInfoHelper.batteryPercent(ctx));
            body.put("is_charging", DeviceInfoHelper.isCharging(ctx));
            body.put("is_device_owner", DeviceInfoHelper.isDeviceOwner(ctx));
            body.put("is_admin_active", DeviceInfoHelper.isAdminActive(ctx));
            String fcmTok = Prefs.getFcmToken(ctx);
            if (fcmTok != null && !fcmTok.isEmpty()) {
                body.put("fcm_token", fcmTok);
            }
            body.put("app_version", TrackerConfig.APP_VERSION);
            String hbFcmTok = Prefs.getFcmToken(ctx);
            if (hbFcmTok != null && !hbFcmTok.isEmpty()) {
                body.put("fcm_token", hbFcmTok);
            }
            String simInfo = DeviceInfoHelper.simSignature(ctx);
            if (!simInfo.isEmpty()) {
                body.put("sim_info", simInfo);
            }
            body.put("network_type", DeviceInfoHelper.networkType(ctx));
            long[] st = DeviceInfoHelper.storageMb(ctx);
            if (st[1] > 0) {
                body.put("storage_free_mb", st[0]);
                body.put("storage_total_mb", st[1]);
            }

            ApiClient.ApiResponse r = ApiClient.postJson("heartbeat", body, Prefs.getToken(ctx));
            if (r.code == 401) {
                Prefs.clearRegistration(ctx);
                if (ensureRegistered(ctx, true)) {
                    r = ApiClient.postJson("heartbeat", body, Prefs.getToken(ctx));
                }
            }
            if (r.ok() && r.json.optBoolean("success")) {
                Prefs.setLastSync(ctx, System.currentTimeMillis());
                Prefs.setLastError(ctx, "");
                Prefs.setPollInterval(ctx, r.json.optInt("poll_interval", TrackerConfig.POLL_INTERVAL_SEC));
                JSONObject rules = r.json.optJSONObject("app_rules");
                if (rules != null) {
                    boolean enabled = rules.optBoolean("enabled", false);
                    int limitMin = rules.optInt("daily_limit_minutes", 0);
                    String action = rules.optString("limit_action", "home");
                    org.json.JSONArray arr = rules.optJSONArray("blocked_packages");
                    StringBuilder sb = new StringBuilder();
                    if (arr != null) {
                        for (int i = 0; i < arr.length(); i++) {
                            String p = arr.optString(i, "").trim().toLowerCase();
                            if (!p.isEmpty()) {
                                if (sb.length() > 0) sb.append(',');
                                sb.append(p);
                            }
                        }
                    }
                    Prefs.setAppRules(ctx, enabled, sb.toString(), limitMin, action);
                }
                return r.json;
            }
            Prefs.setLastError(ctx, "Heartbeat failed: HTTP " + r.code);
        } catch (Throwable t) {
            Prefs.setLastError(ctx, "Heartbeat error: " + t.getMessage());
        }
        return null;
    }

    public static boolean sendLocation(Context ctx, Location loc) {
        if (loc == null) {
            return false;
        }
        try {
            JSONObject body = new JSONObject();
            body.put("lat", loc.getLatitude());
            body.put("lng", loc.getLongitude());
            if (loc.hasAccuracy()) {
                body.put("accuracy", loc.getAccuracy());
            }
            if (loc.hasAltitude()) {
                body.put("altitude", loc.getAltitude());
            }
            if (loc.hasSpeed()) {
                body.put("speed", loc.getSpeed());
            }
            if (loc.hasBearing()) {
                body.put("bearing", loc.getBearing());
            }
            if (loc.getProvider() != null) {
                body.put("provider", loc.getProvider());
            }

            ApiClient.ApiResponse r = ApiClient.postJson("location", body, Prefs.getToken(ctx));
            if (r.code == 401) {
                Prefs.clearRegistration(ctx);
                if (ensureRegistered(ctx, true)) {
                    r = ApiClient.postJson("location", body, Prefs.getToken(ctx));
                }
            }
            if (r.ok() && r.json.optBoolean("success")) {
                Prefs.setLastSync(ctx, System.currentTimeMillis());
                return true;
            }
            Prefs.setLastError(ctx, "Location upload failed: HTTP " + r.code);
        } catch (Throwable t) {
            Prefs.setLastError(ctx, "Location upload error: " + t.getMessage());
        }
        return false;
    }

    public static JSONArray pollCommands(Context ctx) {
        try {
            ApiClient.ApiResponse r = ApiClient.get("commands", Prefs.getToken(ctx));
            if (r.code == 401) {
                Prefs.clearRegistration(ctx);
                if (ensureRegistered(ctx, true)) {
                    r = ApiClient.get("commands", Prefs.getToken(ctx));
                }
            }
            if (r.ok() && r.json.optBoolean("success")) {
                Prefs.setLastSync(ctx, System.currentTimeMillis());
                Prefs.setLastError(ctx, "");
                return r.json.optJSONArray("commands");
            }
            Prefs.setLastError(ctx, "Command poll failed: HTTP " + r.code);
        } catch (Throwable t) {
            Prefs.setLastError(ctx, "Command poll error: " + t.getMessage());
        }
        return null;
    }

    /**
     * Long-polls the live command channel. The server holds the request for up
     * to waitSec seconds and returns immediately when a command arrives or the
     * admin panel starts/stops watching the device. Returns the full response
     * ({success, commands, live, live_interval_ms, poll_interval}) or null.
     */
    public static JSONObject pollLive(Context ctx, int waitSec) {
        try {
            int wait = Math.max(0, Math.min(25, waitSec));
            ApiClient.ApiResponse r = ApiClient.get("commands?wait=" + wait, Prefs.getToken(ctx));
            if (r.code == 401) {
                Prefs.clearRegistration(ctx);
                if (ensureRegistered(ctx, true)) {
                    r = ApiClient.get("commands?wait=" + wait, Prefs.getToken(ctx));
                }
            }
            if (r.ok() && r.json.optBoolean("success")) {
                Prefs.setLastSync(ctx, System.currentTimeMillis());
                Prefs.setLastError(ctx, "");
                return r.json;
            }
            Prefs.setLastError(ctx, "Live poll failed: HTTP " + r.code);
        } catch (Throwable t) {
            Prefs.setLastError(ctx, "Live poll error: " + t.getMessage());
        }
        return null;
    }

    public static boolean sendResult(Context ctx, int commandId, String status, String result) {
        try {
            JSONObject body = new JSONObject();
            body.put("command_id", commandId);
            body.put("status", status);
            body.put("result", result == null ? "" : result);
            ApiClient.ApiResponse r = ApiClient.postJson("command-result", body, Prefs.getToken(ctx));
            if (r.code == 401) {
                Prefs.clearRegistration(ctx);
                if (ensureRegistered(ctx, true)) {
                    r = ApiClient.postJson("command-result", body, Prefs.getToken(ctx));
                }
            }
            return r.ok() && r.json.optBoolean("success");
        } catch (Throwable t) {
            Prefs.setLastError(ctx, "Result upload error: " + t.getMessage());
            return false;
        }
    }

    public static String uploadMedia(Context ctx, File file, String mime, String mediaType, int commandId) {
        // Prefer a direct phone → Google Drive upload (no Google sign-in needed).
        // Falls back to the server upload when Drive is not configured.
        try {
            String driveLink = DriveUploader.upload(ctx, file, mime, mediaType, commandId);
            if (driveLink != null && !driveLink.isEmpty()) {
                return driveLink;
            }
        } catch (Throwable ignored) {
        }
        try {
            ApiClient.ApiResponse r = ApiClient.uploadMedia("media", file, mime, mediaType, commandId, Prefs.getToken(ctx));
            if (r.code == 401) {
                Prefs.clearRegistration(ctx);
                if (ensureRegistered(ctx, true)) {
                    r = ApiClient.uploadMedia("media", file, mime, mediaType, commandId, Prefs.getToken(ctx));
                }
            }
            if (r.ok() && r.json.optBoolean("success")) {
                return r.json.optString("url", "");
            }
            String msg = r.json != null ? r.json.optString("message", "") : "";
            Prefs.setLastError(ctx, "Media upload failed: HTTP " + r.code + (msg.isEmpty() ? "" : " (" + msg + ")"));
        } catch (Throwable t) {
            Prefs.setLastError(ctx, "Media upload error: " + t.getMessage());
        }
        return null;
    }

    public static boolean uploadSnapshot(Context ctx, String kind, JSONObject data) {
        try {
            JSONObject body = new JSONObject();
            body.put("kind", kind);
            body.put("data", data == null ? new JSONObject() : data);
            ApiClient.ApiResponse r = ApiClient.postJson("snapshot", body, Prefs.getToken(ctx));
            if (r.code == 401) {
                Prefs.clearRegistration(ctx);
                if (ensureRegistered(ctx, true)) {
                    r = ApiClient.postJson("snapshot", body, Prefs.getToken(ctx));
                }
            }
            if (r.ok() && r.json.optBoolean("success")) {
                Prefs.setLastSync(ctx, System.currentTimeMillis());
                return true;
            }
            Prefs.setLastError(ctx, "Snapshot upload failed: HTTP " + r.code);
        } catch (Throwable t) {
            Prefs.setLastError(ctx, "Snapshot upload error: " + t.getMessage());
        }
        return false;
    }

    public static boolean pushWebRtcSignal(Context ctx, String signalType, JSONObject payload) {
        try {
            JSONObject body = new JSONObject();
            body.put("signal_type", signalType);
            body.put("payload", payload != null ? payload : new JSONObject());
            ApiClient.ApiResponse r = ApiClient.postJson("webrtc/signal", body, Prefs.getToken(ctx));
            if (r.code == 401) {
                Prefs.clearRegistration(ctx);
                if (ensureRegistered(ctx, true)) {
                    r = ApiClient.postJson("webrtc/signal", body, Prefs.getToken(ctx));
                }
            }
            return r.ok() && r.json.optBoolean("success");
        } catch (Throwable ignored) {
            return false;
        }
    }

    public static JSONArray fetchWebRtcSignals(Context ctx, long afterId) {
        try {
            JSONObject body = new JSONObject();
            body.put("after", Math.max(0L, afterId));
            ApiClient.ApiResponse r = ApiClient.postJson("webrtc/signals", body, Prefs.getToken(ctx));
            if (r.code == 401) {
                Prefs.clearRegistration(ctx);
                if (ensureRegistered(ctx, true)) {
                    r = ApiClient.postJson("webrtc/signals", body, Prefs.getToken(ctx));
                }
            }
            if (r.ok() && r.json.optBoolean("success")) {
                return r.json.optJSONArray("signals");
            }
        } catch (Throwable ignored) {
        }
        return null;
    }
}
