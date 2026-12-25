/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.models;

import java.time.Instant;
import java.util.Comparator;
import java.util.List;

import nl.plaatsoft.strepen.util.Json;

import org.json.JSONException;
import org.json.JSONObject;
import org.jspecify.annotations.Nullable;

public class PostComment {
    public final int id;
    public final @Nullable User user;
    public final String body;
    public final Reactions reactions;
    public final Instant createdAt;
    public final Instant updatedAt;
    public final List<PostComment> replies;

    public PostComment(JSONObject json) throws JSONException {
        id = json.getInt("id");
        user = json.optJSONObject("user") != null ? new User(json.getJSONObject("user")) : null;
        body = json.getString("body");
        reactions = new Reactions(json);
        createdAt = Instant.parse(json.getString("created_at"));
        updatedAt = json.isNull("updated_at") ? createdAt : Instant.parse(json.getString("updated_at"));
        replies = sortNewestFirst(Json.list(json.opt("replies"), PostComment::new));
    }

    public static List<PostComment> sortNewestFirst(List<PostComment> comments) {
        comments.sort(Comparator.comparing((PostComment comment) -> comment.updatedAt).reversed());
        return comments;
    }
}
