# Demo content and CMS takeover

38 products and 47 articles from the approved frontend snapshot. Demo products are display-only: no database ID, zero available stock, sellMode DEMO, so they cannot be added to the backend cart.

When the CMS storefront returns no published products, show demo products/categories. Once at least one product is published, use only the CMS catalogue. Articles switch independently once at least one CMS article is published. CMS pages remain live throughout. No rebuild is required; requests use no-store. A CMS connection error still shows an error, not demo prices.

Unpublishing all CMS items currently returns that section to demo mode. To disable demos permanently after handover, remove withDemoSections from lib/cms.ts. Demo copy/images originate from the original Thái Minh snapshot and are not Neurotech Care product claims.
