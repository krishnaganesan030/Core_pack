<?php

return [
    // Control whether SEO meta fields (meta_title, meta_description) are included in the public Site API.
    // The frontend currently expects these fields for proper page titles and meta descriptions.
    // Set to false if you wish to hide them from the API without removing the database columns.
    'seo_expose' => true,
];
