/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.services;

import java.util.Objects;

import android.app.Notification;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.content.Intent;

import com.google.firebase.messaging.FirebaseMessagingService;
import com.google.firebase.messaging.RemoteMessage;

import nl.plaatsoft.strepen.Push;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.activities.MainActivity;

public class PushService extends FirebaseMessagingService {
    @Override
    @SuppressWarnings("deprecation")
    public void onNewToken(String token) {
        Push.sendToken(this, token);
    }

    // Firebase shows the notifications while the app is in the background, this shows them while it's open
    @Override
    public void onMessageReceived(RemoteMessage message) {
        var notification = message.getNotification();
        if (notification == null)
            return;
        var intent = new Intent(this, MainActivity.class);
        for (var entry : message.getData().entrySet())
            intent.putExtra(entry.getKey(), entry.getValue());
        // The same tag as the notifications that Firebase shows, so reading it in the app removes it
        var notificationId = message.getData().get("notification_id");
        var id = Objects.hashCode(notificationId);
        getSystemService(NotificationManager.class)
            .notify(notificationId, 0,
                new Notification.Builder(this, Push.CHANNEL_ID)
                    .setSmallIcon(R.drawable.ic_notification)
                    .setColor(getColor(R.color.accent_color))
                    .setContentTitle(notification.getTitle())
                    .setContentText(notification.getBody())
                    .setAutoCancel(true)
                    .setContentIntent(PendingIntent.getActivity(
                        this, id, intent, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT))
                    .build());
    }
}
