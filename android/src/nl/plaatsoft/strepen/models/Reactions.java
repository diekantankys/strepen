/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.models;

import org.json.JSONException;
import org.json.JSONObject;

// The likes and dislikes of a post or comment
public class Reactions {
    public int likes;
    public boolean userLiked;
    public int dislikes;
    public boolean userDisliked;

    public Reactions(JSONObject json) throws JSONException {
        update(json);
    }

    public final void update(JSONObject json) throws JSONException {
        likes = json.getInt("likes");
        userLiked = json.getBoolean("user_liked");
        dislikes = json.getInt("dislikes");
        userDisliked = json.getBoolean("user_disliked");
    }
}
