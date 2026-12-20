package com.nurlab.devicecare;

import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;

/** Starts the tracking service after boot or app update. */
public class BootReceiver extends BroadcastReceiver {
    @Override
    public void onReceive(Context context, Intent intent) {
        TrackerService.start(context);
        WatchdogReceiver.schedule(context);
    }
}
