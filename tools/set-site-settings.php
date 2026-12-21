<?php
// Seed/update public site settings (address, phone, email, whatsapp).
require_once dirname(__DIR__) . '/app/bootstrap.php';

$address = "Suvastu Imam Square (2nd Floor)\n65, Gulshan Ave, Gulshan-1\nDhaka-1212, Bangladesh";

$settings = [
    'company_address'   => $address,
    'contact_address'   => $address,
    'contact_phone'     => '+8801730-077331',
    'whatsapp_number'   => '+8801730-077331',
    'contact_email'     => 'response@suvasturealestate.com.bd',
];

foreach ($settings as $k => $v) {
    SettingsRepository::set($k, $v, 2);
    echo "$k => " . str_replace("\n", ' / ', $v) . "\n";
}
echo "done\n";
