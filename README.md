# Analytics with Consent

A WordPress plugin that combines a basic implementation of the [Civic Cookie Control Mechanism](https://www.civicuk.com/cookie-control) with a basic implementation of [Google Analytics](https://analytics.google.com/) (pageview tracking only).

## Installation

With [Whippet](https://github.com/dxw/whippet):

* Follow the instructions in the [Whippet documentation](https://github.com/dxw/whippet/blob/main/docs/themesandplugins.md)

Without Whippet (not recommended):

* Copy this repo into your `wp-content/plugins/` folder.

## Setup

You will need:

* A [Civic Cookie Control API Key](https://www.civicuk.com/cookie-control/download):
	* Use the [Civic Cookie Control download page](https://www.civicuk.com/cookie-control/download)
	* Select the licence: "Community" (usually), "Pro" or "Multisite" (if required)
	* Complete the form. This can be set up using standard client email i.e. <service>@clients.govpress.com
	* Check email for API details
	* Save the CivicUK login and API details in 1Password
	* Login to CivicUK
	* Set the domain
	The setup can be tested on staging sites by setting the domain in the CivicUK account to the staging domain, then changing it to the production domain for release.
* A [Universal Analytics Tracking ID](https://support.google.com/analytics/answer/10269537?hl=en&ref_topic=9303319#zippy=%2Cadd-the-global-site-tag-directly-to-your-web-pages) from Google Analytics (usually in format `UA-xxxxxxxx-x`), or a [Google Analytics 4 Measurement ID](https://support.google.com/analytics/answer/9539598?hl=en) (format `G-xxxxxxxxxx`) or a Google Tag Manager id (format `GTM-xxxxxx`).

Note: GTM should only be used for embedding Google Analytics, because the cookie consent mechanism will not cover other scripts that could be embedded via GTM.

Optionally, you can also add a [LinkedIn Insight Tag](https://www.linkedin.com/help/lms/answer/65513) Partner ID (digits only), which you can find in LinkedIn Campaign Manager under Signals manager > Insight Tag. The Insight Tag is only loaded once the user accepts Marketing cookies, and the Marketing cookies option is shown whenever a Partner ID is set. LinkedIn's `<noscript>` tracking pixel is deliberately not included, because it would load without the user's consent.

Activate the plugin, and add the relevant info to the plugin's settings page under Settings > Analytics with Consent.

On a multisite, this will need to be done on a per-subsite basis.

## Security

You can use the `awc_gtm_tag_policy` filter to restrict GTM tags, via a blocklist and/or an allowlist. For example, site owners may not want GTM users to be able to add certain tags to their site, for security hardening, code stability, or data collection reasons. In your plugin or theme:

```php
add_filter('awc_gtm_tag_policy', function () {
    return [
		    'allowlist' => ['<id>', '<id>', ...],
		    'blocklist' => ['<id>', '<id>', ...],
    ];
});
```

It's important to note that blocklists override allowlists e.g. if the same tag exists in both lists, it is the blocklist that takes precedence.

You can see the full list of tag IDs via [Google's 'Restrict tag deployment' documentation](https://developers.google.com/tag-platform/tag-manager/restrict).

## Customisation

You can use the `awc_civic_cookie_control_config` filter to add to or over-ride the default Civic Cookie Control config this plugin provides.

e.g. if you wanted to change the panel position from left to right, in your plugin or theme:

```
add_filter('awc_civic_cookie_control_config', function ($config) {
    $config['position'] = 'RIGHT';
    return $config;
});
```

If you're adding config that requires JavaScript function calls (e.g. the "onAccept" and "onRevoke" parameters for specific cookie types), you can pass the name of any function that is in the global namespace. e.g.

```
add_filter('awc_civic_cookie_control_config', function ($config) {
    $config['optionalCookies'][0]['onAccept] = 'doThis'; \\this will call the doThis() function in the global namespace
    return $config;
});
```

You can also do the same with namespaced functions (as long as the top-level object is in the global namespace). e.g.

```
add_filter('awc_civic_cookie_control_config', function ($config) {
    $config['optionalCookies'][0]['onAccept] = 'myNamespace.doThis'; \\this will call the myNamespace.doThis() function
    return $config;
});
```

Note that you can't pass JavaScript closures directly.

## CHANGELOG and versioning

Please update the CHANGELOG as you develop, and publish and tag new releases.

As well as the individual version tags, we also have a major version tag (currently v1) that tracks the latest release for that major version. That has to be manually updated after you've done the release on GitHub as follows:

(e.g. if you'd just published v1.6.0):

```sh
git checkout main
git fetch --tags -f
git tag -f v1 v1.6.0
git push origin -f --tags
```
