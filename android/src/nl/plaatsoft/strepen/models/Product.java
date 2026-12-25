/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.models;

import org.json.JSONException;
import org.json.JSONObject;

public class Product {
    public final int id;
    public final String name;
    public final String image;
    public final double price;
    public final boolean alcoholic;
    public final boolean active;
    public final int transactionsCount;

    public Product(JSONObject json) throws JSONException {
        id = json.getInt("id");
        name = json.getString("name");
        image = json.getString("image");
        price = json.getDouble("price");
        alcoholic = json.optBoolean("alcoholic");
        active = json.optBoolean("active", true);
        transactionsCount = json.optInt("transactions_count");
    }
}
