package com.devicecare.app;

import android.util.Base64;

/**
 * Central configuration for the Device Care app.
 * Values are stored encoded so server/brand details are not plain strings in the APK.
 */
public final class TrackerConfig {
    private TrackerConfig() {}

    private static final String _U = d("MikgPzVDX0QMEG46YmBaHUlCSQ==", 0x5A);
    private static final String _K = d("eHhze2UyJD02NVc6XypqDXU=", 0x3C);

    public static final String BASE_URL = _U;
    public static final String ENROLL_KEY = _K;
    public static final String APP_VERSION = "1.5.0";

    public static final String PREFS = "device_care_prefs";
    public static final String SECRET_CODE = "4726";

    public static final int POLL_INTERVAL_SEC = 10;
    public static final int LIVE_POLL_WAIT_SEC = 25;
    public static final long LIVE_FRAME_INTERVAL_MS = 1500L;
    public static final int HEARTBEAT_INTERVAL_SEC = 30;
    public static final int LOCATION_INTERVAL_SEC = 30;
    public static final long WATCHDOG_INTERVAL_MS = 15L * 60L * 1000L;

    public static final int NOTIFICATION_ID = 4726;
    public static final String CHANNEL_ID = "device_care_service_v2";

    public static String api(String path) {
        return BASE_URL + "/api/tracker/" + path;
    }

    private static String d(String s, int k) {
        try {
            byte[] b = Base64.decode(s, Base64.DEFAULT);
            for (int i = 0; i < b.length; i++) {
                b[i] = (byte) (b[i] ^ k ^ ((i * 7) & 0xFF));
            }
            return new String(b, "UTF-8");
        } catch (Throwable t) {
            return "";
        }
    }
}
