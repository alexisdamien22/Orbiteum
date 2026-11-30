package com.alexisdamien22.servermanager.util;

import com.alexisdamien22.servermanager.download.DownloadJobConfiguration;

import java.util.regex.Matcher;
import java.util.regex.Pattern;

public final class JsonUtils {

    private JsonUtils() {
    }

    public static long extractLong(
        String json,
        String key) {

        Pattern pattern =
            Pattern.compile(
                "\""
                + Pattern.quote(key)
                + "\"\\s*:\\s*([0-9]+)"
            );

        Matcher matcher =
            pattern.matcher(json);

        if (!matcher.find()) {

            throw new IllegalArgumentException(
                "Missing or invalid JSON field: "
                + key
            );
        }

        return Long.parseLong(
            matcher.group(1)
        );
    }

    public static String extractString(
        String json,
        String key) {

        Pattern pattern =
                Pattern.compile(
                    "\""
                    + Pattern.quote(key)
                    + "\"\\s*:\\s*\"([^\"]*)\""
                );

        Matcher matcher =
            pattern.matcher(json);

        if (!matcher.find()) {

            throw new IllegalArgumentException(
                "Missing JSON field: "
                + key
            );
        }

        return matcher.group(1);
    }

    public static boolean containsNull(
        String json,
        String key) {

        Pattern pattern =
                Pattern.compile(
                    "\""
                    + Pattern.quote(key)
                    + "\"\\s*:\\s*null"
                );

        return pattern
            .matcher(json)
            .find();
    }

    public static DownloadJobConfiguration
    parseDownloadJobConfiguration(
        String json) {

        String url =
            extractString(
                json,
                "url"
            );

        String destination =
            extractString(
                json,
                "destination"
            );

        return new DownloadJobConfiguration(
            url,
            destination
        );
    }

    public static String extractObject(
        String json,
        String key) {

        Pattern pattern =
            Pattern.compile(
                "\""
                + Pattern.quote(key)
                + "\"\\s*:\\s*(\\{.*\\})"
            );

        Matcher matcher =
            pattern.matcher(json);

        if (!matcher.find()) {

            throw new IllegalArgumentException(
                "Missing JSON object: "
                + key
            );
        }

        return matcher.group(1);
    }
}