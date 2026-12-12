<?php

/*
| Settings for AI-agent discovery (MCP server card, WebMCP tools, llms.txt, social profiles).
*/

return [
    'server_name' => env('AGENT_SERVER_NAME', 'amazing-palace-info'),
    'version' => '1.0.0',

    // Official profiles that represent the business (Google Business Profile, Facebook, Instagram, LinkedIn, Yelp...).
    // Comma-separated full URLs in .env: FACILITY_SAME_AS="https://www.facebook.com/...,https://www.instagram.com/..."
    // Left empty on purpose: do not invent profile URLs.
    'same_as' => array_values(array_filter(array_map('trim', explode(',', (string) env('FACILITY_SAME_AS', ''))))),

    // Link to the Google Maps listing (optional), emitted as schema.org hasMap
    'map_url' => env('FACILITY_MAP_URL', 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('2638 26th Pl SE, Auburn, WA 98002')),
];
