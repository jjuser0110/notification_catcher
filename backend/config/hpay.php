<?php

/*
 * One app, three hostnames. Leave a value empty to switch that rule off
 * (e.g. locally, where everything runs on one host).
 *
 *   staff  – superadmin / admin / staff sign in here only
 *   agent  – customer (agent) / merchant sign in here only
 *   api    – merchant gateway API + Notification Catcher phones; no web pages
 *
 * Any other host (e.g. the bare hpay.club) keeps answering /api/* so existing
 * phones and merchants don't break, and sends browsers to the agent site.
 */
return [
    'domains' => [
        'staff' => env('HPAY_STAFF_DOMAIN'),
        'agent' => env('HPAY_AGENT_DOMAIN'),
        'api' => env('HPAY_API_DOMAIN'),
    ],

    // Roles allowed to sign in on each portal.
    'portal_roles' => [
        'staff' => ['superadmin', 'admin', 'staff'],
        'agent' => ['customer', 'merchant'],
    ],
];
