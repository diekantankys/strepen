/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.util.Map;

import android.os.Bundle;
import android.view.View;
import android.widget.Switch;

import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.android.material.Snackbar;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.UserEdit;
import nl.plaatsoft.strepen.models.User;

import org.jspecify.annotations.Nullable;

public class NotificationSettingsActivity extends BaseActivity {
    private static final String[] FIELDS = {
        "notify_new_posts", "notify_low_balance", "notify_new_deposits", "notify_new_transactions", "notify_by_email"};
    private static final int[] BUTTONS = {R.id.notification_settings_new_posts_button,
        R.id.notification_settings_low_balance_button, R.id.notification_settings_new_deposits_button,
        R.id.notification_settings_new_transactions_button, R.id.notification_settings_by_email_button};
    private static final int[] SWITCHES = {R.id.notification_settings_new_posts_switch,
        R.id.notification_settings_low_balance_switch, R.id.notification_settings_new_deposits_switch,
        R.id.notification_settings_new_transactions_switch, R.id.notification_settings_by_email_switch};

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_notification_settings);
        EdgeToEdgeUtils.applyWindowInsets(getWindow(), findViewById(R.id.notification_settings_scroll));
        findViewById(R.id.notification_settings_back_button).setOnClickListener(view -> finish());

        api.loadUser(false, user -> {
            boolean[] values = {user.notifyNewPosts, user.notifyLowBalance, user.notifyNewDeposits,
                user.notifyNewTransactions, user.notifyByEmail};
            for (var i = 0; i < FIELDS.length; i++) {
                Switch notifySwitch = findViewById(SWITCHES[i]);
                notifySwitch.setChecked(values[i]);
                var button = findViewById(BUTTONS[i]);
                var field = FIELDS[i];
                button.setOnClickListener(view -> save(button, notifySwitch, field));
            }
        }, exception -> {});
    }

    // Saves the opposite value of a switch, the switch only changes when the server saved the new value
    private void save(View button, Switch notifySwitch, String field) {
        UserEdit.submit(button,
            api.request("POST", UserEdit.path(api), Map.of(field, String.valueOf(!notifySwitch.isChecked()))),
            Map.of(), (User user) -> {
                notifySwitch.toggle();
                Snackbar.make(button, R.string.saved_message, Snackbar.LENGTH_SHORT).show();
            });
    }
}
