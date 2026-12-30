/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen;

import android.app.LocaleManager;
import android.content.Context;
import android.content.SharedPreferences;
import android.os.Build;
import android.os.LocaleList;

import nl.plaatsoft.strepen.models.Server;

import org.jspecify.annotations.Nullable;

public class Settings {
    private final Context context;
    private final SharedPreferences prefs;

    public Settings(Context context) {
        this.context = context;
        prefs = context.getSharedPreferences("settings", Context.MODE_PRIVATE);
    }

    // Language
    public static final int LANGUAGE_ENGLISH = 0;
    public static final int LANGUAGE_DUTCH = 1;
    public static final int LANGUAGE_SYSTEM = 2;

    public int getLanguage() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            var locales = context.getSystemService(LocaleManager.class).getApplicationLocales();
            if (locales.isEmpty())
                return LANGUAGE_SYSTEM;
            return locales.get(0).getLanguage().equals("nl") ? LANGUAGE_DUTCH : LANGUAGE_ENGLISH;
        }
        return prefs.getInt("language", LANGUAGE_SYSTEM);
    }

    public void setLanguage(int language) {
        if (getLanguage() == language)
            return;
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            var localeManager = context.getSystemService(LocaleManager.class);
            if (language == LANGUAGE_ENGLISH)
                localeManager.setApplicationLocales(LocaleList.forLanguageTags("en"));
            else if (language == LANGUAGE_DUTCH)
                localeManager.setApplicationLocales(LocaleList.forLanguageTags("nl"));
            else
                localeManager.setApplicationLocales(LocaleList.getEmptyLocaleList());
        } else {
            prefs.edit().putInt("language", language).apply();
        }
    }

    // Theme
    public static final int THEME_LIGHT = 0;
    public static final int THEME_DARK = 1;
    public static final int THEME_SYSTEM = 2;

    public int getTheme() {
        return prefs.getInt("theme", THEME_SYSTEM);
    }

    public void setTheme(int theme) {
        prefs.edit().putInt("theme", theme).apply();
    }

    // The server to login to, the first configured server when none is chosen yet
    public @Nullable Server getServer() {
        var name = prefs.getString("server_name", null);
        var url = prefs.getString("server_url", null);
        var apiKey = prefs.getString("server_api_key", null);
        if (name != null && url != null && apiKey != null)
            return new Server(name, url, apiKey);
        var servers = Server.parseList(Config.STREPEN_SERVERS);
        return servers.isEmpty() ? null : servers.get(0);
    }

    public void setServer(Server server) {
        prefs.edit()
            .putString("server_name", server.name())
            .putString("server_url", server.url())
            .putString("server_api_key", server.apiKey())
            .apply();
    }

    // Auth token and id of the logged in user
    public @Nullable String getToken() {
        return prefs.getString("token", null);
    }

    public int getUserId() {
        return prefs.getInt("user_id", 0);
    }

    public void setAuth(@Nullable String token, int userId) {
        prefs.edit().putString("token", token).putInt("user_id", userId).apply();
    }

    // The last push token that was sent to the server, which is removed from the server at logout
    public @Nullable String getPushToken() {
        return prefs.getString("push_token", null);
    }

    public void setPushToken(@Nullable String pushToken) {
        prefs.edit().putString("push_token", pushToken).apply();
    }
}
