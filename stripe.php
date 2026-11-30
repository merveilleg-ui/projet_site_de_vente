<?php

$stripeSecretKey = getenv('STRIPE_SECRET_KEY');

if (!$stripeSecretKey) {
    http_response_code(500);
    exit('La variable STRIPE_SECRET_KEY doit être configurée côté serveur.');
}

$stripe = new \Stripe\StripeClient($stripeSecretKey);
$stripeBaseUrl = rtrim(
    getenv('APP_BASE_URL') ?: 'http://localhost/GOUSSANOU',
    '/'
);
