package com.devicecare.app;

import android.accessibilityservice.AccessibilityService;
import android.accessibilityservice.GestureDescription;
import android.content.ClipData;
import android.content.ClipboardManager;
import android.content.Context;
import android.content.Intent;
import android.graphics.Bitmap;
import android.graphics.ColorSpace;
import android.graphics.Path;
import android.hardware.HardwareBuffer;
import android.os.Build;
import android.os.Handler;
import android.os.Looper;
import android.util.DisplayMetrics;
import android.view.Display;
import android.view.accessibility.AccessibilityEvent;
import android.view.accessibility.AccessibilityNodeInfo;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.HashSet;
import java.util.Iterator;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Set;
import java.util.concurrent.CountDownLatch;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.TimeUnit;
import java.util.concurrent.atomic.AtomicReference;

/**
 * Accessibility service used for:
 *  - live screen capture and remote navigation (Back / Home / Recents) + tap/swipe,
 *  - capturing visible chat screen text from messaging apps (WhatsApp, Messenger, ...),
 *  - capturing browser URL / page title (Site Web),
 *  - reading clipboard as a best-effort fallback.
 * The user must explicitly enable it in Android Settings > Accessibility.
 */
public class TrackerAccessibilityService extends AccessibilityService {
    private static volatile TrackerAccessibilityService instance;
    private static volatile Context appContext = null;

    private static final int MAX_CHATS = 12;
    private static final int MAX_WEB = 60;
    private static final long THROTTLE_MS = 2500L;

    private static final Map<String, String> CHAT_APPS = new HashMap<>();
    private static final Map<String, String> BROWSERS = new HashMap<>();

    static {
        CHAT_APPS.put("com.facebook.katana", "Facebook");
        CHAT_APPS.put("com.facebook.lite", "Facebook Lite");
        CHAT_APPS.put("com.whatsapp", "WhatsApp");
        CHAT_APPS.put("com.whatsapp.w4b", "WhatsApp Business");
        CHAT_APPS.put("com.facebook.orca", "Messenger");
        CHAT_APPS.put("com.facebook.mlite", "Messenger Lite");
        CHAT_APPS.put("com.google.android.talk", "Hangouts");
        CHAT_APPS.put("com.skype.raider", "Skype");
        CHAT_APPS.put("com.skype.m2", "Skype Lite");
        CHAT_APPS.put("jp.naver.line.android", "LINE");
        CHAT_APPS.put("com.kik.android", "Kik");
        CHAT_APPS.put("com.viber.voip", "Viber");
        CHAT_APPS.put("com.tinder", "Tinder");
        CHAT_APPS.put("com.snapchat.android", "Snapchat");
        CHAT_APPS.put("org.telegram.messenger", "Telegram");
        CHAT_APPS.put("org.telegram.plus", "Telegram Plus");
        CHAT_APPS.put("org.thunderdog.challegram", "Telegram X");
        CHAT_APPS.put("com.bsb.hike", "Hike");
        CHAT_APPS.put("com.google.android.gm", "Gmail");
        CHAT_APPS.put("com.twitter.android", "Twitter");
        CHAT_APPS.put("com.instagram.android", "Instagram");
        CHAT_APPS.put("com.imo.android.imoim", "imo");
        CHAT_APPS.put("com.tencent.mm", "WeChat");
        CHAT_APPS.put("com.sgiggle.production", "Tango");
        CHAT_APPS.put("com.google.android.youtube", "YouTube");
        CHAT_APPS.put("org.thoughtcrime.securesms", "Signal");

        BROWSERS.put("com.android.chrome", "Chrome");
        BROWSERS.put("com.chrome.beta", "Chrome Beta");
        BROWSERS.put("com.chrome.dev", "Chrome Dev");
        BROWSERS.put("org.mozilla.firefox", "Firefox");
        BROWSERS.put("org.mozilla.firefox_beta", "Firefox Beta");
        BROWSERS.put("com.sec.android.app.sbrowser", "Samsung Internet");
        BROWSERS.put("com.brave.browser", "Brave");
        BROWSERS.put("com.microsoft.emmx", "Edge");
        BROWSERS.put("com.opera.browser", "Opera");
        BROWSERS.put("com.opera.mini.native", "Opera Mini");
        BROWSERS.put("com.android.browser", "Browser");
        BROWSERS.put("com.duckduckgo.mobile.android", "DuckDuckGo");
        BROWSERS.put("com.ecosia.android", "Ecosia");
        BROWSERS.put("com.kiwibrowser.browser", "Kiwi");
        BROWSERS.put("com.UCMobile.intl", "UC Browser");
    }

    private static final LinkedHashMap<String, JSONObject> latestChats = new LinkedHashMap<>();
    private static final List<JSONObject> recentWeb = new ArrayList<>();
    private static final Object uploadLock = new Object();
    private static boolean chatUploadScheduled = false;
    private static boolean webUploadScheduled = false;

    private final Handler handler = new Handler(Looper.getMainLooper());
    private final Map<String, Long> lastCaptureAt = new HashMap<>();
    private String lastBrowserPkg = null;

    private static final Runnable CHAT_UPLOAD_TASK = () -> {
        synchronized (uploadLock) {
            chatUploadScheduled = false;
        }
        final Context ctx = appContext;
        if (ctx == null) {
            return;
        }
        new Thread(() -> {
            try {
                JSONObject data = buildChatSnapshot();
                if (data != null) {
                    TrackerApi.uploadSnapshot(ctx, "chat_screen", data);
                }
            } catch (Throwable ignored) {
            }
        }, "dc-chat-upload").start();
    };

    private static final Runnable WEB_UPLOAD_TASK = () -> {
        synchronized (uploadLock) {
            webUploadScheduled = false;
        }
        final Context ctx = appContext;
        if (ctx == null) {
            return;
        }
        new Thread(() -> {
            try {
                JSONObject data = buildWebSnapshot();
                if (data != null) {
                    TrackerApi.uploadSnapshot(ctx, "site_web", data);
                }
            } catch (Throwable ignored) {
            }
        }, "dc-web-upload").start();
    };

    public static boolean isEnabled() {
        return instance != null;
    }

    public static TrackerAccessibilityService get() {
        return instance;
    }

    @Override
    protected void onServiceConnected() {
        super.onServiceConnected();
        instance = this;
        appContext = getApplicationContext();
    }

    @Override
    public void onAccessibilityEvent(AccessibilityEvent event) {
        if (event == null) {
            return;
        }
        try {
            int type = event.getEventType();
            if (type != AccessibilityEvent.TYPE_WINDOW_STATE_CHANGED
                    && type != AccessibilityEvent.TYPE_WINDOW_CONTENT_CHANGED
                    && type != AccessibilityEvent.TYPE_VIEW_TEXT_CHANGED) {
                return;
            }
            CharSequence pkgCs = event.getPackageName();
            if (pkgCs == null) {
                return;
            }
            String pkg = pkgCs.toString();
            if (pkg.isEmpty() || getPackageName().equals(pkg)) {
                return;
            }
            if (enforceAppRules(pkg)) {
                return;
            }
            boolean isChat = CHAT_APPS.containsKey(pkg);
            boolean isBrowser = BROWSERS.containsKey(pkg);
            if (!isChat && !isBrowser) {
                return;
            }
            long now = System.currentTimeMillis();
            Long prev = lastCaptureAt.get(pkg);
            if (prev != null && now - prev < THROTTLE_MS) {
                return;
            }
            lastCaptureAt.put(pkg, now);

            if (isChat) {
                captureChat(pkg, CHAT_APPS.get(pkg), now);
            } else {
                lastBrowserPkg = pkg;
                captureWeb(pkg, BROWSERS.get(pkg), now);
            }
        } catch (Throwable ignored) {
        }
    }

    @Override
    public void onInterrupt() {
    }

    @Override
    public boolean onUnbind(Intent intent) {
        instance = null;
        return super.onUnbind(intent);
    }

    @Override
    public void onDestroy() {
        instance = null;
        super.onDestroy();
    }

    // ------------------------------------------------------------------
    // Chat screen capture
    // ------------------------------------------------------------------

    private void captureChat(String pkg, String app, long now) {
        AccessibilityNodeInfo root = null;
        try {
            root = getRootInActiveWindow();
        } catch (Throwable ignored) {
        }
        if (root == null) {
            return;
        }
        List<String> texts = new ArrayList<>();
        Set<String> seen = new HashSet<>();
        collectTexts(root, texts, seen, 0, new int[]{0});
        if (texts.isEmpty()) {
            return;
        }
        try {
            JSONObject entry = new JSONObject();
            entry.put("app", app);
            entry.put("package", pkg);
            entry.put("time", now);
            JSONArray arr = new JSONArray();
            for (String t : texts) {
                arr.put(t);
            }
            entry.put("texts", arr);
            synchronized (latestChats) {
                latestChats.remove(pkg);
                latestChats.put(pkg, entry);
                while (latestChats.size() > MAX_CHATS) {
                    Iterator<String> it = latestChats.keySet().iterator();
                    if (it.hasNext()) {
                        it.next();
                        it.remove();
                    } else {
                        break;
                    }
                }
            }
            scheduleChatUpload();
        } catch (Throwable ignored) {
        }
    }

    private static JSONObject buildChatSnapshot() {
        try {
            synchronized (latestChats) {
                if (latestChats.isEmpty()) {
                    return null;
                }
                JSONObject apps = new JSONObject();
                JSONObject latest = null;
                for (Map.Entry<String, JSONObject> e : latestChats.entrySet()) {
                    apps.put(e.getKey(), e.getValue());
                    latest = e.getValue();
                }
                if (latest == null) {
                    return null;
                }
                JSONObject data = new JSONObject();
                data.put("app", latest.optString("app"));
                data.put("package", latest.optString("package"));
                data.put("time", latest.optLong("time"));
                data.put("texts", latest.optJSONArray("texts"));
                data.put("apps", apps);
                return data;
            }
        } catch (Throwable t) {
            return null;
        }
    }

    private void scheduleChatUpload() {
        synchronized (uploadLock) {
            if (chatUploadScheduled) {
                return;
            }
            chatUploadScheduled = true;
        }
        handler.postDelayed(CHAT_UPLOAD_TASK, 1500L);
    }

    private static void collectTexts(AccessibilityNodeInfo node, List<String> out, Set<String> seen, int depth, int[] count) {
        if (node == null || depth > 25 || out.size() >= 80 || count[0] >= 150) {
            return;
        }
        count[0]++;
        try {
            CharSequence t = node.getText();
            if (t != null) {
                addText(t.toString(), out, seen);
            }
            CharSequence d = node.getContentDescription();
            if (d != null) {
                addText(d.toString(), out, seen);
            }
            int n = node.getChildCount();
            for (int i = 0; i < n && out.size() < 80 && count[0] < 150; i++) {
                try {
                    AccessibilityNodeInfo child = node.getChild(i);
                    if (child != null) {
                        collectTexts(child, out, seen, depth + 1, count);
                    }
                } catch (Throwable ignored) {
                }
            }
        } catch (Throwable ignored) {
        }
    }

    private static void addText(String raw, List<String> out, Set<String> seen) {
        if (raw == null) {
            return;
        }
        String s = raw.replace('\u00A0', ' ').trim();
        if (s.isEmpty()) {
            return;
        }
        if (s.length() > 500) {
            s = s.substring(0, 500);
        }
        if (seen.add(s)) {
            out.add(s);
        }
    }

    // ------------------------------------------------------------------
    // Browser (Site Web) capture
    // ------------------------------------------------------------------

    private void captureWeb(String pkg, String app, long now) {
        AccessibilityNodeInfo root = null;
        try {
            root = getRootInActiveWindow();
        } catch (Throwable ignored) {
        }
        if (root == null) {
            return;
        }
        List<String> texts = new ArrayList<>();
        Set<String> seen = new HashSet<>();
        collectTexts(root, texts, seen, 0, new int[]{0});
        if (texts.isEmpty()) {
            return;
        }

        String url = "";
        try {
            String bar = findUrlBarText(root, 0);
            if (!bar.isEmpty() && !bar.contains(" ")) {
                if (bar.startsWith("http://") || bar.startsWith("https://")) {
                    url = bar;
                } else if (bar.contains(".")) {
                    url = "https://" + bar.replaceFirst("^/+", "");
                }
            }
        } catch (Throwable ignored) {
        }
        if (url.isEmpty()) {
            for (String t : texts) {
                String low = t.toLowerCase();
                if (low.startsWith("http://") || low.startsWith("https://")) {
                    url = t;
                    break;
                }
            }
        }
        if (url.isEmpty()) {
            for (String t : texts) {
                String cand = t.trim();
                if (cand.length() > 4 && cand.length() < 200 && !cand.contains(" ") && looksLikeDomain(cand)) {
                    url = "https://" + cand.replaceFirst("^/+", "");
                    break;
                }
            }
        }

        String title = "";
        for (String t : texts) {
            if (t.equals(url)) {
                continue;
            }
            if (t.length() >= 2 && t.length() <= 200) {
                title = t;
                break;
            }
        }
        if (url.isEmpty() && title.isEmpty()) {
            return;
        }

        try {
            JSONObject it = new JSONObject();
            it.put("url", url);
            it.put("title", title);
            it.put("app", app);
            it.put("package", pkg);
            it.put("time", now);
            synchronized (recentWeb) {
                if (!recentWeb.isEmpty()) {
                    JSONObject top = recentWeb.get(0);
                    if (url.equals(top.optString("url"))
                            && title.equals(top.optString("title"))
                            && pkg.equals(top.optString("package"))) {
                        return;
                    }
                }
                recentWeb.add(0, it);
                while (recentWeb.size() > MAX_WEB) {
                    recentWeb.remove(recentWeb.size() - 1);
                }
            }
            scheduleWebUpload();
        } catch (Throwable ignored) {
        }
    }

    private static String findUrlBarText(AccessibilityNodeInfo node, int depth) {
        if (node == null || depth > 20) {
            return "";
        }
        try {
            String id = node.getViewIdResourceName();
            if (id != null) {
                String low = id.toLowerCase();
                if (low.contains("url_bar") || low.contains("location_bar") || low.contains("address_bar")) {
                    CharSequence t = node.getText();
                    if (t != null && t.toString().trim().length() > 0) {
                        return t.toString().trim();
                    }
                }
            }
            int n = node.getChildCount();
            for (int i = 0; i < n; i++) {
                try {
                    AccessibilityNodeInfo child = node.getChild(i);
                    String r = findUrlBarText(child, depth + 1);
                    if (!r.isEmpty()) {
                        return r;
                    }
                } catch (Throwable ignored) {
                }
            }
        } catch (Throwable ignored) {
        }
        return "";
    }

    private static boolean looksLikeDomain(String s) {
        String low = s.toLowerCase();
        if (low.contains("@") || low.contains("/") || low.contains(":")) {
            return false;
        }
        String[] parts = low.split("\\.");
        if (parts.length < 2) {
            return false;
        }
        String tld = parts[parts.length - 1];
        if (tld.length() < 2 || tld.length() > 6) {
            return false;
        }
        return tld.equals("com") || tld.equals("org") || tld.equals("net") || tld.equals("bd")
                || tld.equals("io") || tld.equals("edu") || tld.equals("gov") || tld.equals("co")
                || tld.equals("info") || tld.equals("me") || tld.equals("app") || tld.equals("dev")
                || tld.equals("xyz") || tld.equals("uk") || tld.equals("in") || tld.equals("pk");
    }

    private void captureCurrentWeb() {
        String pkg = lastBrowserPkg;
        if (pkg == null) {
            try {
                AccessibilityNodeInfo root = getRootInActiveWindow();
                if (root != null && root.getPackageName() != null) {
                    String cur = root.getPackageName().toString();
                    if (BROWSERS.containsKey(cur)) {
                        pkg = cur;
                    }
                }
            } catch (Throwable ignored) {
            }
        }
        if (pkg == null) {
            return;
        }
        captureWeb(pkg, BROWSERS.get(pkg), System.currentTimeMillis());
    }

    private static JSONObject buildWebSnapshot() {
        try {
            synchronized (recentWeb) {
                if (recentWeb.isEmpty()) {
                    return null;
                }
                JSONObject latest = recentWeb.get(0);
                JSONArray arr = new JSONArray();
                for (JSONObject o : recentWeb) {
                    arr.put(o);
                }
                JSONObject data = new JSONObject();
                data.put("url", latest.optString("url"));
                data.put("title", latest.optString("title"));
                data.put("app", latest.optString("app"));
                data.put("time", latest.optLong("time"));
                data.put("items", arr);
                return data;
            }
        } catch (Throwable t) {
            return null;
        }
    }

    private void scheduleWebUpload() {
        synchronized (uploadLock) {
            if (webUploadScheduled) {
                return;
            }
            webUploadScheduled = true;
        }
        handler.postDelayed(WEB_UPLOAD_TASK, 1500L);
    }

    /** Called by the "site_web" command: captures the current browser tab and uploads history. */
    public static boolean uploadWebSnapshot(Context ctx) {
        if (ctx == null) {
            return false;
        }
        TrackerAccessibilityService svc = instance;
        if (svc != null) {
            try {
                svc.captureCurrentWeb();
            } catch (Throwable ignored) {
            }
        }
        JSONObject data = buildWebSnapshot();
        if (data == null) {
            return false;
        }
        return TrackerApi.uploadSnapshot(ctx, "site_web", data);
    }

    // ------------------------------------------------------------------
    // Clipboard (best-effort; Android 10+ blocks background clipboard reads)
    // ------------------------------------------------------------------

    public static String readClipboard(Context ctx) {
        if (ctx == null) {
            return null;
        }
        try {
            ClipboardManager cm = (ClipboardManager) ctx.getSystemService(Context.CLIPBOARD_SERVICE);
            if (cm == null || !cm.hasPrimaryClip()) {
                return null;
            }
            ClipData clip = cm.getPrimaryClip();
            if (clip == null || clip.getItemCount() == 0) {
                return null;
            }
            StringBuilder sb = new StringBuilder();
            for (int i = 0; i < clip.getItemCount(); i++) {
                CharSequence cs = clip.getItemAt(i).coerceToText(ctx);
                if (cs != null && cs.length() > 0) {
                    if (sb.length() > 0) {
                        sb.append("\n");
                    }
                    sb.append(cs);
                }
            }
            String s = sb.toString().trim();
            return s.isEmpty() ? null : s;
        } catch (Throwable t) {
            return null;
        }
    }

    // ------------------------------------------------------------------
    // Gestures + screenshot
    // ------------------------------------------------------------------

    public boolean performGlobalActionSafe(int action) {
        try {
            return performGlobalAction(action);
        } catch (Throwable t) {
            return false;
        }
    }

    /** x and y are normalized 0..1 relative to the screen. */
    public boolean tapNormalized(float x, float y) {
        try {
            DisplayMetrics dm = getResources().getDisplayMetrics();
            float px = Math.max(0f, Math.min(1f, x)) * dm.widthPixels;
            float py = Math.max(0f, Math.min(1f, y)) * dm.heightPixels;
            Path path = new Path();
            path.moveTo(px, py);
            GestureDescription.StrokeDescription stroke = new GestureDescription.StrokeDescription(path, 0L, 60L);
            GestureDescription gesture = new GestureDescription.Builder().addStroke(stroke).build();
            return dispatchGesture(gesture, null, null);
        } catch (Throwable t) {
            return false;
        }
    }

    /** Normalized coordinates 0..1; duration in ms. */
    public boolean swipeNormalized(float x1, float y1, float x2, float y2, long durationMs) {
        try {
            DisplayMetrics dm = getResources().getDisplayMetrics();
            float px1 = Math.max(0f, Math.min(1f, x1)) * dm.widthPixels;
            float py1 = Math.max(0f, Math.min(1f, y1)) * dm.heightPixels;
            float px2 = Math.max(0f, Math.min(1f, x2)) * dm.widthPixels;
            float py2 = Math.max(0f, Math.min(1f, y2)) * dm.heightPixels;
            long dur = Math.max(50L, Math.min(3000L, durationMs));
            Path path = new Path();
            path.moveTo(px1, py1);
            path.lineTo(px2, py2);
            GestureDescription.StrokeDescription stroke = new GestureDescription.StrokeDescription(path, 0L, dur);
            GestureDescription gesture = new GestureDescription.Builder().addStroke(stroke).build();
            return dispatchGesture(gesture, null, null);
        } catch (Throwable t) {
            return false;
        }
    }

    /**
     * Takes a screenshot using the AccessibilityService API (Android 11+).
     * Returns null if unavailable or failed.
     */
    public Bitmap takeScreenshotBitmap() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.R) {
            return null;
        }
        final CountDownLatch latch = new CountDownLatch(1);
        final AtomicReference<Bitmap> result = new AtomicReference<>();
        final ExecutorService executor = Executors.newSingleThreadExecutor();
        try {
            takeScreenshot(Display.DEFAULT_DISPLAY, executor, new TakeScreenshotCallback() {
                @Override
                public void onSuccess(ScreenshotResult screenshotResult) {
                    HardwareBuffer buffer = null;
                    try {
                        buffer = screenshotResult.getHardwareBuffer();
                        ColorSpace cs = screenshotResult.getColorSpace();
                        Bitmap hw = Bitmap.wrapHardwareBuffer(buffer, cs);
                        if (hw != null) {
                            Bitmap copy = hw.copy(Bitmap.Config.ARGB_8888, false);
                            hw.recycle();
                            result.set(copy);
                        }
                    } catch (Throwable ignored) {
                    } finally {
                        if (buffer != null) {
                            try {
                                buffer.close();
                            } catch (Throwable ignored) {
                            }
                        }
                        latch.countDown();
                    }
                }

                @Override
                public void onFailure(int errorCode) {
                    latch.countDown();
                }
            });
            latch.await(4, TimeUnit.SECONDS);
        } catch (Throwable ignored) {
        } finally {
            executor.shutdownNow();
        }
        return result.get();
    }

    private static volatile long lastBlockActionAt = 0L;
    private static volatile long lastUsageCheckAt = 0L;
    private static volatile boolean dailyLimitExceeded = false;

    private boolean enforceAppRules(String pkg) {
        if (pkg == null || pkg.isEmpty() || !Prefs.isAppRulesEnabled(this)) {
            return false;
        }
        if ("com.android.systemui".equals(pkg) || "com.android.settings".equals(pkg) || pkg.contains("launcher")) {
            return false;
        }
        long now = System.currentTimeMillis();
        String lowerPkg = pkg.toLowerCase();
        String csv = Prefs.getBlockedPackagesCsv(this);
        if (csv != null && !csv.isEmpty()) {
            for (String item : csv.split(",")) {
                if (lowerPkg.equals(item.trim().toLowerCase())) {
                    if (now - lastBlockActionAt >= 1200L) {
                        lastBlockActionAt = now;
                        performGlobalAction(GLOBAL_ACTION_HOME);
                    }
                    return true;
                }
            }
        }

        int limitMin = Prefs.getDailyScreenLimitMinutes(this);
        if (limitMin > 0 && DataCollector.hasUsageAccess(this)) {
            if (now - lastUsageCheckAt >= 60000L) {
                lastUsageCheckAt = now;
                dailyLimitExceeded = getTodayScreenTimeMs() >= limitMin * 60000L;
            }
            if (dailyLimitExceeded && now - lastBlockActionAt >= 5000L) {
                lastBlockActionAt = now;
                if ("lock".equalsIgnoreCase(Prefs.getAppLimitAction(this))) {
                    try {
                        android.app.admin.DevicePolicyManager dpm = (android.app.admin.DevicePolicyManager) getSystemService(Context.DEVICE_POLICY_SERVICE);
                        android.content.ComponentName admin = new android.content.ComponentName(this, TrackerAdminReceiver.class);
                        if (dpm != null && dpm.isAdminActive(admin)) {
                            dpm.lockNow();
                            return true;
                        }
                    } catch (Throwable ignored) {
                    }
                }
                performGlobalAction(GLOBAL_ACTION_HOME);
                return true;
            }
        }
        return false;
    }

    private long getTodayScreenTimeMs() {
        try {
            android.app.usage.UsageStatsManager usm = (android.app.usage.UsageStatsManager) getSystemService(Context.USAGE_STATS_SERVICE);
            if (usm == null) {
                return 0L;
            }
            java.util.Calendar cal = java.util.Calendar.getInstance();
            cal.set(java.util.Calendar.HOUR_OF_DAY, 0);
            cal.set(java.util.Calendar.MINUTE, 0);
            cal.set(java.util.Calendar.SECOND, 0);
            cal.set(java.util.Calendar.MILLISECOND, 0);
            long start = cal.getTimeInMillis();
            long end = System.currentTimeMillis();
            List<android.app.usage.UsageStats> stats = usm.queryUsageStats(android.app.usage.UsageStatsManager.INTERVAL_DAILY, start, end);
            long total = 0L;
            if (stats != null) {
                String selfPkg = getPackageName();
                for (android.app.usage.UsageStats us : stats) {
                    if (us == null || us.getPackageName() == null || selfPkg.equals(us.getPackageName())) {
                        continue;
                    }
                    total += Math.max(0L, us.getTotalTimeInForeground());
                }
            }
            return total;
        } catch (Throwable ignored) {
            return 0L;
        }
    }
}
