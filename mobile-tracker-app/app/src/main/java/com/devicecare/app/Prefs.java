package com.devicecare.app;

import android.content.Context;
import android.content.SharedPreferences;
import android.provider.Settings;

import java.util.UUID;

/** Persistent local state for registration, device identity and diagnostics. */
public final class Prefs {
    private Prefs() {}

    private static SharedPreferences sp(Context ctx) {
        return ctx.getApplicationContext().getSharedPreferences(TrackerConfig.PREFS, Context.MODE_PRIVATE);
    }

    public static String getDeviceUid(Context ctx) {
        SharedPreferences p = sp(ctx);
        String uid = p.getString("device_uid", "");
        if (uid != null && !uid.isEmpty()) {
            return uid;
        }
        try {
            uid = Settings.Secure.getString(ctx.getContentResolver(), Settings.Secure.ANDROID_ID);
        } catch (Throwable ignored) {
            uid = null;
        }
        if (uid == null || uid.isEmpty()) {
            uid = "uuid-" + UUID.randomUUID().toString();
        }
        p.edit().putString("device_uid", uid).apply();
        return uid;
    }

    public static void setToken(Context ctx, String token) {
        sp(ctx).edit().putString("device_token", token == null ? "" : token).apply();
    }

    public static void setFcmToken(Context ctx, String fcmToken) {
        sp(ctx).edit().putString("fcm_token", fcmToken == null ? "" : fcmToken).apply();
    }

    public static String getFcmToken(Context ctx) {
        return sp(ctx).getString("fcm_token", "");
    }

    public static String getToken(Context ctx) {
        return sp(ctx).getString("device_token", "");
    }

    public static int getDeviceId(Context ctx) {
        return sp(ctx).getInt("device_id", 0);
    }

    public static boolean isRegistered(Context ctx) {
        return getDeviceId(ctx) > 0 && getToken(ctx) != null && !getToken(ctx).isEmpty();
    }

    public static void setRegistration(Context ctx, int deviceId, String token) {
        sp(ctx).edit()
                .putInt("device_id", deviceId)
                .putString("device_token", token)
                .putLong("registered_at", System.currentTimeMillis())
                .apply();
    }

    public static void clearRegistration(Context ctx) {
        sp(ctx).edit().remove("device_id").remove("device_token").apply();
    }

    public static void setLastError(Context ctx, String error) {
        sp(ctx).edit().putString("last_error", error == null ? "" : error)
                .putLong("last_error_at", System.currentTimeMillis()).apply();
    }

    public static String getLastError(Context ctx) {
        return sp(ctx).getString("last_error", "");
    }

    public static void setLastSync(Context ctx, long ts) {
        sp(ctx).edit().putLong("last_sync", ts).apply();
    }

    public static long getLastSync(Context ctx) {
        return sp(ctx).getLong("last_sync", 0L);
    }

    public static void setPollInterval(Context ctx, int sec) {
        if (sec >= 10 && sec <= 300) {
            sp(ctx).edit().putInt("poll_interval", sec).apply();
        }
    }

    public static int getPollInterval(Context ctx) {
        return sp(ctx).getInt("poll_interval", TrackerConfig.POLL_INTERVAL_SEC);
    }

    public static void setLiveScreen(Context ctx, boolean on) {
        sp(ctx).edit().putBoolean("live_screen", on).apply();
    }

    public static boolean isLiveScreen(Context ctx) {
        return sp(ctx).getBoolean("live_screen", false);
    }

    public static void setGalleryLastAdded(Context ctx, long seconds) {
        sp(ctx).edit().putLong("gallery_last_added", seconds).apply();
    }

    public static long getGalleryLastAdded(Context ctx) {
        return sp(ctx).getLong("gallery_last_added", 0L);
    }

    public static void setGalleryPaused(Context ctx, boolean paused) {
        sp(ctx).edit().putBoolean("gallery_paused", paused).apply();
    }

    public static boolean isGalleryPaused(Context ctx) {
        return sp(ctx).getBoolean("gallery_paused", false);
    }

    /** Short-lived Google Drive token issued by the server (valid ~1 hour). */
    public static void setDriveToken(Context ctx, String token, long expiresAtMs, String folderId) {
        sp(ctx).edit()
                .putString("drive_token", token == null ? "" : token)
                .putLong("drive_token_exp", expiresAtMs)
                .putString("drive_folder", folderId == null ? "" : folderId)
                .apply();
    }

    public static String getDriveToken(Context ctx) {
        String t = sp(ctx).getString("drive_token", "");
        long exp = sp(ctx).getLong("drive_token_exp", 0L);
        if (t == null || t.isEmpty() || exp <= System.currentTimeMillis() + 60000L) {
            return "";
        }
        return t;
    }

    public static String getDriveFolder(Context ctx) {
        return sp(ctx).getString("drive_folder", "");
    }

    public static void clearDriveToken(Context ctx) {
        sp(ctx).edit().remove("drive_token").remove("drive_token_exp").apply();
    }

    public static void setAppRules(Context ctx, boolean enabled, String blockedCsv, int dailyLimitMin, String limitAction) {
        sp(ctx).edit()
                .putBoolean("app_rules_enabled", enabled)
                .putString("app_rules_blocked", blockedCsv == null ? "" : blockedCsv)
                .putInt("app_rules_daily_limit", Math.max(0, dailyLimitMin))
                .putString("app_rules_action", "lock".equalsIgnoreCase(limitAction) ? "lock" : "home")
                .apply();
    }

    public static boolean isAppRulesEnabled(Context ctx) {
        return sp(ctx).getBoolean("app_rules_enabled", false);
    }

    public static String getBlockedPackagesCsv(Context ctx) {
        return sp(ctx).getString("app_rules_blocked", "");
    }

    public static int getDailyScreenLimitMinutes(Context ctx) {
        return sp(ctx).getInt("app_rules_daily_limit", 0);
    }

    public static String getAppLimitAction(Context ctx) {
        return sp(ctx).getString("app_rules_action", "home");
    }
}
