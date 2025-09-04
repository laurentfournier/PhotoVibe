<?php

namespace App\Service;

use PaypalServerSdkLib\Environment;
use PaypalServerSdkLib\PaypalServerSdkClient;
use PaypalServerSdkLib\PaypalServerSdkClientBuilder;
use PaypalServerSdkLib\Authentication\ClientCredentialsAuthCredentialsBuilder;

class PaypalClientFactory
{
    public static function create(string $clientId, string $clientSecret, bool $sandbox = true): PaypalServerSdkClient
    {
        $auth = ClientCredentialsAuthCredentialsBuilder::init($clientId, $clientSecret);

        return PaypalServerSdkClientBuilder::init()
            ->environment($sandbox ? Environment::SANDBOX : Environment::PRODUCTION)
            ->clientCredentialsAuthCredentials($auth)
            ->build();
    }
}
