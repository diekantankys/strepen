/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.models;

import org.json.JSONException;
import org.json.JSONObject;

public class ServerSettings {
    public final String currencySymbol;
    public final int maxStripeAmount;
    public final boolean leaderboardsEnabled;
    public final String defaultUserAvatar;
    public final String defaultUserThanks;

    public ServerSettings(JSONObject json) throws JSONException {
        currencySymbol = json.getString("currency_symbol");
        maxStripeAmount = json.getInt("max_stripe_amount");
        leaderboardsEnabled = json.optBoolean("leaderboards_enabled");
        defaultUserAvatar = json.getString("default_user_avatar");
        defaultUserThanks = json.getString("default_user_thanks");
    }
}
