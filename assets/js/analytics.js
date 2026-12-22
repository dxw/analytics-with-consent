/* globals cookieControlDefaultAnalytics */
/* eslint-disable */
var analyticsWithConsent = {
  gaAccept: function () {
    // Add Google Analytics (UA)
    if (cookieControlDefaultAnalytics.googleAnalyticsId !== '') {
      (function (i, s, o, g, r, a, m) {
        i['GoogleAnalyticsObject'] = r; i[r] = i[r] || function () {
          (i[r].q = i[r].q || []).push(arguments)
        }, i[r].l = 1 * new Date(); a = s.createElement(o),
        m = s.getElementsByTagName(o)[0]; a.async = 1; a.src = g; m.parentNode.insertBefore(a, m)
      })(window, document, 'script', 'https://www.google-analytics.com/analytics.js', 'ga')

      ga('create', cookieControlDefaultAnalytics.googleAnalyticsId, 'auto')
      ga('send', 'pageview')
    }
    // End Google Analytics (UA)
    // Add GA4
    if (cookieControlDefaultAnalytics.ga4Id !== '') {
      gtag('consent', 'update', {
        'analytics_storage': 'granted'
      });
    }
    // End GA4

    // GTM
    if (cookieControlDefaultAnalytics.gtmId !== '') {
      gtag('consent', 'update', {
        'analytics_storage': 'granted'
      });
    }
    // End GTM

    // Hotjar
    if (cookieControlDefaultAnalytics.hjid !== '') {
      /*<!-- Hotjar Tracking Code for Site -->*/
      (function(h,o,t,j,a,r){
        h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};
        h._hjSettings={hjid:cookieControlDefaultAnalytics.hjid,hjsv:6};
        a=o.getElementsByTagName('head')[0];
        r=o.createElement('script');r.async=1;
        r.src=t+h._hjSettings.hjid+j+h._hjSettings.hjsv;
        a.appendChild(r);
      })(window,document,'https://static.hotjar.com/c/hotjar-','.js?sv=');
    }
    // Hotjar
  },
  gaRevoke: function () {
    // Disable Google Analytics (UA)
    if (cookieControlDefaultAnalytics.googleAnalyticsId !== '') {
      window['ga-disable-' + cookieControlDefaultAnalytics.googleAnalyticsId] = true
    }
    // End Google Analytics (UA)
    // Disable GA4
    if (cookieControlDefaultAnalytics.ga4Id !== '') {
      gtag('consent', 'update', {
        'analytics_storage': 'denied'
      });
    }
    // End GA4
    // Disable GTM
    if (cookieControlDefaultAnalytics.gtmId !== '') {
      gtag('consent', 'update', {
        'analytics_storage': 'denied'
      });
    }
    // End GTM
  },
  marketingAccept: function () {
    gtag('consent', 'update', {
      'ad_storage' : 'granted'
    });

    // LinkedIn Insight Tag
    if (cookieControlDefaultAnalytics.linkedinPartnerId !== '') {
      window._linkedin_partner_id = cookieControlDefaultAnalytics.linkedinPartnerId;
      window._linkedin_data_partner_ids = window._linkedin_data_partner_ids || [];
      if (window._linkedin_data_partner_ids.indexOf(window._linkedin_partner_id) === -1) {
        window._linkedin_data_partner_ids.push(window._linkedin_partner_id);
        (function(l) {
          if (!l){window.lintrk = function(a,b){window.lintrk.q.push([a,b])};
          window.lintrk.q=[]}
          var s = document.getElementsByTagName("script")[0];
          var b = document.createElement("script");
          b.type = "text/javascript";b.async = true;
          b.src = "https://snap.licdn.com/li.lms-analytics/insight.min.js";
          s.parentNode.insertBefore(b, s);})(window.lintrk);
      }
    }
    // End LinkedIn Insight Tag
  },
  marketingRevoke: function () {
    // Note: once loaded, the LinkedIn Insight Tag cannot be unloaded until the
    // next page view. Civic Cookie Control removes its first-party cookies.
    gtag('consent', 'update', {
      'ad_storage' : 'denied'
    });
  },
  thirdPartyMediaEmbedAccept: function () {
    if (typeof window.hydrateAllEmbeds === 'function') {
      window.hydrateAllEmbeds();
    }
    console.log('Third party media embed cookies accepted');
  },
  thirdPartyMediaEmbedRevoke: function () {
    if (typeof window.dehydrateAllEmbeds === 'function') {
      window.dehydrateAllEmbeds();
    }
    console.log('Third party media embed cookies revoked');
  },
  showCookiePopup: function () {
    if (typeof CookieControl !== 'undefined' && typeof CookieControl.open === 'function') {
      CookieControl.open()
    }
  }
}
var gtag = function () { dataLayer.push(arguments) }
window.dataLayer = window.dataLayer || []
gtag('consent', 'default', {
  'ad_storage': 'denied',
  'analytics_storage': 'denied',
  'ad_user_data': 'denied',
  'ad_personalization': 'denied',
  'functionality_storage': 'denied',
  'personalization_storage': 'denied',
  'security_storage': 'denied'
})
/* eslint-enable */
if (cookieControlDefaultAnalytics.ga4Id !== '') {
  gtag('js', new Date())
  gtag('config', cookieControlDefaultAnalytics.ga4Id)
}
window.hydrateAllEmbeds = function () {
  const placeholders = document.querySelectorAll('.awc-embed-placeholder')
  placeholders.forEach(el => {
    const placeholderContent = el.querySelector('.awc-placeholder-content')
    if (placeholderContent) {
      placeholderContent.style.display = 'none'
    }

    let embedWrapper = el.querySelector('.awc-embed-wrapper')
    if (!embedWrapper) {
      embedWrapper = document.createElement('div')
      embedWrapper.className = 'awc-embed-wrapper'
      el.appendChild(embedWrapper)
    }

    const encoded = el.getAttribute('data-embed')
    if (encoded) {
      embedWrapper.innerHTML = atob(encoded)
    }
  })
}

window.dehydrateAllEmbeds = function () {
  const placeholders = document.querySelectorAll('.awc-embed-placeholder')
  placeholders.forEach(el => {
    const embedWrapper = el.querySelector('.awc-embed-wrapper')
    if (embedWrapper) {
      embedWrapper.remove()
    }

    const placeholderContent = el.querySelector('.awc-placeholder-content')
    if (placeholderContent) {
      placeholderContent.style.display = ''
    }
  })
}
