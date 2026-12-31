/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.models;

import java.util.HashMap;
import java.util.Map;

import nl.plaatsoft.strepen.util.Json;

import org.json.JSONException;
import org.jspecify.annotations.Nullable;

// An amount of a product, of which vouchers can pay a part for free
public record ProductAmount(Product product, int amount, int freeAmount) {
    // The amounts of vouchers by product id, from a list of {product_id, amount}
    public static Map<Integer, Integer> voucherAmounts(@Nullable Object value) throws JSONException {
        var amounts = new HashMap<Integer, Integer>();
        for (var voucher : Json.list(value, json -> json))
            amounts.merge(voucher.getInt("product_id"), voucher.getInt("amount"), Integer::sum);
        return amounts;
    }

    public double paidPrice() {
        return product.price * (amount - freeAmount);
    }
}
