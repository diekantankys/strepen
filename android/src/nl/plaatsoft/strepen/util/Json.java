/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.util;

import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.List;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;
import org.jspecify.annotations.Nullable;

public class Json {
    public static interface Parser<T> {
        T parse(JSONObject json) throws JSONException;
    }

    private Json() {}

    public static JSONObject object(byte[] data) throws JSONException {
        return new JSONObject(new String(data, StandardCharsets.UTF_8));
    }

    public static JSONArray array(byte[] data) throws JSONException {
        return new JSONArray(new String(data, StandardCharsets.UTF_8));
    }

    public static @Nullable String optString(JSONObject json, String key) throws JSONException {
        return json.isNull(key) ? null : json.getString(key);
    }

    // A Laravel resource collection is a list or a {data: [...]} wrapper
    public static <T> List<T> list(@Nullable Object value, Parser<T> parser) throws JSONException {
        var items = new ArrayList<T>();
        var array = value instanceof JSONObject object ? object.optJSONArray("data") : value;
        if (!(array instanceof JSONArray jsonArray))
            return items;
        for (var i = 0; i < jsonArray.length(); i++)
            items.add(parser.parse(jsonArray.getJSONObject(i)));
        return items;
    }

    // The first error message of every field of a Laravel validation error response
    public static JSONObject errors(byte[] data) {
        try {
            var errors = object(data).optJSONObject("errors");
            var result = new JSONObject();
            if (errors == null)
                return result;
            for (var keys = errors.keys(); keys.hasNext();) {
                var key = keys.next();
                var messages = errors.optJSONArray(key);
                result.put(key, messages != null ? messages.optString(0) : errors.optString(key));
            }
            return result;
        } catch (JSONException exception) {
            return new JSONObject();
        }
    }
}
