package com.alexisdamien22.servermanager.util;

import com.alexisdamien22.servermanager.installer.InstallerJobConfiguration;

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

    public static Long extractNullableLong(
        String json,
        String key) {

        Pattern pattern =
            Pattern.compile(
                "\""
                + Pattern.quote(key)
                + "\"\\s*:\\s*(null|\\d+)"
            );

        Matcher matcher =
            pattern.matcher(
                json
            );

        if (!matcher.find()) {

            throw new IllegalArgumentException(
                "Missing JSON field: "
                + key
            );
        }

        String value =
            matcher.group(1);

        if (
            "null".equals(
                value
            )
        ) {

            return null;
        }

        return Long.parseLong(
            value
        );
    }

    public static String extractJson(
        String json,
        String key) {

        String search =
            "\""
            + key
            + "\":";

        int keyIndex =
            json.indexOf(
                search
            );

        if (keyIndex < 0) {

            throw new IllegalArgumentException(
                "Missing JSON object: "
                + key
            );
        }

        int start =
            json.indexOf(
                '{',
                keyIndex
            );

        if (start < 0) {

            throw new IllegalArgumentException(
                "Missing JSON object: "
                + key
            );
        }

        int depth = 0;

        for (
            int i = start;
            i < json.length();
            i++
        ) {

            char c =
                json.charAt(
                    i
                );

            if (c == '{') {

                depth++;
            }

            if (c == '}') {

                depth--;

                if (depth == 0) {

                    return json.substring(
                        start,
                        i + 1
                    );
                }
            }
        }

        throw new IllegalArgumentException(
            "Invalid JSON object: "
            + key
        );
    }

    public static String extractArray(
        String json,
        String fieldName) {

        Matcher matcher =
            Pattern.compile(
                "\""
                + fieldName
                + "\"\\s*:\\s*(\\[[^\\]]*\\])"
            )
            .matcher(
                json
            );

        if (!matcher.find()) {

            throw new IllegalArgumentException(
                "Missing JSON field: "
                + fieldName
            );
        }

        return matcher.group(1);
    }

    public static InstallerJobConfiguration
    parseInstallerConfiguration(
        String json) {

        String installer =
            extractString(
                json,
                "installer"
            );

        String installPath =
            extractString(
                json,
                "installPath"
            );

        return new InstallerJobConfiguration(
            installer,
            installPath
        );
    }

    public static String escapeString(String value) {

        if (value == null) {
            throw new IllegalArgumentException(
                "JSON string cannot be null"
            );
        }

        StringBuilder escaped =
            new StringBuilder();

        for (int i = 0; i < value.length(); i++) {

            char c = value.charAt(i);

            switch (c) {

                case '"' -> escaped.append("\\\"");

                case '\\' -> escaped.append("\\\\");

                case '\n' -> escaped.append("\\n");

                case '\r' -> escaped.append("\\r");

                case '\t' -> escaped.append("\\t");

                default -> {

                    if (c < 0x20) {

                        escaped.append(
                            String.format(
                                "\\u%04x",
                                (int) c
                            )
                        );

                    } else {

                        escaped.append(c);
                    }
                }
            }
        }

        return escaped.toString();
    }
}