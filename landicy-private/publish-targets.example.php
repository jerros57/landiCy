<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copy to publish-targets.php ONLY after verifying the root and every owned file.
// This file is private server configuration; never include the live copy in source ZIPs.
return [
    // 'herux-main' => [
    //   'site_id' => 0, 'selectable' => true, 'domain' => 'example.com',
    //   'root' => '/canonical/verified/public_html',
    //   'files' => ['index.html', 'css/site.css', 'js/site.js'],
    //   // Enable only verified new-resource areas; existing unowned files stay protected.
    //   'new_file_prefixes' => ['imported/'],
    //   'allow_new_pages' => true, 'allow_new_media' => true,
    //   'source_files' => ['index.html', 'css/styles.css', 'img/logo.png'],
    // ],
];
