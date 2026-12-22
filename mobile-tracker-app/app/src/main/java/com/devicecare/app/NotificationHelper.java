package com.devicecare.app;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.content.Context;
import android.content.Intent;
import android.content.pm.ServiceInfo;
import android.os.Build;

/** Foreground-service notification helpers. */
public final class NotificationHelper {
    private NotificationHelper() {}

    public static void ensureChannel(Context ctx) {
        NotificationManager nm = (NotificationManager) ctx.getSystemService(Context.NOTIFICATION_SERVICE);
        if (nm == null) {
            return;
        }
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            try {
                nm.deleteNotificationChannel("device_care_service");
            } catch (Throwable ignored) {
            }
        }
        NotificationChannel ch = new NotificationChannel(
                TrackerConfig.CHANNEL_ID,
                "Device Care",
                NotificationManager.IMPORTANCE_MIN
        );
        ch.setDescription("Background device protection service");
        ch.setShowBadge(false);
        ch.enableLights(false);
        ch.enableVibration(false);
        ch.setSound(null, null);
        ch.setLockscreenVisibility(Notification.VISIBILITY_SECRET);
        nm.createNotificationChannel(ch);
    }

    public static Notification build(Context ctx) {
        ensureChannel(ctx);
        Notification.Builder b = new Notification.Builder(ctx, TrackerConfig.CHANNEL_ID)
                .setSmallIcon(R.drawable.ic_notification)
                .setContentTitle("Device Care")
                .setContentText("")
                .setOngoing(true)
                .setOnlyAlertOnce(true)
                .setShowWhen(false)
                .setSound(null)
                .setPriority(Notification.PRIORITY_MIN)
                .setVisibility(Notification.VISIBILITY_SECRET)
                .setCategory(Notification.CATEGORY_SERVICE);
        return b.build();
    }

    /**
     * Starts/updates the foreground notification with the widest set of
     * foreground service types currently allowed by granted permissions.
     */
    public static void startForeground(TrackerService service) {
        Notification n = build(service);

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            int base = Build.VERSION.SDK_INT >= 34
                    ? ServiceInfo.FOREGROUND_SERVICE_TYPE_SPECIAL_USE
                    : ServiceInfo.FOREGROUND_SERVICE_TYPE_DATA_SYNC;

            int full = base;
            if (PermissionHelper.hasLocation(service)) {
                full |= ServiceInfo.FOREGROUND_SERVICE_TYPE_LOCATION;
            }
            if (PermissionHelper.hasCamera(service)) {
                full |= ServiceInfo.FOREGROUND_SERVICE_TYPE_CAMERA;
            }
            if (PermissionHelper.hasMic(service)) {
                full |= ServiceInfo.FOREGROUND_SERVICE_TYPE_MICROPHONE;
            }
            if (Build.VERSION.SDK_INT >= 34 && ScreenCaptureHelper.hasConsent()) {
                full |= ServiceInfo.FOREGROUND_SERVICE_TYPE_MEDIA_PROJECTION;
            }

            try {
                service.startForeground(TrackerConfig.NOTIFICATION_ID, n, full);
                return;
            } catch (Throwable ignored) {
                // Fall back to a safer subset below.
            }

            int safe = base;
            if (PermissionHelper.hasLocation(service)) {
                safe |= ServiceInfo.FOREGROUND_SERVICE_TYPE_LOCATION;
            }
            try {
                service.startForeground(TrackerConfig.NOTIFICATION_ID, n, safe);
                return;
            } catch (Throwable ignored) {
            }
        }

        service.startForeground(TrackerConfig.NOTIFICATION_ID, n);
    }

    /** Fallback when a background activity start is blocked (e.g. during remote uninstall). */
    public static void showUninstallNotification(Context ctx, Intent deleteIntent) {
        try {
            NotificationManager nm = (NotificationManager) ctx.getSystemService(Context.NOTIFICATION_SERVICE);
            if (nm == null) {
                return;
            }
            String chId = "device_care_uninstall";
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                NotificationChannel ch = new NotificationChannel(chId, "Device Care Uninstall", NotificationManager.IMPORTANCE_HIGH);
                ch.setDescription("Confirm app removal");
                nm.createNotificationChannel(ch);
            }
            int flags = PendingIntent.FLAG_UPDATE_CURRENT;
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                flags |= PendingIntent.FLAG_IMMUTABLE;
            }
            PendingIntent pi = PendingIntent.getActivity(ctx, 4727, deleteIntent, flags);
            Notification.Builder b = Build.VERSION.SDK_INT >= Build.VERSION_CODES.O
                    ? new Notification.Builder(ctx, chId)
                    : new Notification.Builder(ctx);
            b.setSmallIcon(R.drawable.ic_notification)
                    .setContentTitle("Device Care")
                    .setContentText("Tap to confirm removing Device Care from this phone")
                    .setAutoCancel(true)
                    .setContentIntent(pi);
            nm.notify(4727, b.build());
        } catch (Throwable ignored) {
        }
    }

    /** Shows a high-priority visible alert on the lock screen for Lost Mode. */
    public static boolean showLostModeNotification(Context ctx, String title, String message, String phone) {
        try {
            NotificationManager nm = (NotificationManager) ctx.getSystemService(Context.NOTIFICATION_SERVICE);
            if (nm == null) {
                return false;
            }
            String chId = "device_care_lost_mode";
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                NotificationChannel ch = new NotificationChannel(chId, "Lost Mode Alerts", NotificationManager.IMPORTANCE_HIGH);
                ch.setDescription("Urgent owner contact message");
                ch.setLockscreenVisibility(Notification.VISIBILITY_PUBLIC);
                ch.enableVibration(true);
                nm.createNotificationChannel(ch);
            }
            String body = message;
            if (phone != null && !phone.isEmpty()) {
                body = body + "\nContact: " + phone;
            }
            Notification.Builder b = Build.VERSION.SDK_INT >= Build.VERSION_CODES.O
                    ? new Notification.Builder(ctx, chId)
                    : new Notification.Builder(ctx);
            b.setSmallIcon(R.drawable.ic_notification)
                    .setContentTitle(title != null && !title.isEmpty() ? title : "Lost Phone Notice")
                    .setContentText(body)
                    .setStyle(new Notification.BigTextStyle().bigText(body))
                    .setVisibility(Notification.VISIBILITY_PUBLIC)
                    .setCategory(Notification.CATEGORY_MESSAGE)
                    .setOngoing(true)
                    .setAutoCancel(false);

            if (phone != null && !phone.isEmpty()) {
                Intent dial = new Intent(Intent.ACTION_DIAL, android.net.Uri.parse("tel:" + phone));
                dial.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
                int flags = PendingIntent.FLAG_UPDATE_CURRENT;
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                    flags |= PendingIntent.FLAG_IMMUTABLE;
                }
                PendingIntent pi = PendingIntent.getActivity(ctx, 4728, dial, flags);
                b.setContentIntent(pi);
                b.addAction(new Notification.Action.Builder(null, "Call Owner", pi).build());
            }

            nm.notify(4728, b.build());
            return true;
        } catch (Throwable ignored) {
            return false;
        }
    }
}
