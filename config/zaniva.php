<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | ZanivaPost
    |--------------------------------------------------------------------------
    |
    | ZanivaPost is a modified copy of TryPost, licensed under the GNU AGPL
    | v3. Section 13 requires offering every user the source of the running
    | version: `source_url` is linked from the Help menu ("Source code"), and
    | the link is hidden while it is empty.
    |
    | `support_email` is the address the blocked-account page offers.
    |
    */

    'source_url' => env('ZANIVAPOST_SOURCE_URL', ''),

    'support_email' => env('ZANIVAPOST_SUPPORT_EMAIL', 'support@zanivapost.com'),

];
