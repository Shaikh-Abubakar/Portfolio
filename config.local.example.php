<?php
/**
 * Optional local configuration override.
 * Copy this file to config.local.php and edit the values for your machine.
 * Do not commit config.local.php or use the example credentials in production.
 */
return [
    'base_url' => '/portfolio website',
    'db_host' => 'localhost',
    'db_port' => '3306',
    'db_name' => 'portfolio',
    'db_user' => 'root',
    'db_pass' => '',

    // Public identity (all optional)
    'site_name'    => 'PortfolioForge',
    'owner_name'   => '',            // e.g. 'Ada Lovelace' - shown in the hero and footer
    'tagline'      => 'A short sentence about what you do - shown under the hero headline.',
    'github_url'   => '',            // e.g. 'https://github.com/your-username'
    'linkedin_url' => '',
    'email'        => '',            // shown as a mailto: link in the footer
];
