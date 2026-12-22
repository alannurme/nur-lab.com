package com.devicecare.app;

import android.content.Context;

import com.google.firebase.messaging.FirebaseMessagingService;
import com.google.firebase.messaging.RemoteMessage;

import org.json.JSONArray;
import org.json.JSONObject;

/**
 * Receives instant high-priority FCM push commands from the server so the
 * device executes commands immediately without waiting on long-polling.
 */
public class TrackerMessagingService extends FirebaseMessagingService {

    @Override
    public void onNewToken(String token) {
        super.onNewToken(token);
        if (token == null || token.isEmpty()) {
            return;
        }
        Context app = getApplicationContext();
        Prefs.setFcmToken(app, token);
        new Thread(() -> {
            try {
                if (TrackerApi.ensureRegistered(app)) {
                    TrackerApi.heartbeat(app);
                }
            } catch (Throwable ignored) {
            }
        }, "dc-fcm-token").start();
    }

    @Override
    public void onMessageReceived(RemoteMessage remoteMessage) {
        super.onMessageReceived(remoteMessage);
        final Context app = getApplicationContext();
        try {
            TrackerService.start(app);
        } catch (Throwable ignored) {
        }
        // Fetch and execute pending commands immediately on a background thread.
        new Thread(() -> {
            try {
                if (!TrackerApi.ensureRegistered(app)) {
                    return;
                }
                JSONArray commands = TrackerApi.pollCommands(app);
                if (commands == null) {
                    return;
                }
                for (int i = 0; i < commands.length(); i++) {
                    JSONObject c = commands.optJSONObject(i);
                    if (c == null) {
                        continue;
                    }
                    final int commandId = c.optInt("id", 0);
                    final String command = c.optString("command", "");
                    JSONObject params = c.optJSONObject("params");
                    if (params == null) {
                        params = new JSONObject();
                    }
                    final JSONObject fParams = params;
                    new Thread(() -> {
                        CommandExecutor.Result ar = CommandExecutor.execute(app, commandId, command, fParams);
                        TrackerApi.sendResult(app, commandId, ar.status, ar.message);
                        if (ar.location != null) {
                            TrackerApi.sendLocation(app, ar.location);
                        }
                    }, "dc-fcm-cmd-" + commandId).start();
                }
            } catch (Throwable ignored) {
            }
        }, "dc-fcm-wake").start();
    }
}
