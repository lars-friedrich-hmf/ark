<?php

$list = fn (?string $value): array => array_values(array_filter(array_map('trim', explode(',', (string) $value))));

return [

    /*
    | Commit and day the running image was built from. Empty outside of built images.
    */
    'version' => substr((string) env('ARK_VERSION', ''), 0, 7),
    'build_date' => (string) env('ARK_BUILD_DATE', ''),

    /*
    | Published image the administration compares its own version with, on request only.
    */
    'update_image' => (string) env('ARK_UPDATE_IMAGE', 'ghcr.io/lars-friedrich-hmf/ark-app'),

    /*
    | Host names ARK answers to. Empty means no restriction.
    | Requests for other hosts are rejected before they reach a route.
    */
    'allowed_hosts' => $list(env('ARK_ALLOWED_HOSTS')),

    /*
    | Reverse proxies whose X-Forwarded-* headers are believed. Empty means none.
    */
    'trusted_proxies' => $list(env('ARK_TRUSTED_PROXIES')),

    /*
    | Internal address of kiwix-serve, e.g. http://kiwix:8080. Empty disables archives.
    | Readers never talk to Kiwix directly. ARK fetches, cleans and renders the content.
    */
    'kiwix' => [
        'url' => rtrim((string) env('KIWIX_URL', ''), '/'),
        // Per search of one archive. A large archive on a hard disk that has not been read for a while needs several seconds.
        'timeout' => (float) env('KIWIX_TIMEOUT', 10),
        // Archives searched side by side. kiwix-serve works with four threads by default.
        'concurrency' => (int) env('KIWIX_CONCURRENCY', 4),
    ],

    /*
    | Address of the second origin for the original view of archives, e.g. http://ark.home.arpa:8182.
    | Archive pages run their own scripts. Served from another origin they cannot reach ARK's
    | administration. Empty: the original view stays on ARK's own address with scripts locked into
    | a sandbox without an origin, which simple archives survive and complex ones do not.
    | A request counts as coming through that second address when the web server received it on
    | the internal port below. The browser cannot influence that.
    */
    'archive_url' => rtrim((string) env('ARK_ARCHIVE_URL', ''), '/'),
    'archive_internal_port' => (int) env('ARK_ARCHIVE_INTERNAL_PORT', 8082),

    /*
    | Folder for knowledge archives (*.zim). ARK writes downloads here, Kiwix reads them.
    */
    'zim_path' => rtrim((string) env('ARK_ZIM_DIR', storage_path('app/zim')), '/'),

    /*
    | Program that reads the text of PDF documents for the search (poppler-utils). Part of the image.
    */
    'pdftotext' => (string) env('ARK_PDFTOTEXT', 'pdftotext'),

    /*
    | Folder for the daily copies of database and application key ("ark:backup").
    */
    'backup_path' => rtrim((string) env('ARK_BACKUP_DIR', storage_path('app/backups')), '/'),

    /*
    | Public catalog used by the administration to find archives. Downloads are only
    | accepted over HTTPS from these hosts and their subdomains.
    */
    'catalog' => [
        'url' => rtrim((string) env('ARK_CATALOG_URL', 'https://opds.library.kiwix.org'), '/'),
        'download_hosts' => ['download.kiwix.org'],
    ],

];
