/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.util.Locale;

import android.content.Context;
import android.content.Intent;
import android.content.res.Configuration;
import android.os.Build;
import android.os.Bundle;
import android.os.PowerManager;
import androidx.activity.ComponentActivity;
import androidx.activity.EdgeToEdge;

import nl.plaatsoft.strepen.Api;
import nl.plaatsoft.strepen.Settings;

import org.jspecify.annotations.Nullable;

public abstract class BaseActivity extends ComponentActivity {
    protected @SuppressWarnings({"null", "NullAway.Init"}) Settings settings;
    protected @SuppressWarnings({"null", "NullAway.Init"}) Api api;
    private int createdLanguage;
    private int createdTheme;

    @Override
    protected void attachBaseContext(@SuppressWarnings("null") Context context) {
        super.attachBaseContext(context);
        settings = new Settings(context);
        api = Api.get(context);
        var applicationContext = context.getApplicationContext();
        api.setOnAuthExpired(() -> applicationContext.startActivity(loginIntent(applicationContext)));
        createdLanguage = settings.getLanguage();
        createdTheme = settings.getTheme();

        // Only set the values that differ from the system configuration
        var configuration = new Configuration();
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.TIRAMISU) {
            var language = settings.getLanguage();
            if (language == Settings.LANGUAGE_ENGLISH)
                configuration.setLocale(Locale.ENGLISH);
            if (language == Settings.LANGUAGE_DUTCH)
                configuration.setLocale(Locale.forLanguageTag("nl"));
        }

        // Android 9 and lower have no system dark mode, follow the battery saver instead
        var theme = settings.getTheme();
        if (theme == Settings.THEME_SYSTEM && Build.VERSION.SDK_INT < Build.VERSION_CODES.Q) {
            theme = context.getSystemService(PowerManager.class).isPowerSaveMode() ? Settings.THEME_DARK
                                                                                   : Settings.THEME_LIGHT;
        }
        if (theme != Settings.THEME_SYSTEM) {
            configuration.uiMode =
                theme == Settings.THEME_DARK ? Configuration.UI_MODE_NIGHT_YES : Configuration.UI_MODE_NIGHT_NO;
        }
        applyOverrideConfiguration(configuration);
    }

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        EdgeToEdge.enable(this);
        super.onCreate(savedInstanceState);
    }

    // The login page can't be opened while the app is in the background, so it is opened when the app comes back
    @Override
    protected void onResume() {
        super.onResume();
        if (!api.isLoggedIn() && !(this instanceof LoginActivity))
            startActivity(loginIntent(this));
    }

    // Activities in the back stack recreate when the language or theme was changed in the settings
    @Override
    protected void onRestart() {
        super.onRestart();
        if (settings.getLanguage() != createdLanguage || settings.getTheme() != createdTheme)
            recreate();
    }

    protected void logout() {
        api.logout();
        startActivity(loginIntent(this));
    }

    // Go back to the login page, for example when the auth token is expired
    private static Intent loginIntent(Context context) {
        return new Intent(context, LoginActivity.class)
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
    }
}
