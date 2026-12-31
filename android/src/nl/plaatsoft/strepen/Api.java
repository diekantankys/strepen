/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen;

import java.io.ByteArrayOutputStream;
import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.List;
import java.util.Map;
import java.util.UUID;
import java.util.function.Consumer;

import android.content.Context;
import android.util.Log;
import android.webkit.CookieManager;

import nl.plaatsoft.android.fetch.FetchDataTask;
import nl.plaatsoft.android.fetch.FetchException;
import nl.plaatsoft.strepen.models.Product;
import nl.plaatsoft.strepen.models.ProductAmount;
import nl.plaatsoft.strepen.models.Server;
import nl.plaatsoft.strepen.models.ServerSettings;
import nl.plaatsoft.strepen.models.User;
import nl.plaatsoft.strepen.util.Json;

import org.json.JSONException;
import org.jspecify.annotations.Nullable;

// The REST API of the Strepen server, with a cache of the data that every screen needs
public class Api {
    public static interface Parser<T> {
        T parse(byte[] data) throws JSONException;
    }

    public static class FilePart {
        private final String name;
        private final String fileName;
        private final String contentType;
        private final byte[] data;

        public FilePart(String name, String fileName, String contentType, byte[] data) {
            this.name = name;
            this.fileName = fileName;
            this.contentType = contentType;
            this.data = data;
        }
    }

    private static @Nullable Api instance;

    private final Context context;
    private final Settings settings;
    private @Nullable User user;
    private @Nullable ServerSettings serverSettings;
    private @Nullable List<Product> products;
    private @Nullable Runnable onAuthExpired;

    private Api(Context context) {
        this.context = context.getApplicationContext();
        settings = new Settings(this.context);
    }

    public static Api get(Context context) {
        if (instance == null)
            instance = new Api(context);
        return instance;
    }

    public @Nullable Server getServer() {
        return settings.getServer();
    }

    public void setServer(Server server) {
        settings.setServer(server);
    }

    public String getWebsiteUrl() {
        var server = settings.getServer();
        return server != null ? server.url() : "";
    }

    public boolean isLoggedIn() {
        return settings.getToken() != null && settings.getUserId() != 0;
    }

    public int getUserId() {
        return settings.getUserId();
    }

    public @Nullable User getCachedUser() {
        return user;
    }

    public void setUser(User user) {
        this.user = user;
    }

    // A request to an API path with the API key and auth token
    public FetchDataTask request(String path) {
        var server = settings.getServer();
        var task = FetchDataTask.with(context)
                       .load((server != null ? server.url() : "") + "/api/" + path)
                       .header("Accept", "application/json")
                       .header("X-Api-Key", server != null ? server.apiKey() : "");
        var token = settings.getToken();
        if (token != null)
            task.header("Authorization", "Bearer " + token);
        return task;
    }

    public FetchDataTask request(String method, String path, Map<String, String> fields) {
        var body = new StringBuilder();
        for (var field : fields.entrySet()) {
            if (body.length() > 0)
                body.append('&');
            body.append(URLEncoder.encode(field.getKey(), StandardCharsets.UTF_8))
                .append('=')
                .append(URLEncoder.encode(field.getValue(), StandardCharsets.UTF_8));
        }
        return request(path)
            .method(method)
            .header("Content-Type", "application/x-www-form-urlencoded")
            .body(body.toString());
    }

    public FetchDataTask request(String path, Map<String, String> fields, FilePart file) {
        var boundary = UUID.randomUUID().toString();
        var body = new ByteArrayOutputStream();
        for (var field : fields.entrySet()) {
            body.writeBytes(("--" + boundary + "\r\nContent-Disposition: form-data; name=\"" + field.getKey()
                + "\"\r\n\r\n" + field.getValue() + "\r\n")
                    .getBytes(StandardCharsets.UTF_8));
        }
        body.writeBytes(("--" + boundary + "\r\nContent-Disposition: form-data; name=\"" + file.name + "\"; filename=\""
            + file.fileName + "\"\r\nContent-Type: " + file.contentType + "\r\n\r\n")
                .getBytes(StandardCharsets.UTF_8));
        body.writeBytes(file.data);
        body.writeBytes(("\r\n--" + boundary + "--\r\n").getBytes(StandardCharsets.UTF_8));
        return request(path)
            .method("POST")
            .header("Content-Type", "multipart/form-data; boundary=" + boundary)
            .body(body.toByteArray());
    }

    // Fetch and parse, a parse error is handled like a failed request
    public <T> FetchDataTask fetch(
        FetchDataTask task, Parser<T> parser, Consumer<T> onLoad, Consumer<Exception> onError) {
        return task
            .then(
                data
                -> {
                    T value;
                    try {
                        value = parser.parse(data);
                    } catch (JSONException exception) {
                        Log.e(context.getPackageName(), "Can't parse response", exception);
                        onError.accept(exception);
                        return;
                    }
                    onLoad.accept(value);
                },
                exception -> {
                    Log.e(context.getPackageName(), "Can't fetch", exception);
                    // An expired or revoked auth token logs out everywhere
                    if (exception instanceof FetchException fetchException && fetchException.getStatus() == 401
                        && isLoggedIn() && onAuthExpired != null) {
                        clearAuth();
                        onAuthExpired.run();
                        return;
                    }
                    onError.accept(exception);
                })
            .fetch();
    }

    // MARK: Auth
    public void login(User user, String token) {
        settings.setAuth(token, user.id);
        this.user = user;
    }

    public void setOnAuthExpired(Runnable onAuthExpired) {
        this.onAuthExpired = onAuthExpired;
    }

    // The push token is removed from the server before the auth token is revoked, because that needs it
    public void logout() {
        var logoutTask = request("auth/logout").then(data -> {}, exception -> {});
        var pushToken = settings.getPushToken();
        if (pushToken != null) {
            request("DELETE", "users/" + getUserId() + "/fcm-token", Map.of("fcm_token", pushToken))
                .then(data -> logoutTask.fetch(), exception -> logoutTask.fetch())
                .fetch();
        } else {
            logoutTask.fetch();
        }
        clearAuth();
    }

    private void clearAuth() {
        Push.unregister();
        settings.setPushToken(null);
        settings.setAuth(null, 0);
        user = null;
        serverSettings = null;
        products = null;
        // The games log in on the website in a webview, the next user must not get that session
        CookieManager.getInstance().removeAllCookies(null);
    }

    // MARK: Cached data
    public void loadUser(boolean force, Consumer<User> onLoad, Consumer<Exception> onError) {
        var cached = user;
        if (cached != null && !force) {
            onLoad.accept(cached);
            return;
        }
        fetch(request("users/" + getUserId()), data -> new User(Json.object(data)), loaded -> {
            user = loaded;
            onLoad.accept(loaded);
        }, onError);
    }

    public void loadServerSettings(Consumer<ServerSettings> onLoad, Consumer<Exception> onError) {
        var cached = serverSettings;
        if (cached != null) {
            onLoad.accept(cached);
            return;
        }
        fetch(request("settings"), data -> new ServerSettings(Json.object(data)), loaded -> {
            serverSettings = loaded;
            onLoad.accept(loaded);
        }, onError);
    }

    // The active products, the most bought first
    public void loadProducts(boolean force, Consumer<List<Product>> onLoad, Consumer<Exception> onError) {
        var cached = products;
        if (cached != null && !force) {
            onLoad.accept(cached);
            return;
        }
        fetch(request("products?limit=50"),
            data
            -> {
                var loaded = new ArrayList<Product>();
                for (var product : Json.list(Json.object(data), Product::new)) {
                    if (product.active)
                        loaded.add(product);
                }
                loaded.sort((a, b) -> Integer.compare(b.transactionsCount, a.transactionsCount));
                return (List<Product>) loaded;
            },
            loaded
            -> {
                products = loaded;
                onLoad.accept(loaded);
            },
            onError);
    }

    // The amounts of products the user can still get for free with vouchers by product id, none when the server
    // has no vouchers
    public void loadVouchers(Consumer<Map<Integer, Integer>> onLoad) {
        fetch(request("users/" + getUserId() + "/vouchers"),
            data -> ProductAmount.voucherAmounts(Json.object(data)), onLoad, exception -> onLoad.accept(Map.of()));
    }

    // Update the cached user with the response of an edit
    public User parseEditedUser(byte[] data) throws JSONException {
        var edited = new User(Json.object(data).getJSONObject("user"));
        user = edited;
        return edited;
    }
}
