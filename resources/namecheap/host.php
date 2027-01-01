<?php

// What the installer says about this host.
return [
    'site_url_example' => 'https://your-domain.com',
    'php_help' => 'In cPanel, open “Select PHP Version” and choose 8.4.',
    'extension_help' => 'Turn it on in cPanel, under “Select PHP Version”, “Extensions”.',
    'db_host' => 'localhost',
    'db_host_hint' => 'Keep localhost',
    'db_host_error' => 'Enter only the hostname. On Namecheap it is localhost.',
    'db_host_unreachable' => 'No database server answered at this hostname. On Namecheap it is localhost.',
    'db_name_hint' => 'With the part before it, like cpaneluser_tahanap',
    'db_name_error' => 'Copy the full database name, for example cpaneluser_tahanap',
    'db_name_refused' => 'This database does not exist, or this user cannot open it. Copy its full name from cPanel, and add the user to the database with “All Privileges”.',
    'db_user_hint' => 'With the part before it, like cpaneluser_admin',
    'db_password_hint' => 'The password of this MySQL user',
    'db_password_refused' => 'The database refused this username and password. Use the full name of the MySQL user you created in cPanel and its own password, not your cPanel password.',
    'mail_port_hint' => '587, or 465 if that does not work',
    'mail_port_error' => 'Enter a port number, such as 587 or 465.',
    'mail_failed' => 'The test email could not be sent. Try port 465 instead of 587, or 587 instead of 465. You can also choose “Set up emails later”.',
];
