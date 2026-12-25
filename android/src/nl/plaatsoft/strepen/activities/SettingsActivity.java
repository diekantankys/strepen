/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.util.Map;
import java.util.function.IntConsumer;
import java.util.stream.IntStream;

import android.app.AlertDialog;
import android.content.Intent;
import android.content.pm.PackageManager.NameNotFoundException;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.util.Log;
import android.widget.Switch;
import android.widget.TextView;
import android.widget.Toast;

import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.android.material.Snackbar;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.Settings;
import nl.plaatsoft.strepen.components.UserEdit;
import nl.plaatsoft.strepen.models.User;

import org.jspecify.annotations.Nullable;

public class SettingsActivity extends BaseActivity {
    private static final String ABOUT_WEBSITE_URL = "https://bplaat.nl/";
    private static final String STORE_PAGE_URL = "https://play.google.com/store/apps/details?id=nl.plaatsoft.strepen";

    private int versionButtonClickCounter = 0;

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_settings);
        EdgeToEdgeUtils.applyWindowInsets(getWindow(), findViewById(R.id.settings_scroll));
        findViewById(R.id.settings_back_button).setOnClickListener(view -> finish());

        // Account
        findViewById(R.id.settings_details_button)
            .setOnClickListener(view -> startActivity(new Intent(this, DetailsActivity.class)));
        findViewById(R.id.settings_password_button)
            .setOnClickListener(view -> startActivity(new Intent(this, PasswordActivity.class)));
        findViewById(R.id.settings_avatar_button)
            .setOnClickListener(view -> ImageActivity.start(this, ImageActivity.TYPE_AVATAR));
        findViewById(R.id.settings_thanks_button)
            .setOnClickListener(view -> ImageActivity.start(this, ImageActivity.TYPE_THANKS));
        findViewById(R.id.settings_logout_button)
            .setOnClickListener(view -> new AlertDialog.Builder(this)
                .setTitle(R.string.settings_logout_button)
                .setMessage(R.string.settings_logout_message)
                .setPositiveButton(R.string.settings_logout_button, (dialog, which) -> logout())
                .setNegativeButton(R.string.cancel_button, null)
                .show());

        // Notification preferences
        api.loadUser(false, user -> {
            addNotifySwitch(R.id.settings_notify_new_posts_button, R.id.settings_notify_new_posts_switch,
                "notify_new_posts", user.notifyNewPosts);
            addNotifySwitch(R.id.settings_notify_low_balance_button, R.id.settings_notify_low_balance_switch,
                "notify_low_balance", user.notifyLowBalance);
            addNotifySwitch(R.id.settings_notify_new_deposits_button, R.id.settings_notify_new_deposits_switch,
                "notify_new_deposits", user.notifyNewDeposits);
            addNotifySwitch(R.id.settings_notify_new_transactions_button,
                R.id.settings_notify_new_transactions_switch, "notify_new_transactions", user.notifyNewTransactions);
            addNotifySwitch(R.id.settings_notify_by_email_button, R.id.settings_notify_by_email_switch,
                "notify_by_email", user.notifyByEmail);
        }, exception -> {});

        // Language button
        addChoiceButton(R.id.settings_language_button, R.id.settings_language_label, R.string.settings_language_button,
            new int[] {Settings.LANGUAGE_SYSTEM, Settings.LANGUAGE_ENGLISH, Settings.LANGUAGE_DUTCH},
            new int[] {R.string.settings_language_system, R.string.settings_language_english,
                R.string.settings_language_dutch},
            settings.getLanguage(), language -> {
                settings.setLanguage(language);
                if (Build.VERSION.SDK_INT < Build.VERSION_CODES.TIRAMISU)
                    recreate();
            });

        // Theme button
        addChoiceButton(R.id.settings_theme_button, R.id.settings_theme_label, R.string.settings_theme_button,
            new int[] {Settings.THEME_SYSTEM, Settings.THEME_LIGHT, Settings.THEME_DARK},
            new int[] {Build.VERSION.SDK_INT < Build.VERSION_CODES.Q ? R.string.settings_theme_battery_saver
                                                                     : R.string.settings_theme_system,
                R.string.settings_theme_light, R.string.settings_theme_dark},
            settings.getTheme(), theme -> {
                settings.setTheme(theme);
                recreate();
            });

        // Version button easter egg
        try {
            ((TextView)findViewById(R.id.settings_version_label))
                .setText("v" + getPackageManager().getPackageInfo(getPackageName(), 0).versionName);
        } catch (NameNotFoundException exception) {
            Log.e(getPackageName(), "Can't get app version", exception);
        }
        findViewById(R.id.settings_version_button).setOnClickListener(view -> {
            versionButtonClickCounter++;
            if (versionButtonClickCounter == 8) {
                versionButtonClickCounter = 0;
                Toast.makeText(this, R.string.settings_version_message, Toast.LENGTH_SHORT).show();
                startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse("https://youtu.be/dQw4w9WgXcQ?t=43")));
            }
        });

        // Rate button
        findViewById(R.id.settings_rate_button)
            .setOnClickListener(view -> startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse(STORE_PAGE_URL))));

        // Share button
        findViewById(R.id.settings_share_button).setOnClickListener(view -> {
            var intent = new Intent(Intent.ACTION_SEND);
            intent.setType("text/plain");
            intent.putExtra(Intent.EXTRA_TEXT, getString(R.string.settings_share_message, STORE_PAGE_URL));
            startActivity(Intent.createChooser(intent, null));
        });

        // About button
        findViewById(R.id.settings_about_button).setOnClickListener(view -> {
            new AlertDialog.Builder(this)
                .setTitle(R.string.settings_about_alert_title_label)
                .setMessage(R.string.settings_about_alert_message_label)
                .setNegativeButton(R.string.settings_about_alert_website_button,
                    (dialog, which) -> startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse(ABOUT_WEBSITE_URL))))
                .setPositiveButton(R.string.ok_button, null)
                .show();
        });

        // Footer button
        findViewById(R.id.settings_footer_button)
            .setOnClickListener(view -> startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse(ABOUT_WEBSITE_URL))));
    }

    // A switch that saves its notification preference of the user directly
    private void addNotifySwitch(int buttonId, int switchId, String field, boolean value) {
        Switch notifySwitch = findViewById(switchId);
        notifySwitch.setChecked(value);
        var button = findViewById(buttonId);
        // The switch only changes when the server saved the new value
        button.setOnClickListener(view -> UserEdit.submit(button,
            api.request("POST", UserEdit.path(api), Map.of(field, String.valueOf(!notifySwitch.isChecked()))),
            Map.of(), (User user) -> {
                notifySwitch.toggle();
                Snackbar.make(button, R.string.saved_message, Snackbar.LENGTH_SHORT).show();
            }));
    }

    private void addChoiceButton(
        int buttonId, int labelId, int titleId, int[] values, int[] nameIds, int value, IntConsumer onChoose) {
        var names = IntStream.of(nameIds).mapToObj(this::getString).toArray(String[] ::new);
        var selected = IntStream.range(0, values.length).filter(i -> values[i] == value).findFirst().orElse(0);
        ((TextView)findViewById(labelId)).setText(names[selected]);
        findViewById(buttonId).setOnClickListener(view -> {
            var alertDialog = new AlertDialog.Builder(this)
                                  .setTitle(titleId)
                                  .setSingleChoiceItems(names, selected,
                                      (dialog, which) -> {
                                          dialog.dismiss();
                                          if (which != selected)
                                              onChoose.accept(values[which]);
                                      })
                                  .show();
            var density = getResources().getDisplayMetrics().density;
            alertDialog.getListView().setPadding(0, 0, 0, (int)(16 * density));
        });
    }
}
