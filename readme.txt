=== Lazy load images and background images ===
Contributors: jahidcse
Tags: lazy load, background image, iframe lazy load, elementor, performance
Requires at least: 6.2
Tested up to: 7.2
Stable tag: 1.2.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://wpassisthub.com/

Lazy load images, CSS background images and iframes. Lightweight, no jQuery, works with Elementor and the block editor.

== Description ==

Pages load faster when the browser fetches only what visitors can see. This plugin delays off-screen images, background images and iframes until visitors scroll near them.

WordPress already lazy loads many images. This plugin covers more of the page: images in templates and page builders, inline CSS backgrounds, and Elementor backgrounds.

= What it lazy loads =

* Images, with a loader you can replace with your own
* Inline CSS background images, including Cover and Group blocks
* Elementor section, column and container backgrounds
* Iframes, such as embedded videos and maps

= Built to stay out of the way =

* The first images on a page load right away
* The front-end script is small and does not use jQuery
* Backgrounds still appear when JavaScript is off
* No external requests

= Control what is delayed =

Add the class `skip-lazy` to an element to leave it alone. Add the class `bgimglazy-bg` to lazy load a background that is set in your own stylesheet.

== Installation ==

1. In your dashboard, go to Plugins > Add New and search for "Lazy load images and background images".
2. Install and activate the plugin.
3. Open LazyLoad Settings in the admin menu to choose what is lazy loaded.

== Frequently Asked Questions ==

= Does it work with Elementor backgrounds? =

Yes. Classic image backgrounds on Elementor sections, columns and containers are lazy loaded.

= Are backgrounds from my theme's stylesheet lazy loaded? =

Not automatically. Add the class `bgimglazy-bg` to the element that has the background.

= How do I exclude an image or a section? =

Add the class `skip-lazy` to it.

= I changed a setting but the page looks the same. Why? =

Clear the cache of your caching plugin or host, then reload the page.

== Screenshots ==

1. LazyLoad Settings

== Changelog ==

= 1.2.0 =

* Fixed: The settings page showed "The requested page does not exist" when another plugin using the same options framework was active
* Added: Iframe lazy loading
* Added: Compatibility with WordPress 7.2
* Added: `skip-lazy` class to exclude an element and `bgimglazy-bg` class to include a stylesheet background
* Improved: Off-screen files are now held back before the browser requests them
* Improved: New settings page built on the WordPress Settings API; your saved settings are kept
* Improved: The front-end script no longer needs jQuery
* Fixed: Gradient and multiple background images could break
* Fixed: Bulk and WP-CLI activation was interrupted by the settings redirect
* Removed: The bundled options framework and its external Font Awesome files
* Changed: Requires WordPress 6.2 and PHP 7.4

= 1.1.0 =

* Added: Compatibility with WordPress 7.0

= 1.0.9 =

* Fixed: Deprecated issue Fixed
* Added: Compatibility with WordPress 6.8

= 1.0.8 =

* Added: Compatibility with WordPress 6.7
* Added: plugin Activate Hook

= 1.0.7 =

* Added: Compatibility with WordPress 6.6

= 1.0.6 =

* Added: Compatibility with WordPress 6.5
* Removed: Auto Redirect to the Setting Page
* Fixed: PHP deprecated issue

= 1.0.5 =

* Added: Compatibility with WordPress 6.4

= 1.0.4 =

* Added: Compatibility with WordPress 6.3

= 1.0.3 =

* Update: Settings Page
* Update: Readme Update

= 1.0.2 =

* Added: Compatibility with WordPress 6.2

= 1.0.1 =
* Added: Settings Page
* Added: Settings Dependency

= 1.0.0 =
* Initial version
