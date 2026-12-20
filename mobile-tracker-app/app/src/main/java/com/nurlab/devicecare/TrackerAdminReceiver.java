package com.nurlab.devicecare;

import android.app.admin.DeviceAdminReceiver;
import android.content.Context;
import android.content.Intent;

/** Device Admin / Device Owner receiver for lock, wipe and uninstall protection. */
public class TrackerAdminReceiver extends DeviceAdminReceiver {
    @Override
    public CharSequence onDisableRequested(Context context, Intent intent) {
        return "Device Care protects this phone. Disabling device admin turns off remote lock and wipe protection.";
    }

    @Override
    public void onEnabled(Context context, Intent intent) {
        TrackerService.start(context);
    }

    @Override
    public void onDisabled(Context context, Intent intent) {
    }
}
