/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.models;

import java.time.Instant;


import org.json.JSONException;
import org.json.JSONObject;
import org.jspecify.annotations.Nullable;

public class Notification {
    public static final String TYPE_NEW_DEPOSIT = "new_deposit";
    public static final String TYPE_NEW_POST = "new_post";
    public static final String TYPE_LOW_BALANCE = "low_balance";
    public static final String TYPE_NEW_TRANSACTION = "new_transaction";

    public final String id;
    public final String type;
    public final JSONObject data;
    public final @Nullable Post post;
    public boolean read;
    public final Instant createdAt;

    public Notification(JSONObject json) throws JSONException {
        id = json.getString("id");
        type = json.getString("type");
        var dataJson = json.optJSONObject("data");
        data = dataJson != null ? dataJson : new JSONObject();
        post = json.optJSONObject("post") != null ? new Post(json.getJSONObject("post")) : null;
        read = !json.isNull("read_at");
        createdAt = Instant.parse(json.getString("created_at"));
    }
}
