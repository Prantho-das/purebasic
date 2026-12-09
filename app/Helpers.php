<?php
// app/Helpers/BusinessSettingHelper.php (Create this file)

if (!function_exists('get_business_setting')) {
    /**
     * Helper to fetch business setting by type.
     * If value is JSON (array), it decodes and returns the array.
     * If simple value (string/int/etc.), returns as-is.
     * Returns null if not found.
     *
     * @param string $type
     * @param mixed $default (optional)
     * @return mixed
     */
    function get_business_setting(string $type, $default = null)
    {
        $setting = \Illuminate\Support\Facades\Cache::remember('business_setting_' . $type, 3600, function () use ($type) {
            $row = \Illuminate\Support\Facades\DB::table('business_settings')
                ->where('type', $type)
                ->first(['value']);

            if (!$row) {
                return null;
            }

            $value = $row->value;

            // Check if it's JSON
            if (is_string($value) && json_decode($value) !== null) {
                return json_decode($value, true); // Return assoc array
            }

            return $value; // Simple value
        });

        return $setting ?? $default;
    }
}
if (!function_exists('notice_plain_text')) {
    /**
     * Turn a notice's HTML into one clean line of readable text, e.g. for the homepage ticker.
     * Drops comments, <style>/<script>/<iframe> blocks, and keeps paragraphs, line breaks,
     * list items and table rows apart with a separator.
     */
    function notice_plain_text($html, $separator = ' • ')
    {
        $html = (string) $html;
        // Content that should never be shown as text
        $html = preg_replace('/<!--.*?-->/s', ' ', $html);
        $html = preg_replace('#<(style|script|iframe|noscript|head|template|svg|video|audio|object)\b[^>]*>.*?</\1\s*>#is', ' ', $html);
        // Block boundaries become a marker, so separate lines don't run together
        $html = preg_replace('#<br\s*/?>#i', "\x1E", $html);
        $html = preg_replace('#</?(p|div|li|ul|ol|tr|table|h[1-6]|blockquote|section|article|header|footer)\b[^>]*>#i', "\x1E", $html);
        $html = preg_replace('#</t[dh]\s*>#i', ' ', $html);

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xC2\xA0", ' ', $text);
        $text = preg_replace('/[\r\n]+/', "\x1E", $text);

        $parts = array_filter(array_map(function ($part) {
            return trim(preg_replace('/\s+/u', ' ', $part));
        }, explode("\x1E", $text)), 'strlen');

        return implode($separator, $parts);
    }
}
