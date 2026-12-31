/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen;

import java.util.Map;

import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.content.Context;
import android.util.Log;

import com.google.android.gms.common.ConnectionResult;
import com.google.android.gms.common.GoogleApiAvailability;
import com.google.firebase.FirebaseApp;
import com.google.firebase.FirebaseOptions;
import com.google.firebase.messaging.FirebaseMessaging;

// Push notifications with Firebase Cloud Messaging, only when the .env file has a Firebase project.
// The deprecated token API is used, because the Firebase library of the server can't send to installation ids yet
@SuppressWarnings("deprecation")
public class Push {
    public static final String CHANNEL_ID = "notifications";

    private Push() {}

    public static boolean isEnabled() {
        return !Config.FIREBASE_APP_ID.isEmpty();
    }

    public static void init(Context context) {
        if (!isEnabled())
            return;
        FirebaseApp.initializeApp(context,
            new FirebaseOptions.Builder()
                .setApplicationId(Config.FIREBASE_APP_ID)
                .setApiKey(Config.FIREBASE_API_KEY)
                .setProjectId(Config.FIREBASE_PROJECT_ID)
                .setGcmSenderId(Config.FIREBASE_SENDER_ID)
                .build());
        context.getSystemService(NotificationManager.class)
            .createNotificationChannel(new NotificationChannel(
                CHANNEL_ID, context.getString(R.string.push_channel_name), NotificationManager.IMPORTANCE_DEFAULT));
    }

    // Push notifications need Google Play services or microG, which presents itself as Google Play services
    public static boolean isAvailable(Context context) {
        return GoogleApiAvailability.getInstance().isGooglePlayServicesAvailable(context) == ConnectionResult.SUCCESS;
    }

    // Send the token of this device to the server, which sends the notifications of the user to it
    public static void register(Context context) {
        if (isEnabled() && Api.get(context).isLoggedIn()) {
            FirebaseMessaging.getInstance()
                .getToken()
                .addOnSuccessListener(token -> sendToken(context, token))
                .addOnFailureListener(exception -> Log.e(context.getPackageName(), "Can't get push token", exception));
        }
    }

    // The token is sent on every resume, so a failed send or a token the server removed is registered again
    public static void sendToken(Context context, String token) {
        var api = Api.get(context);
        if (!api.isLoggedIn())
            return;
        var settings = new Settings(context.getApplicationContext());
        var userId = api.getUserId();
        api.request("POST", "users/" + userId + "/fcm-token", Map.of("fcm_token", token))
            .then(
                data
                -> {
                    if (api.getUserId() == userId)
                        settings.setPushToken(token);
                },
                exception -> Log.e(context.getPackageName(), "Can't send push token", exception))
            .fetch();
    }

    // Mark a notification as read and remove its push notification, which has its id as tag
    public static void read(Context context, String notificationId) {
        var api = Api.get(context);
        api.request("notifications/" + notificationId + "/read").then(data -> {}, exception -> {}).fetch();
        context.getSystemService(NotificationManager.class).cancel(notificationId, 0);
    }

    // The old token stops working, the server removes it when sending to it fails
    public static void unregister() {
        if (isEnabled())
            FirebaseMessaging.getInstance().deleteToken();
    }
}
