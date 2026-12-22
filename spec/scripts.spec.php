<?php

namespace AnalyticsWithConsent;

describe(Scripts::class, function () {
	beforeEach(function () {
		$this->scripts = new Scripts();
	});

	it('is registerable', function () {
		expect($this->scripts)->toBeAnInstanceOf(\Dxw\Iguana\Registerable::class);
	});

	describe('->register()', function () {
		it('adds actions', function () {
			allow('add_action')->toBeCalled();
			expect('add_action')->toBeCalled()->times(5);
			expect('add_action')->toBeCalled()->with('wp_enqueue_scripts', [$this->scripts, 'enqueueScripts']);
			expect('add_action')->toBeCalled()->with('wp_enqueue_scripts', [$this->scripts, 'enqueueStyles']);
			expect('add_action')->toBeCalled()->with('wp_head', [$this->scripts, 'addGA4']);
			expect('add_action')->toBeCalled()->with('wp_head', [$this->scripts, 'addGTM']);
			expect('add_action')->toBeCalled()->with('wp_head', [$this->scripts, 'addClarity']);
			allow('add_filter')->toBeCalled();
			expect('add_filter')->toBeCalled()->with('plugin_action_links_analytics-with-consent/index.php', [$this->scripts, 'addActionLinks']);

			$this->scripts->register();
		});
	});
	describe('->addActionLinks()', function () {
		it('adds a link to the settings page', function () {
			allow('admin_url')->toBeCalled()->with('options-general.php?page=analytics-with-consent')->andReturn('https://example.com/wp-admin/options-general.php?page=analytics-with-consent');

			$expected = ['<a href="https://example.com/wp-admin/options-general.php?page=analytics-with-consent">Settings</a>'];
			$result = $this->scripts->addActionLinks([]);

			expect($result)->toEqual($expected);
		});
	});

	describe('->enqueueScripts()', function () {
		context('ACF is not available', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(false);
				expect('get_field')->not->toBeCalled();
				$this->scripts->enqueueScripts();
			});
		});
		context('Civic Cookie API Key is not set', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn('');
				expect('get_field')->toBeCalled()->once()->with('civic_cookie_control_api_key', 'option');
				$this->scripts->enqueueScripts();
			});
		});
		context('Civic Cookie API Key is set', function () {
			context('but Civic Product Type is not set', function () {
				it('does nothing', function () {
					allow('function_exists')->toBeCalled()->andReturn(true);
					allow('get_field')->toBeCalled()->andReturn('an_api_key', '');
					expect('get_field')->toBeCalled()->once()->with('civic_cookie_control_api_key', 'option');
					expect('get_field')->toBeCalled()->once()->with('civic_cookie_control_product_type', 'option');
					$this->scripts->enqueueScripts();
				});
			});
			context('and Civic Product Type is set', function () {
				beforeEach(function () {
					$this->fields = [
						'civic_cookie_control_api_key' => 'an_api_key',
						'civic_cookie_control_product_type' => 'a_product_type',
						'google_analytics_id' => 'a_ga_id',
						'ga_4_id' => 'a_ga4_id',
						'google_analytics_gtm' => 'a_gtm_id',
						'hotjar_id' => 'a_hjid',
						'linkedin_partner_id' => '',
						'gtm_marketing_consent' => false,
						'gtm_marketing_cookies' => '',
						'third_party_media_embed_consent' => false,
					];
					$this->localized = new \ArrayObject();
					allow('function_exists')->toBeCalled()->andReturn(true);
					allow('get_field')->toBeCalled()->andRun(function ($name) {
						return $this->fields[$name] ?? null;
					});
					allow('esc_js')->toBeCalled()->andRun(function ($input) {
						return $input;
					});
					allow('wp_enqueue_script')->toBeCalled();
					allow('dirname')->toBeCalled()->andReturn('/path/to/this/plugin');
					allow('plugins_url')->toBeCalled()->andRun(function ($path) {
						return 'http://path/to/this/plugin' . $path;
					});
					allow('wp_localize_script')->toBeCalled()->andRun(function ($_handle, $objectName, $data) {
						$this->localized[$objectName] = $data;
					});
					allow('apply_filters')->toBeCalled()->andRun(function ($filterName, $filteredData) {
						return $filteredData;
					});
					$this->marketingCategories = function (): array {
						return array_values(array_filter($this->localized['cookieControlConfig']['optionalCookies'], function ($category) {
							return $category['name'] === 'marketing';
						}));
					};
				});

				it('enqueues the Civic Cookie Control script and the config and analytics scripts, and injects our settings, with the option to filter them', function () {
					expect('wp_enqueue_script')->toBeCalled()->once()->with('civicCookieControl', 'https://cc.cdn.civiccomputing.com/9/cookieControl-9.x.min.js');
					expect('plugins_url')->toBeCalled()->once()->with('/assets/js/analytics.js', '/path/to/this/plugin');
					expect('wp_enqueue_script')->toBeCalled()->once()->with('civicCookieControlDefaultAnalytics', 'http://path/to/this/plugin/assets/js/analytics.js', ['civicCookieControl']);
					expect('plugins_url')->toBeCalled()->once()->with('/assets/js/config.js', '/path/to/this/plugin');
					expect('wp_enqueue_script')->toBeCalled()->once()->with('civicCookieControlConfig', 'http://path/to/this/plugin/assets/js/config.js', ['civicCookieControl', 'civicCookieControlDefaultAnalytics']);
					expect('wp_localize_script')->toBeCalled()->once()->with('civicCookieControlDefaultAnalytics', 'cookieControlDefaultAnalytics', [
						'googleAnalyticsId' => 'a_ga_id',
						'ga4Id' => 'a_ga4_id',
						'gtmId' => 'a_gtm_id',
						'hjid' => 'a_hjid',
						'linkedinPartnerId' => ''
					]);
					expect('apply_filters')->toBeCalled()->once()->with('awc_civic_cookie_control_config', \Kahlan\Arg::toBeAn('array'));
					expect('wp_localize_script')->toBeCalled()->once()->with('civicCookieControlConfig', 'cookieControlConfig', \Kahlan\Arg::toBeAn('array'));

					$this->scripts->enqueueScripts();
				});

				context('but marketing scripts are not on and there is no LinkedIn Partner ID', function () {
					it('does not add the marketing optional cookies', function () {
						$this->scripts->enqueueScripts();

						expect($this->localized['cookieControlDefaultAnalytics']['linkedinPartnerId'])->toBe('');
						expect(($this->marketingCategories)())->toBe([]);
					});
				});

				context('and marketing scripts are on', function () {
					beforeEach(function () {
						$this->fields['gtm_marketing_consent'] = true;
						$this->fields['gtm_marketing_cookies'] = 'cookie_1,cookie_2';
					});

					it('adds the marketing optional cookies, with the GTM marketing cookies', function () {
						expect('get_field')->toBeCalled()->once()->with('gtm_marketing_consent', 'option');
						expect('get_field')->toBeCalled()->once()->with('gtm_marketing_cookies', 'option');

						$this->scripts->enqueueScripts();

						expect(($this->marketingCategories)())->toBe([[
							'name' => 'marketing',
							'label' => 'Marketing Cookies',
							'description' => 'Marketing cookies help us to improve the relevancy of advertising campaigns you receive from us.',
							'cookies' => ['cookie_1', 'cookie_2'],
							'onAccept' => 'analyticsWithConsent.marketingAccept',
							'onRevoke' => 'analyticsWithConsent.marketingRevoke'
						]]);
					});

					context('but no GTM marketing cookies are listed', function () {
						it('adds the marketing optional cookies with an empty cookie list', function () {
							$this->fields['gtm_marketing_cookies'] = null;

							$this->scripts->enqueueScripts();

							expect(($this->marketingCategories)()[0]['cookies'])->toBe([]);
						});
					});

					context('and there is a LinkedIn Partner ID', function () {
						it('adds a single marketing category, with the GTM and LinkedIn cookies', function () {
							$this->fields['linkedin_partner_id'] = '1234567';

							$this->scripts->enqueueScripts();

							$marketing = ($this->marketingCategories)();
							expect($marketing)->toHaveLength(1);
							expect($marketing[0]['cookies'])->toBe(['cookie_1', 'cookie_2', 'li_fat_id', 'li_giant', 'ln_or', 'li_adsid', '_guid']);
						});
					});
				});

				context('and there is a LinkedIn Partner ID but marketing scripts are not on', function () {
					beforeEach(function () {
						$this->fields['linkedin_partner_id'] = '1234567';
					});

					it('passes the LinkedIn Partner ID to the analytics script', function () {
						expect('get_field')->toBeCalled()->once()->with('linkedin_partner_id', 'option');

						$this->scripts->enqueueScripts();

						expect($this->localized['cookieControlDefaultAnalytics']['linkedinPartnerId'])->toBe('1234567');
					});

					it('adds the marketing optional cookies, with only the LinkedIn cookies', function () {
						expect('get_field')->not->toBeCalled()->with('gtm_marketing_cookies', 'option');

						$this->scripts->enqueueScripts();

						expect(($this->marketingCategories)())->toBe([[
							'name' => 'marketing',
							'label' => 'Marketing Cookies',
							'description' => 'Marketing cookies help us to improve the relevancy of advertising campaigns you receive from us.',
							'cookies' => ['li_fat_id', 'li_giant', 'ln_or', 'li_adsid', '_guid'],
							'onAccept' => 'analyticsWithConsent.marketingAccept',
							'onRevoke' => 'analyticsWithConsent.marketingRevoke'
						]]);
					});

					it('trims whitespace from the LinkedIn Partner ID', function () {
						$this->fields['linkedin_partner_id'] = ' 1234567 ';

						$this->scripts->enqueueScripts();

						expect($this->localized['cookieControlDefaultAnalytics']['linkedinPartnerId'])->toBe('1234567');
					});
				});

				context('and the LinkedIn Partner ID is only whitespace', function () {
					it('treats it as not set', function () {
						$this->fields['linkedin_partner_id'] = '   ';

						$this->scripts->enqueueScripts();

						expect($this->localized['cookieControlDefaultAnalytics']['linkedinPartnerId'])->toBe('');
						expect(($this->marketingCategories)())->toBe([]);
					});
				});
			});
		});
	});

	describe('->enqueueStyles()', function () {
		it('enqueues the plugin stylesheet', function () {
			allow('dirname')->toBeCalled()->andReturn('/path/to/this/plugin');
			allow('plugins_url')->toBeCalled()->andReturn('http://path/to/this/plugin/assets/css/styles.css');
			expect('plugins_url')->toBeCalled()->once()->with('/assets/css/styles.css', '/path/to/this/plugin');
			allow('wp_enqueue_style')->toBeCalled();
			expect('wp_enqueue_style')->toBeCalled()->once()->with('analytics-with-consent-styles', 'http://path/to/this/plugin/assets/css/styles.css');
			$this->scripts->enqueueStyles();
		});
	});

	describe('->addGA4()', function () {
		context('ACF is not available', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(false);
				expect('get_field')->not->toBeCalled();

				$this->scripts->addGA4();
			});
		});
		context('API Key is not set', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn(null, 'a_product_type', 'a_ga4_id');

				ob_start();
				$this->scripts->addGA4();
				$result = ob_get_clean();

				expect($result)->toEqual('');
			});
		});
		context('product type is not set', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn('an_api_key', null, 'a_ga4_id');

				ob_start();
				$this->scripts->addGA4();
				$result = ob_get_clean();

				expect($result)->toEqual('');
			});
		});
		context('GA4 ID is not set', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn('an_api_key', 'a_product_type', null);

				ob_start();
				$this->scripts->addGA4();
				$result = ob_get_clean();

				expect($result)->toEqual('');
			});
		});
		context('API Key, product type and GA4 ID are set', function () {
			it('outputs the GA4 script tag', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn('an_api_key', 'a_product_type', '123456');
				allow('esc_attr')->toBeCalled()->andRun(function ($input) {
					return $input;
				});
				allow('wp_print_script_tag')->toBeCalled()->andRun(function ($attributes) {
					return $attributes;
				});
				allow('esc_url')->toBeCalled()->andRun(function ($input) {
					return $input;
				});

				expect('wp_print_script_tag')->toBeCalled()->with([
					'async' => true,
					'id' => 'awc_gtag',
					'src' => 'https://www.googletagmanager.com/gtag/js?id=123456',
				]);

				$this->scripts->addGA4();
			});
		});
	});

	describe('->addGTM()', function () {
		context('ACF is not available', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(false);
				expect('get_field')->not->toBeCalled();

				$this->scripts->addGTM();
			});
		});
		context('API Key is not set', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn(null, 'a_product_type', 'a_gtm_id');

				ob_start();
				$this->scripts->addGTM();
				$result = ob_get_clean();

				expect($result)->toEqual('');
			});
		});
		context('product type is not set', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn('an_api_key', null, 'a_gtm_id');

				ob_start();
				$this->scripts->addGTM();
				$result = ob_get_clean();

				expect($result)->toEqual('');
			});
		});
		context('GTM ID is not set', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn('an_api_key', 'a_product_type', null);

				ob_start();
				$this->scripts->addGTM();
				$result = ob_get_clean();

				expect($result)->toEqual('');
			});
		});
		context('API Key, product type and GTM ID are set', function () {
			it('outputs the GTM script tag', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn('an_api_key', 'a_product_type', '123456');
				allow('esc_js')->toBeCalled()->andRun(function ($input) {
					return $input;
				});
				allow('wp_print_inline_script_tag')->toBeCalled()->andRun(function ($data) {
					echo $data;
				});

				ob_start();
				$this->scripts->addGTM();
				$result = ob_get_clean();

				expect($result)->toContain("window,document,'script','dataLayer','123456'");
			});
		});
	});

	describe('->addClarity()', function () {
		context('ACF is not available', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(false);
				expect('get_field')->not->toBeCalled();

				$this->scripts->addClarity();
			});
		});
		context('API Key is not set', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn(null, 'a_product_type', 'a_clarity_id');

				ob_start();
				$this->scripts->addClarity();
				$result = ob_get_clean();

				expect($result)->toEqual('');
			});
		});
		context('product type is not set', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn('an_api_key', null, 'a_clarity_id');

				ob_start();
				$this->scripts->addClarity();
				$result = ob_get_clean();

				expect($result)->toEqual('');
			});
		});
		context('Clarity ID is not set', function () {
			it('does nothing', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn('an_api_key', 'a_product_type', null);

				ob_start();
				$this->scripts->addClarity();
				$result = ob_get_clean();

				expect($result)->toEqual('');
			});
		});
		context('API Key, product type and Clarity ID are set', function () {
			it('outputs the Clarity script tag', function () {
				allow('function_exists')->toBeCalled()->andReturn(true);
				allow('get_field')->toBeCalled()->andReturn('an_api_key', 'a_product_type', '123456');
				allow('esc_js')->toBeCalled()->andRun(function ($input) {
					return $input;
				});
				allow('wp_print_inline_script_tag')->toBeCalled()->andRun(function ($data) {
					echo $data;
				});

				ob_start();
				$this->scripts->addClarity();
				$result = ob_get_clean();

				expect($result)->toContain('window, document, "clarity", "script", "123456"');
			});
		});
	});
});
