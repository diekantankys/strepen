/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.models;

import java.time.Instant;
import java.util.ArrayList;
import java.util.List;

import nl.plaatsoft.strepen.util.Json;

import org.json.JSONException;
import org.json.JSONObject;

public class Transaction {
    public static final String TYPE_TRANSACTION = "transaction";
    public static final String TYPE_DEPOSIT = "deposit";
    public static final String TYPE_PAYMENT = "payment";
    public static final String TYPE_VOUCHER = "voucher";

    public final int id;
    public final String type;
    public final String name;
    public final double price;
    public final List<ProductAmount> products = new ArrayList<>();
    public final Instant createdAt;

    public Transaction(JSONObject json) throws JSONException {
        id = json.getInt("id");
        // Food is the old name of payment
        var rawType = json.getString("type");
        type = rawType.equals("food") ? TYPE_PAYMENT : rawType;
        name = json.getString("name");
        price = json.getDouble("price");
        var voucherAmounts = ProductAmount.voucherAmounts(json.opt("vouchers"));
        var productsJson = json.optJSONArray("products");
        if (productsJson != null) {
            for (var i = 0; i < productsJson.length(); i++) {
                var productJson = productsJson.getJSONObject(i);
                var product = new Product(productJson);
                var amount = productJson.getInt("amount");
                products.add(
                    new ProductAmount(product, amount, Math.min(amount, voucherAmounts.getOrDefault(product.id, 0))));
            }
        }
        createdAt = Instant.parse(json.getString("created_at"));
    }
}
