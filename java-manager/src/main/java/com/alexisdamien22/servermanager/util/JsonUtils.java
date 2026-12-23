package com.alexisdamien22.servermanager.util;

import com.alexisdamien22.servermanager.installer.InstallerJobConfiguration;

import java.util.regex.Matcher;
import java.util.regex.Pattern;
import java.util.ArrayList;
import java.util.List;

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

        return matcher.group(1)
            .replace("\\/", "/");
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

        Pattern pattern = Pattern.compile(
            "\""
            + Pattern.quote(fieldName)
            + "\"\\s*:\\s*\\["
        );

        Matcher matcher = pattern.matcher(json);

        if (!matcher.find()) {
            throw new IllegalArgumentException(
                "Missing JSON array: " + fieldName
            );
        }

        int start = matcher.end() - 1;

        int depth = 0;

        boolean inString = false;
        boolean escaped = false;

        for (int i = start; i < json.length(); i++) {

            char c = json.charAt(i);

            if (escaped) {
                escaped = false;
                continue;
            }

            if (inString && c == '\\') {
                escaped = true;
                continue;
            }

            if (c == '"') {
                inString = !inString;
                continue;
            }

            if (inString) {
                continue;
            }

            if (c == '[') {
                depth++;
            }

            if (c == ']') {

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
            "Invalid JSON array: " + fieldName
        );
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

    public static String extractBoolean(
        String json,
        String key) {

        Pattern pattern = Pattern.compile(
            "\""
            + Pattern.quote(key)
            + "\"\\s*:\\s*(true|false)"
        );

        Matcher matcher = pattern.matcher(json);

        if (!matcher.find()) {
            throw new IllegalArgumentException(
                "Missing or invalid boolean field: " + key
            );
        }

        return matcher.group(1);
    }

    public static List<String> splitJsonObjects(
            String jsonArray) {

        List<String> objects = new ArrayList<>();

        boolean inString = false;
        boolean escaped = false;

        int depth = 0;
        int start = -1;

        for (int i = 0; i < jsonArray.length(); i++) {

            char c = jsonArray.charAt(i);

            if (escaped) {
                escaped = false;
                continue;
            }

            if (inString && c == '\\') {
                escaped = true;
                continue;
            }

            if (c == '"') {
                inString = !inString;
                continue;
            }

            if (inString) {
                continue;
            }

            if (c == '{') {

                if (depth == 0) {
                    start = i;
                }

                depth++;
            }

            if (c == '}') {

                depth--;

                if (depth < 0) {
                    throw new IllegalArgumentException(
                        "Invalid JSON object array"
                    );
                }

                if (depth == 0 && start >= 0) {

                    objects.add(
                        jsonArray.substring(
                            start,
                            i + 1
                        )
                    );

                    start = -1;
                }
            }
        }

        if (depth != 0 || inString || escaped) {
            throw new IllegalArgumentException(
                "Invalid JSON object array"
            );
        }

        return objects;
    }

    public static List<String> parseStringArray(
            String jsonArray) {

        List<String> values = new ArrayList<>();

        String value = jsonArray.trim();

        if (
            !value.startsWith("[")
            || !value.endsWith("]")
        ) {
            throw new IllegalArgumentException(
                "Invalid JSON string array"
            );
        }

        int index = 1;
        int end = value.length() - 1;

        while (index < end) {

            while (
                index < end
                && Character.isWhitespace(value.charAt(index))
            ) {
                index++;
            }

            if (index >= end) {
                break;
            }

            if (value.charAt(index) != '"') {
                throw new IllegalArgumentException(
                    "Expected JSON string"
                );
            }

            index++;

            StringBuilder result = new StringBuilder();

            boolean closed = false;

            while (index < end) {

                char c = value.charAt(index++);

                if (c == '"') {
                    closed = true;
                    break;
                }

                if (c == '\\') {

                    if (index >= end) {
                        throw new IllegalArgumentException(
                            "Invalid JSON escape"
                        );
                    }

                    char escaped = value.charAt(index++);

                    switch (escaped) {

                        case '"' -> result.append('"');
                        case '\\' -> result.append('\\');
                        case '/' -> result.append('/');
                        case 'n' -> result.append('\n');
                        case 'r' -> result.append('\r');
                        case 't' -> result.append('\t');
                        case 'b' -> result.append('\b');
                        case 'f' -> result.append('\f');

                        case 'u' -> {

                            if (index + 4 > end) {
                                throw new IllegalArgumentException(
                                    "Invalid Unicode escape"
                                );
                            }

                            String hex = value.substring(
                                index,
                                index + 4
                            );

                            result.append(
                                (char) Integer.parseInt(hex, 16)
                            );

                            index += 4;
                        }

                        default -> throw new IllegalArgumentException(
                            "Unsupported JSON escape"
                        );
                    }

                } else {

                    if (c < 0x20) {
                        throw new IllegalArgumentException(
                            "Invalid control character"
                        );
                    }

                    result.append(c);
                }
            }

            if (!closed) {
                throw new IllegalArgumentException(
                    "Unterminated JSON string"
                );
            }

            values.add(result.toString());

            while (
                index < end
                && Character.isWhitespace(value.charAt(index))
            ) {
                index++;
            }

            if (index < end) {

                if (value.charAt(index) != ',') {
                    throw new IllegalArgumentException(
                        "Expected comma in JSON array"
                    );
                }

                index++;
            }
        }

        return values;
    }

}