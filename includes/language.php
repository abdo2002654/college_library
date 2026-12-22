<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$requestedLanguage = $_GET["lang"] ?? null;
if (is_string($requestedLanguage) && in_array($requestedLanguage, ["en", "ar"], true)) {
    $_SESSION["language"] = $requestedLanguage;
}

function currentLanguage() {
    return $_SESSION["language"] ?? "en";
}

function currentDirection() {
    return currentLanguage() === "ar" ? "rtl" : "ltr";
}

function tr($text, ...$arguments) {
    static $translations = null;

    if ($translations === null) {
        $translations = require __DIR__ . "/translations.php";
    }

    $translated = currentLanguage() === "ar"
        ? ($translations[$text] ?? $text)
        : $text;

    return $arguments ? vsprintf($translated, $arguments) : $translated;
}

function formatLocaleNumber($number, $decimals = 0) {
    $formatted = number_format((float)$number, $decimals, ".", ",");

    if (currentLanguage() === "ar") {
        return strtr($formatted, [
            "0" => "٠", "1" => "١", "2" => "٢", "3" => "٣", "4" => "٤",
            "5" => "٥", "6" => "٦", "7" => "٧", "8" => "٨", "9" => "٩",
            "," => "٬", "." => "٫"
        ]);
    }

    return $formatted;
}

function formatLocaleDate($value, $includeTime = false, $longMonth = false) {
    $date = new DateTimeImmutable($value);

    if (currentLanguage() !== "ar") {
        $dateFormat = $longMonth ? "F j, Y" : "M j, Y";
        return $date->format($includeTime ? "M j, Y g:i A" : $dateFormat);
    }

    $months = [
        1 => "يناير", 2 => "فبراير", 3 => "مارس", 4 => "أبريل",
        5 => "مايو", 6 => "يونيو", 7 => "يوليو", 8 => "أغسطس",
        9 => "سبتمبر", 10 => "أكتوبر", 11 => "نوفمبر", 12 => "ديسمبر"
    ];
    $formatted = $date->format("j") . " " .
        $months[(int)$date->format("n")] . " " . $date->format("Y");

    if ($includeTime) {
        $period = $date->format("A") === "AM" ? "ص" : "م";
        $formatted .= "، " . $date->format("g:i") . " " . $period;
    }

    return formatLocaleNumberString($formatted);
}

function formatLocaleNumberString($value) {
    return strtr((string)$value, [
        "0" => "٠", "1" => "١", "2" => "٢", "3" => "٣", "4" => "٤",
        "5" => "٥", "6" => "٦", "7" => "٧", "8" => "٨", "9" => "٩"
    ]);
}

function isolateBidiText($value) {
    return "\u{2068}" . (string)$value . "\u{2069}";
}

function languageToggleUrl($language) {
    if (!in_array($language, ["en", "ar"], true)) {
        throw new InvalidArgumentException("Unsupported language.");
    }

    $requestUri = $_SERVER["REQUEST_URI"] ?? "/";
    $path = parse_url($requestUri, PHP_URL_PATH);
    $parameters = $_GET;
    unset($parameters["lang"]);
    $parameters["lang"] = $language;

    return ($path ?: "/") . "?" .
        http_build_query($parameters, "", "&", PHP_QUERY_RFC3986);
}

function languageToggleText() {
    return currentLanguage() === "ar" ? "English" : "العربية";
}

function languageToggleLabel() {
    return tr(currentLanguage() === "ar" ? "Switch to English" : "Switch to Arabic");
}

function languageToggleTarget() {
    return currentLanguage() === "ar" ? "en" : "ar";
}
