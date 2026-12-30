=== Connector for Propstack ===
Contributors: laolaweb, threadi
Tags: propstack, real estate, immobilien, rental, property
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Stable tag: @@VersionNumber@@

Import your [Propstack](https://www.propstack.de) objects into SEO-friendly pages within your WordPress. No iFrame, no duplicate data entry.

== Description ==

**Connector for Propstack connects your Propstack real estate CRM directly to your WordPress website.**

Your objects are imported into the WordPress database via the official Propstack API and displayed as regular WordPress content: a list, a filter and a detail page for every object - under your own domain, in the design of your own theme.

No iFrame is used. Every object gets its own URL, its own title tag and its own meta-description, so Google indexes your listings as your content, not somebody else's.

There is nothing to prepare on your hosting. Install the plugin, enter your Propstack API key and start the import — the setup wizard guides you through it in a few minutes.

[youtube https://www.youtube.com/watch?v=dhsQX7-3APY]

### Features

✅ Automatic or manual import of your objects from Propstack
✅ Import in German or in English
✅ List view showing up to 10 objects - unlimited in the Pro version
✅ Object types "Apartment", "House" and "Garage" with their respective fields
✅ Every object gets its own URL on your website — indexable by search engines
✅ Works with classic themes and block themes
✅ 11 blocks for the block editor plus [shortcodes](https://github.com/threadi/connector-for-propstack/blob/master/doc/shortcodes.md)
✅ Filter your object archive by city and object ID
✅ Let visitors sort the list of objects by price
✅ Show similar objects on the detail page of an object
✅ Show the location of an object on a map with OpenStreetMap or Google Maps, loaded only after consent
✅ Privacy friendly: Propstack never receives any data about your visitors
✅ Use AI to generate your object presentation in frontend

### Requirements

🔌 A Propstack account with access to the API keys

### Advantages over iFrame embeds and the OpenImmo format

An embedded iFrame is quick to set up, but its content belongs to the source domain - your objects will never rank in Google under your own address. An OpenImmo export needs FTP credentials and a writable directory on your server, and it only transfers what the standard covers.

This plugin uses the Propstack API instead. A read-only API key is all you need: no FTP access, no export portal, no server configuration - and considerably more data fields than the OpenImmo standard provides.

### Pro version

The Pro version removes the limits of the free version and adds everything you need to build a complete real estate website:

➕ Import and display of all object types Propstack offers, such as "Plot", "Office" or "Store"
➕ Import and display of Propstack projects, e.g. new residential buildings whose units are sold or rented individually: archive, detail page and a list of all units of each project
➕ Inquiries about a project or a single unit go straight to the responsible broker
➕ Considerably more data fields for your Propstack objects
➕ Widgets and ready-made templates for objects and projects in 19 page builders such as Avada, Avia (Enfold), Beaver Builder, Bold Builder, Breakdance, Bricks, Brizy, Divi 4, Divi 5, Elementor, Fusion Builder, GeneratePress Elements, Live Composer, Oxygen, Salient, SiteOrigin, Themify, WPBakery and Zion Builder
➕ Update objects and projects immediately via webhooks from Propstack
➕ More sortings like newest objects, living space, rooms or plot area
➕ Map with all objects of the list
➕ Send contact inquiries straight into Propstack using Avada Forms, BitForm, Contact Form 7, Elementor Forms, EverestForms, FluentForms, Formidable, GravityForms, NinjaForms, SureForms or WPForms
➕ Six additional blocks for the block editor, for example object status
➕ More filters like living space, rooms or ZIP code, with live results without reloading the page and the number of hits on the button
➕ Send valuation requests from property owners straight into Propstack
➕ Exposé download with optional lead capture: visitors enter their contact details, the broker receives the inquiry
➕ Import and display of videos, floor plans, energy certificates and other documents
➕ Output of your custom fields from Propstack
➕ Galleries filtered by image tags from Propstack
➕ Restrict lists to object types or marketing types, e.g. only houses for sale
➕ Use the property groups ("Merkmale") from Propstack, e.g. to show only selected highlights on your homepage
➕ Structured data (schema.org) for search engines
➕ Personal support by the developers
➕ Up to 3 hours of setup service with the annual license
➕ Money-back guarantee: try it for 7 days without risk

🆙 [Get the Pro-version](https://laolaweb.com/en/plugins/propstack-wordpress-plugin/order-propstack-plugin-pro/)  — or [compare both versions](https://laolaweb.com/en/plugins/propstack-wordpress-plugin/) first.

### Who builds this plugin

Connector for Propstack is developed by [laOlaWeb](https://laolaweb.com), a WordPress agency based in Leipzig, Germany. We also build complete websites for real estate agents, including the Propstack integration.

### External services

This plugin connects to the Propstack API at [www.propstack.de](https://www.propstack.de) to retrieve the objects of your personal account.

* **What is sent:** the API key you entered is sent in the "X-API-KEY" header of every request to the Propstack API at api.propstack.de, together with the parameters of the request (e.g. language, page, filter for the objects to import). No data about the visitors of your website is sent.
* **When it is sent:** when you validate the API key during the setup, when you start an import manually, during the automatic imports via WP-Cron (if enabled) and when you run an import via WP-CLI.
* **Downloaded files:** images and files of your objects and brokers are downloaded from the URLs contained in the API response (usually images.propstack.de, but also other public HTTPS hosts referenced by Propstack). Only HTTPS-URLs are accepted. Developers can restrict the allowed hosts with the filter "cfprop_allowed_file_hosts".

This API service is provided by Propstack: [terms of service](https://www.propstack.de/nutzungsbedingungen/), [privacy policy](https://www.propstack.de/datenschutz/).

### Repository, documentation and reliability

The development repository is hosted on [GitHub](https://github.com/threadi/connector-for-propstack).

We also provide a set of [hooks](https://github.com/threadi/connector-for-propstack/blob/master/doc/hooks.md) for developers.

The Propstack logo contained in the provided icons is a trademark of [Propstack GmbH](https://www.propstack.de).

Every new release of this plugin is only published if it meets the following conditions:

✅ Compliance with WordPress Coding Standards.
✅ PHPStan checks for potential errors.
✅ No exceptions in the PHP Unit Tests.

---

== Installation ==

1. Upload "connector-for-propstack" to the "/wp-content/plugins/" directory.
2. Activate the plugin through the "Plugins" menu in WordPress.
3. Run the setup. If you already have an API key from Propstack, enter it there. Otherwise, choose "Configure automatically": the setup opens Propstack with all required permissions already selected.
4. Save the new API key in Propstack, copy it and enter it in the setup.
5. Place your objects on your site using one of the blocks or shortcodes.

== Frequently Asked Questions ==

= What is the difference between the free and the Pro version? =

The free version imports your objects of the types "Apartment", "House" and "Garage" and displays them on your website with filter, list view and detail view. The list view shows up to 10 objects. It is free to use, permanently.

The Pro version displays your objects without any limit and adds all remaining object types such as "Plot", "Office" and "Store", projects with their units, considerably more data fields, 30 widgets (19 for objects, 11 for projects) with ready-made templates for page builders, additional blocks, contact forms that submit inquiries directly into Propstack, and personal support. The annual licence also includes up to 3 hours of setup service. You can find the current pricing on [our website](https://laolaweb.com/en/plugins/propstack-wordpress-plugin/).

= How do I create an API key in Propstack? =

The easiest way: choose "Configure automatically" in the setup or use the link next to the API key in the settings. Propstack then opens with all required permissions already selected. Save the API key there, copy it and paste it into WordPress.

To create it manually, log in to your Propstack account and open the API key administration under Admin > API keys. Click "Add API key" and either choose the "WP ImmoMakler" template or set the permissions for "Objects" and "Object status" to "Read". Copy the key and paste it into WordPress under "Settings > Connector for Propstack > Connection > API".

If you use the API v2, the key additionally needs read permissions for "Properties_options", "Properties_statuses" and "Brokers". Without them the import with the API v2 will fail or miss data. You can find the list of required permissions for both API versions in the help of the plugin settings ("Help" > "Insufficient Permissions for Propstack API").

A read-only key is sufficient. The plugin never needs write access to your CRM.

= Can I define the API key in the wp-config.php? =

Yes. Add `define( 'CFPROP_API_KEY', 'your-api-key' );` to your wp-config.php. The plugin then uses this key instead of the setting, does not store it in the database and shows the setting readonly. This also applies to Connector for Propstack Pro. To use the setting again, remove the constant.

= Will my objects be found by Google? =

Yes. Every object becomes a regular WordPress post type entry with its own URL, its own title tag and its own meta-description. Your list and detail views are delivered as indexable HTML from your own domain, so search engines treat them as your content. SEO plugins such as Yoast SEO, Rank Math or SEOPress can be used on them like on any other page.

= Does this plugin use iFrames? =

No. No iFrame is used to embed any data. Your objects are stored in your own WordPress database and rendered by your own site.

= Can I use the plugin with Elementor, Bricks or Avada? =

The import works regardless of which page builder you use. Creating and editing object templates inside a page builder requires the Pro version, which ships widgets and prepared templates for Avada, Avia (Enfold), Beaver Builder, Bold Builder, Breakdance, Bricks, Brizy, Divi 4, Divi 5, Elementor, Fusion Builder, GeneratePress Elements, Live Composer, Oxygen, Salient, SiteOrigin, Themify, WPBakery and Zion Builder.

In the free version you design your object views with the 11 blocks of the block editor, with shortcodes and with CSS.

= Can I show projects from Propstack, e.g. new buildings with several units? =

Yes, with Connector for Propstack Pro. Projects are imported together with their images, documents and links. Each project gets its own page with a list of its units, and each unit links back to its project. Units without own images show the images of their project. Visitors can send an inquiry about the whole project or about a single unit, and it goes to the responsible broker.

The free version imports the units as regular objects, but without the project they belong to.

= How do I send contact inquiries from my website to Propstack? =

In the free version, build a form with the form plugin of your choice, receive the submissions by email and enter them into Propstack manually.

With Connector for Propstack Pro this transfer happens automatically: inquiries from Avada Forms, BitForm, Contact Form 7, Elementor Forms, EverestForms, FluentForms, Formidable, GravityForms, NinjaForms, SureForms or WPForms are submitted directly into your Propstack account, with no manual step in between.

= Does Propstack receive data about my website visitors? =

No. The plugin communicates with the Propstack API only from your server, in order to import your own object data. Your visitors never connect to Propstack, so no visitor IP addresses or browser data are transferred. This is one of the practical differences to an embedded iFrame, which usually requires consent in your cookie banner.

= What happens to objects that are sold or archived? =

Objects that are no longer marketed in Propstack are removed from the import. Consider setting up redirects for their URLs so that existing links and search engine results do not end in a 404 error.

= Can I use the plugin without a Propstack account? =

The plugin can be installed without a Propstack account, but it cannot do anything useful without Propstack data. A Propstack account with API access is required.

= Where do I get support? =

For the free version, please use the [support forum](https://wordpress.org/support/plugin/connector-for-propstack/) here on WordPress.org. Pro customers get personal support directly from the developers, either through the "Questions? Ask here" function inside the plugin or by email.

== Screenshots ==

1. Setup leads you through the first steps
2. The Plugin settings
3. Configure which objects you want to import
4. Import the images of your objects
5. View your objects in the frontend

== Changelog ==

= @@VersionNumber@@ =
- Added widget "Similar objects" as block and shortcode
- Added support for the API key via constant "CFPROP_API_KEY" in wp-config.php
- Added search, grouping and examples for the fields in the settings
- Added overview of the possibilities for inquiries
- Rearranged the settings in fewer tabs
- Optimized uninstallation and reset for large amounts of data
- Optimized hints about the encryption of the API key
- Fixed some problems with lists of objects on detail pages

[older changes](https://github.com/threadi/connector-for-propstack/blob/master/changelog.md)
