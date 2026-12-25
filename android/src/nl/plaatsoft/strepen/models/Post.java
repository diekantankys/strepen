/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.models;

import java.time.Instant;

import nl.plaatsoft.strepen.util.Json;

import org.json.JSONException;
import org.json.JSONObject;
import org.jspecify.annotations.Nullable;

public class Post {
    public final int id;
    public final @Nullable User user;
    public final String title;
    public final @Nullable String image;
    public final String body;
    public final Reactions reactions;
    public final Instant createdAt;
    public final String json;

    public Post(JSONObject json) throws JSONException {
        id = json.getInt("id");
        user = json.optJSONObject("user") != null ? new User(json.getJSONObject("user")) : null;
        title = json.getString("title");
        image = Json.optString(json, "image");
        body = json.getString("body");
        reactions = new Reactions(json);
        createdAt = Instant.parse(json.getString("created_at"));
        this.json = json.toString();
    }
}
