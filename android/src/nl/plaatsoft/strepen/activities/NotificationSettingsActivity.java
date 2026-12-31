/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.util.Map;

import android.Manifest;
import android.app.NotificationManager;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.os.Build;
import android.os.Bundle;
import android.provider.Settings;
import android.view.View;
import android.widget.Switch;
import android.widget.TextView;
import androidx.activity.result.ActivityResultLauncher;
import androidx.activity.result.contract.ActivityResultContracts;

import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.android.material.Snackbar;
import nl.plaatsoft.strepen.Push;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.UserEdit;
import nl.plaatsoft.strepen.models.User;

import org.jspecify.annotations.Nullable;

public class NotificationSettingsActivity extends BaseActivity {
    private static final String[] FIELDS = {"notify_new_posts", "notify_low_balance", "notify_new_deposits",
        "notify_new_transactions", "notify_by_push", "notify_by_email"};
    private static final int[] BUTTONS = {R.id.notification_settings_new_posts_button,
        R.id.notification_settings_low_balance_button, R.id.notification_settings_new_deposits_button,
        R.id.notification_settings_new_transactions_button, R.id.notification_settings_by_push_button,
        R.id.notification_settings_by_email_button};
    private static final int[] SWITCHES = {R.id.notification_settings_new_posts_switch,
        R.id.notification_settings_low_balance_switch, R.id.notification_settings_new_deposits_switch,
        R.id.notification_settings_new_transactions_switch, R.id.notification_settings_by_push_switch,
        R.id.notification_settings_by_email_switch};

    private final ActivityResultLauncher<String> pushPermissionLauncher =
        registerForActivityResult(new ActivityResultContracts.RequestPermission(), this::onPushPermissionResult);
    private View pushButton;
    private Switch pushSwitch;
    private TextView pushStatusLabel;
    private boolean isPushUnavailable;

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_notification_settings);
        EdgeToEdgeUtils.applyWindowInsets(getWindow(), findViewById(R.id.notification_settings_scroll));
        findViewById(R.id.notification_settings_back_button).setOnClickListener(view -> finish());
        pushButton = findViewById(R.id.notification_settings_by_push_button);
        pushSwitch = findViewById(R.id.notification_settings_by_push_switch);
        pushStatusLabel = findViewById(R.id.notification_settings_by_push_status_label);
        // Push notifications only work when the app is built with a Firebase project
        pushButton.setVisibility(Push.isEnabled() ? View.VISIBLE : View.GONE);
        isPushUnavailable = Push.isEnabled() && !Push.isAvailable(this);

        api.loadUser(false,
            user
            -> {
                boolean[] values = {user.notifyNewPosts, user.notifyLowBalance, user.notifyNewDeposits,
                    user.notifyNewTransactions, user.notifyByPush, user.notifyByEmail};
                for (var i = 0; i < FIELDS.length; i++) {
                    Switch notifySwitch = findViewById(SWITCHES[i]);
                    notifySwitch.setChecked(values[i]);
                    var button = findViewById(BUTTONS[i]);
                    var field = FIELDS[i];
                    button.setOnClickListener(view -> save(button, notifySwitch, field));
                }
                // Push notifications must be allowed on this device before turning them on, turning off always works
                pushButton.setOnClickListener(view -> {
                    if (pushSwitch.isChecked() || arePushNotificationsAllowed())
                        save(pushButton, pushSwitch, "notify_by_push");
                    else
                        allowPushNotifications();
                });
                updatePushStatus();
            },
            exception -> {});
    }

    @Override
    protected void onResume() {
        super.onResume();
        // The notifications can be allowed in the system settings while this page is in the background
        updatePushStatus();
    }

    private void onPushPermissionResult(boolean isGranted) {
        if (isGranted) {
            save(pushButton, pushSwitch, "notify_by_push");
        } else if (!shouldShowRequestPermissionRationale(Manifest.permission.POST_NOTIFICATIONS)) {
            // The permission dialog isn't shown anymore, so only the system settings can allow the notifications
            openNotificationSettings();
        }
    }

    // Saves the opposite value of a switch, the switch only changes when the server saved the new value
    private void save(View button, Switch notifySwitch, String field) {
        UserEdit.submit(button,
            api.request("POST", UserEdit.path(api), Map.of(field, String.valueOf(!notifySwitch.isChecked()))), Map.of(),
            (User user) -> {
                notifySwitch.toggle();
                updatePushStatus();
                Snackbar.make(button, R.string.saved_message, Snackbar.LENGTH_SHORT).show();
            });
    }

    private boolean arePushNotificationsAllowed() {
        return getSystemService(NotificationManager.class).areNotificationsEnabled();
    }

    private void allowPushNotifications() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU
            && checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED)
            pushPermissionLauncher.launch(Manifest.permission.POST_NOTIFICATIONS);
        else
            openNotificationSettings();
    }

    private void openNotificationSettings() {
        startActivity(new Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS)
                .putExtra(Settings.EXTRA_APP_PACKAGE, getPackageName()));
    }

    // An unavailable push row is disabled like a Material 3 list item, with the reason as supporting text
    private void updatePushStatus() {
        pushButton.setEnabled(!isPushUnavailable);
        pushButton.setAlpha(isPushUnavailable ? 0.38f : 1f);
        if (isPushUnavailable) {
            pushSwitch.setChecked(false);
            pushStatusLabel.setText(R.string.settings_notify_by_push_unavailable);
            pushStatusLabel.setVisibility(View.VISIBLE);
        } else {
            pushStatusLabel.setText(R.string.settings_notify_by_push_blocked);
            pushStatusLabel.setVisibility(
                pushSwitch.isChecked() && !arePushNotificationsAllowed() ? View.VISIBLE : View.GONE);
        }
    }
}
