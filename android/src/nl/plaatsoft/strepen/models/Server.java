/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.models;

import java.net.URI;
import java.util.ArrayList;
import java.util.List;

// A Strepen website with an api key of it, the app can login to one of them
public record Server(String name, String url, String apiKey) {
    // Parses servers like: Name|https://example.com|apikey;Other|https://other.com|apikey
    public static List<Server> parseList(String servers) {
        var list = new ArrayList<Server>();
        for (var server : servers.split(";", -1)) {
            var parts = server.trim().split("\\|", -1);
            if (parts.length == 3)
                list.add(new Server(parts[0].trim(), normalizeUrl(parts[1]), parts[2].trim()));
        }
        return list;
    }

    public static String normalizeUrl(String url) {
        var normalized = url.trim();
        if (!normalized.contains("://"))
            normalized = "https://" + normalized;
        while (normalized.endsWith("/"))
            normalized = normalized.substring(0, normalized.length() - 1);
        return normalized;
    }

    public String host() {
        var host = URI.create(url).getHost();
        return host != null ? host : url;
    }
}
