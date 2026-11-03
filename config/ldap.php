<?php

return [
    'enabled' => env('LDAP_ENABLED', true),
    'host' => env('LDAP_HOSTS', 'pdc.yarsi.ac.id'),
    'port' => (int) env('LDAP_PORT', 389),
    'base_dn' => env('LDAP_BASE_DN', 'dc=yarsi,dc=ac,dc=id'),
    'timeout' => (int) env('LDAP_TIMEOUT', 3),
    'use_ssl' => env('LDAP_USE_SSL', false),
    'use_tls' => env('LDAP_USE_TLS', false),
    'domain' => env('LDAP_DOMAIN', 'yarsi.ac.id'),
];

