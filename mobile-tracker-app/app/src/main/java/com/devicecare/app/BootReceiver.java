package com.devicecare.app;

import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;

/** Starts the tracking service after boot or app update. */
public class BootReceiver extends BroadcastReceiver {
    @Override
    public void onReceive(Context context, Intent intent) {
        if (android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.N) {
            android.os.UserManager um = (android.os.UserManager) context.getSystemService(Context.USER_SERVICE);
            if (um != null && !um.isUserUnlocked()) {
                return;
            }
        }
        TrackerService.start(context);
        if (!TrackerService.preventRestart) {
            WatchdogReceiver.schedule(context);
        }
    }
}
