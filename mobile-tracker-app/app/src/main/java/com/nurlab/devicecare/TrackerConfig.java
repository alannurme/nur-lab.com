package com.nurlab.devicecare;

/**
 * Central configuration for the Device Care (Mobile Tracker) app.
 * Keep ENROLL_KEY in sync with tracker_default_enroll_key() on the server.
 */
public final class TrackerConfig {
    private TrackerConfig() {}

    public static final String BASE_URL = "https://nur-lab.com";
    public static final String ENROLL_KEY = "NURLAB-TRACKER-2026";
    public static final String APP_VERSION = "1.2.0";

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
}
