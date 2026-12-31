/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.models;

import org.json.JSONException;
import org.json.JSONObject;

// A game of the website, the app plays it in a webview
public class Game {
    public final String slug;
    public final String name;
    public final String description;
    public final boolean gambling;
    public final String image;

    public Game(JSONObject json) throws JSONException {
        slug = json.getString("slug");
        name = json.getString("name");
        description = json.getString("description");
        gambling = json.getBoolean("gambling");
        image = json.getString("image");
    }
}
