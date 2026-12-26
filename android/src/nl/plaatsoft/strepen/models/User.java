/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.models;

import nl.plaatsoft.strepen.util.Json;

import org.json.JSONException;
import org.json.JSONObject;
import org.jspecify.annotations.Nullable;

public class User {
    public final int id;
    public final String firstname;
    public final @Nullable String insertion;
    public final String lastname;
    public final String avatar;
    public final String thanks;
    public final @Nullable String gender;
    public final @Nullable String birthday;
    public final @Nullable String email;
    public final @Nullable String phone;
    public final @Nullable String address;
    public final @Nullable String postcode;
    public final @Nullable String city;
    public final @Nullable String role;
    public final boolean notifyNewPosts;
    public final boolean notifyLowBalance;
    public final boolean notifyNewDeposits;
    public final boolean notifyNewTransactions;
    public final boolean notifyByPush;
    public final boolean notifyByEmail;
    public double balance;
    public final boolean minor;

    public User(JSONObject json) throws JSONException {
        id = json.getInt("id");
        firstname = json.getString("firstname");
        insertion = Json.optString(json, "insertion");
        lastname = json.getString("lastname");
        avatar = json.getString("avatar");
        thanks = json.getString("thanks");
        gender = Json.optString(json, "gender");
        birthday = Json.optString(json, "birthday");
        email = Json.optString(json, "email");
        phone = Json.optString(json, "phone");
        address = Json.optString(json, "address");
        postcode = Json.optString(json, "postcode");
        city = Json.optString(json, "city");
        role = Json.optString(json, "role");
        notifyNewPosts = json.optBoolean("notify_new_posts");
        notifyLowBalance = json.optBoolean("notify_low_balance");
        notifyNewDeposits = json.optBoolean("notify_new_deposits");
        notifyNewTransactions = json.optBoolean("notify_new_transactions");
        notifyByPush = json.optBoolean("notify_by_push", true);
        notifyByEmail = json.optBoolean("notify_by_email");
        balance = json.optDouble("balance", 0);
        minor = json.optBoolean("minor");
    }

    public String getName() {
        return insertion != null ? firstname + " " + insertion + " " + lastname : firstname + " " + lastname;
    }

    public boolean isManager() {
        return "manager".equals(role) || isAdmin();
    }

    public boolean isAdmin() {
        return "admin".equals(role);
    }
}
