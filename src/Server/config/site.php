<?php

return [
    /*
     * As in LocalHubs: with one state, the home page and the list of states go straight to it, and a
     * state with one city goes straight to the city (one temporary redirect, counting only the places
     * the visitor may see). Turn off to always show those pages.
     */
    'collapse_single_places' => (bool) env('SITE_COLLAPSE_SINGLE_PLACES', true),

    /* The time zone event times are entered and shown in. */
    'timezone' => env('SITE_TIMEZONE', 'Australia/Melbourne'),
];
