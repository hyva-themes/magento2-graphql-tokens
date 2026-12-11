# Hyvä Themes - GraphQL Tokens module

[![Hyvä Themes](https://hyva.io/media/wysiwyg/logo-compact.png)](https://hyva.io/)

## hyva-themes/magento2-graphql-tokens

![Supported Magento Versions][ico-compatibility]

This module adds GraphQL tokens to the CustomerData sections to enable GraphQL calls from a Magento template.

Compatible with Magento 2.3.4 and higher.

## What does it do?
It adds:
 - `signin_token` to the `customer` section
 - `cartId` to the `cart` section
 - `storeViewCode` to the `cart` section

The CartId is the masked `cartId` that is needed for guest carts. The `storeViewCode` is needed to set the store-code on GraphqQl requests.

When logged in, the customer `signin_token` can be used to get the *real cart id*.

## Installation

1. Install via composer
    ```
    composer config repositories.hyva-themes/magento2-graphql-tokens git git@github.com:hyva-themes/magento2-graphql-tokens.git
    composer require hyva-themes/magento2-graphql-tokens
    ```
2. Enable module
    ```
    bin/magento setup:upgrade
    ```
## Configuration

No configuration needed.

## How does it work?
There are `after-plugins` that add the tokens to the individual sections. The `signin_token` is only added for logged
in customers, not for customers recognized by the persistent shopping cart.

If an opaque OAuth token is stored for the customer, it is reused until it is marked as revoked or older than the
Customer Token Lifetime. Otherwise, a fresh token is generated on the fly. With the JWT tokens Magento uses by default
since 2.4.4, nothing is stored, so a new token is generated every time the customer section is loaded.

When a customer logs out, the module revokes the customer's API tokens, so a copy of the `signin_token` stops working.
Magento's token service revokes all tokens of a customer, so this also revokes the customer's tokens in other browsers
and API clients. This also happens when an admin user who used "Login as Customer" logs out of the storefront, and when
"Login as Customer" logs out the customer who was logged in before in that browser. Other browsers in which the customer
is still logged in get a new `signin_token` the next time their customer section data is reloaded. Until then, API
requests with the old token are rejected. Magento accepts logout requests without a form key, so a link to the logout
URL on another site can also trigger the revocation.

## Security

The section data is stored in `localStorage`, so any script on the storefront can read the `signin_token`. A token that
isn't revoked by a logout, for example because the session expired, stays valid until it expires:

- JWT tokens (Magento 2.4.4 and later): Stores > Configuration > Services > Magento Web API > JWT Authentication >
  Customer JWT Expires In (minutes).
- Opaque OAuth tokens: Stores > Configuration > Services > OAuth > Access Token Expiration > Customer Token Lifetime
  (hours). Before Magento 2.4.4, opaque tokens don't expire if this setting is empty.

A GraphQL request with a customer token and a storefront session cookie can log that session in as the customer. A
session obtained this way with a copied token isn't ended when the customer logs out, and it keeps receiving new
`signin_token`s in its customer section data.

Since Magento 2.4.7, this is Magento's behavior when GraphQL sessions are enabled (the Magento default). On Magento
2.4.3 to 2.4.6, this module causes it: it disables Magento's `ClearCustomerSessionAfterRequest` plugin for GraphQL
requests, because on 2.4.3 and 2.4.4 that plugin logs out the storefront customer after every GraphQL request. Before
2.4.3, GraphQL requests don't log in the session.

Since Magento 2.4.5, GraphQL sessions can be disabled. Do this if no code on the store needs them:

```
bin/magento config:set graphql/session/disable 1
```

The Hyvä default theme no longer requires this module since version 1.5.3, and works without it from version 1.5.4 on.
If no other module uses the `signin_token`, `cartId` or `storeViewCode` section data, the module can be removed.
The module also disables Magento's `ClearCustomerSessionAfterRequest` plugin for GraphQL requests, so after removing
it, check that custom code that sends GraphQL requests with the storefront session still works.

## Credits

- [Willem Wigman][link-author]
- [All Contributors][link-contributors]

### License

This package is licensed under the **Open Software License (OSL 3.0)**.

* **Copyright:** Copyright © 2020-present Hyvä Themes. All rights reserved.
* **License Text (OSL 3.0):** The full text of the OSL 3.0 license can be found in the `LICENSE.txt` file within this package, and is also available online at [http://opensource.org/licenses/osl-3.0.php](http://opensource.org/licenses/osl-3.0.php).

[ico-compatibility]: https://img.shields.io/badge/magento-%202.3%20|%202.4-brightgreen.svg?logo=magento&longCache=true&style=flat-square

[link-author]: https://github.com/wigman
[link-contributors]: ../../contributors
