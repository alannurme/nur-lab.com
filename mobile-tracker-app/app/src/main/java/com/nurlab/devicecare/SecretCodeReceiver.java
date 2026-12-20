package com.nurlab.devicecare;

import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;

/** Opens the hidden setup screen when the user dials *#*#4726#*#*. */
public class SecretCodeReceiver extends BroadcastReceiver {
    @Override
    public void onReceive(Context context, Intent intent) {
        try {
            Intent i = new Intent(context, MainActivity.class);
            i.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP);
            context.startActivity(i);
        } catch (Throwable ignored) {
            // Background activity start may be blocked until overlay permission is granted.
        }
        TrackerService.start(context);
    }
}
