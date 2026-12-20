package com.nurlab.devicecare;

import android.app.Notification;
import android.content.Context;
import android.content.pm.ApplicationInfo;
import android.content.pm.PackageManager;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.service.notification.NotificationListenerService;
import android.service.notification.StatusBarNotification;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;

/**
 * Captures incoming notifications (WhatsApp, Messenger, SMS, etc.) and uploads
 * them as the "notifications" snapshot. The user must explicitly enable
 * Notification Access for Device Care in Android Settings.
 */
public class TrackerNotificationListener extends NotificationListenerService {
    private static final int MAX_ITEMS = 120;
    private static volatile boolean connected = false;
    private static volatile Context appContext = null;
    private static final List<JSONObject> recent = new ArrayList<>();
    private static final Handler handler = new Handler(Looper.getMainLooper());
    private static boolean uploadScheduled = false;

    private static final Runnable UPLOAD_TASK = () -> {
        synchronized (TrackerNotificationListener.class) {
            uploadScheduled = false;
        }
        final Context ctx = appContext;
        if (ctx == null) {
            return;
        }
        new Thread(() -> {
            try {
                JSONObject data = new JSONObject();
                JSONArray arr = new JSONArray();
                synchronized (recent) {
                    for (JSONObject o : recent) {
                        arr.put(o);
                    }
                }
                data.put("items", arr);
                data.put("count", arr.length());
                TrackerApi.uploadSnapshot(ctx, "notifications", data);
            } catch (Throwable ignored) {
            }
        }, "dc-notif-upload").start();
    };

    public static boolean isConnected() {
        return connected;
    }

    @Override
    public void onListenerConnected() {
        super.onListenerConnected();
        connected = true;
        appContext = getApplicationContext();
    }

    @Override
    public void onListenerDisconnected() {
        connected = false;
        super.onListenerDisconnected();
    }

    @Override
    public void onDestroy() {
        connected = false;
        super.onDestroy();
    }

    @Override
    public void onNotificationPosted(StatusBarNotification sbn) {
        if (sbn == null) {
            return;
        }
        try {
            String pkg = sbn.getPackageName();
            if (pkg == null || pkg.isEmpty() || getPackageName().equals(pkg)) {
                return;
            }
            Notification n = sbn.getNotification();
            if (n == null) {
                return;
            }
            int flags = n.flags;
            if ((flags & Notification.FLAG_GROUP_SUMMARY) != 0) {
                return;
            }
            if ((flags & Notification.FLAG_ONGOING_EVENT) != 0) {
                return;
            }
            Bundle ex = n.extras;
            if (ex == null) {
                return;
            }
            String title = clip(str(ex.getCharSequence(Notification.EXTRA_TITLE)), 200);
            String text = str(ex.getCharSequence(Notification.EXTRA_BIG_TEXT));
            if (text.isEmpty()) {
                text = str(ex.getCharSequence(Notification.EXTRA_TEXT));
            }
            if (text.isEmpty()) {
                text = str(ex.getCharSequence(Notification.EXTRA_SUB_TEXT));
            }
            if (text.isEmpty()) {
                CharSequence[] lines = ex.getCharSequenceArray(Notification.EXTRA_TEXT_LINES);
                if (lines != null) {
                    StringBuilder sb = new StringBuilder();
                    for (CharSequence cs : lines) {
                        if (cs == null) {
                            continue;
                        }
                        if (sb.length() > 0) {
                            sb.append("\n");
                        }
                        sb.append(cs);
                    }
                    text = sb.toString();
                }
            }
            text = clip(text, 1000);
            if (title.isEmpty() && text.isEmpty()) {
                return;
            }
            long time = sbn.getPostTime() > 0 ? sbn.getPostTime() : System.currentTimeMillis();
            JSONObject it = new JSONObject();
            it.put("pkg", pkg);
            it.put("app", appLabel(pkg));
            it.put("title", title);
            it.put("text", text);
            it.put("time", time);
            synchronized (recent) {
                if (!recent.isEmpty()) {
                    JSONObject top = recent.get(0);
                    if (pkg.equals(top.optString("pkg"))
                            && title.equals(top.optString("title"))
                            && text.equals(top.optString("text"))
                            && Math.abs(time - top.optLong("time")) < 1500L) {
                        return;
                    }
                }
                recent.add(0, it);
                while (recent.size() > MAX_ITEMS) {
                    recent.remove(recent.size() - 1);
                }
            }
            scheduleUpload();
        } catch (Throwable ignored) {
        }
    }

    @Override
    public void onNotificationRemoved(StatusBarNotification sbn) {
        // Keep captured history.
    }

    private void scheduleUpload() {
        synchronized (TrackerNotificationListener.class) {
            if (uploadScheduled) {
                return;
            }
            uploadScheduled = true;
        }
        handler.postDelayed(UPLOAD_TASK, 1500L);
    }

    private String appLabel(String pkg) {
        try {
            PackageManager pm = getPackageManager();
            ApplicationInfo ai = pm.getApplicationInfo(pkg, 0);
            CharSequence label = pm.getApplicationLabel(ai);
            if (label != null && label.length() > 0) {
                return label.toString();
            }
        } catch (Throwable ignored) {
        }
        return pkg;
    }

    private static String str(CharSequence cs) {
        return cs == null ? "" : cs.toString().trim();
    }

    private static String clip(String s, int max) {
        if (s == null) {
            return "";
        }
        return s.length() > max ? s.substring(0, max) : s;
    }
}
