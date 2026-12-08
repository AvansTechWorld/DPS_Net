<?php
/**
 * Client Configuration Template
 *
 * Copy this file to config/client.php and customise for your deployment.
 * This is the SINGLE file a client touches to rebrand and reconfigure.
 * Values here override defaults in app/config.php.
 *
 * Environment variables (in .env) take precedence over values here
 * for secrets and deployment-specific settings.
 */

return [
    // ---------------------------------------------------------
    // Branding & Identity
    // ---------------------------------------------------------
    'brand' => [
        'app_name'        => 'DPS Net',
        'app_long_name'   => 'Data Protection Service Network',
        'app_public_name' => 'Scam Reporter',
        'logo'            => 'assets/logo.svg',
        'primary_color'   => '#1D4E89',
        'accent_color'    => '#C9A227',
        'emergency_number'=> '117',
        'copyright'       => 'DPS Net',
        'tagline'         => 'Report a scam, get it verified, get it stopped',
    ],

    // ---------------------------------------------------------
    // Locale & Regional Settings
    // ---------------------------------------------------------
    'locale' => [
        'timezone'        => 'Pacific/Port_Moresby',
        'currency_code'   => 'PGK',
        'currency_symbol' => 'K',
        'currency_decimals'=> 2,
        'language'        => 'en',
        'country_code'    => '675',
        'date_format'     => 'd M Y, g:i A',
    ],

    // ---------------------------------------------------------
    // Reference Data (customise per market)
    // ---------------------------------------------------------
    'reference' => [
        'partner_orgs' => [
            'Digicel PNG', 'Vodafone PNG', 'Telikom PNG',
            'BSP Financial Group', 'Bank of Papua New Guinea',
            'Securities Commission of PNG', 'NICTA',
        ],
        'referral_agencies' => [
            'RPNGC Cybercrime Unit', 'PNGCERT', 'National Cyber Security Centre',
        ],
        'scam_types' => [
            'SMS Phishing', 'Mobile Money Fraud', 'Investment Scam',
            'Social Media Impersonation', 'Identity Theft', 'Employment Scam',
            'Romance Scam', 'Other',
        ],
        'report_channels' => [
            'SMS', 'Phone Call', 'Social Media', 'Website', 'Email',
            'Messaging App', 'In Person', 'Other',
        ],
    ],

    // ---------------------------------------------------------
    // Feature Flags (editions)
    // ---------------------------------------------------------
    'features' => [
        'referrals'       => true,
        'csv_export'      => true,
        'webhook_alerts'  => true,
        'trends_page'     => true,
        'public_lookup'   => true,
        'multi_language'  => false,
        'api_access'      => false,
        'mfa'             => false,
        'admin_panel'     => false,
        'scheduled_digest'=> false,
    ],

    // ---------------------------------------------------------
    // Edition
    // ---------------------------------------------------------
    'edition' => 'core', // core | business | enterprise

    // ---------------------------------------------------------
    // Retention & Compliance
    // ---------------------------------------------------------
    'retention' => [
        'months'          => 24,
        'policy_name'     => 'Data Governance and Protection Policy',
    ],

    // ---------------------------------------------------------
    // Security
    // ---------------------------------------------------------
    'security' => [
        'ip_salt'         => null, // set via IP_SALT env var
    ],
];