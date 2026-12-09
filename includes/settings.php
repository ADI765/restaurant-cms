<?php
/**
 * includes/settings.php — Load restaurant settings from `site_settings` table.
 * Falls back cleanly to defaults if table/keys are missing.
 */
function get_site_settings(mysqli $conn): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $defaults = [
        'restaurant_name'         => 'PFC Restaurant',
        'tagline'                 => 'Freshly crafted food delivered fast. Quality you can taste, speed you can count on.',
        'contact_address'         => '14 Food Court Avenue, University Road, Sector 12',
        'contact_phone'           => '+91 98765 43210',
        'contact_email'           => 'hello@pfcrestaurant.example',
        'hours_weekday'           => '10:30 AM – 10:30 PM',
        'hours_saturday'          => '11:00 AM – 11:00 PM',
        'hours_sunday'            => '12:00 PM – 10:00 PM',
        'orders_enabled'          => '1',
        'delivery_fee'            => '40.00',
        'free_delivery_threshold' => '499.00',
        'min_order_amount'        => '99.00',
    ];

    try {
        $res = $conn->query("SELECT setting_key, setting_value FROM site_settings");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $defaults[$row['setting_key']] = $row['setting_value'];
            }
            $res->free();
        }
    } catch (Throwable $e) {
        // Fallback to defaults if table doesn't exist yet
    }

    $cached = $defaults;
    return $cached;
}
