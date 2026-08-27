=== Directorist Listing Tools ===
Contributors: your-username
Tags: directorist, listings, bulk, management, admin
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 2.2.26
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Advanced bulk listing management tools for Directorist plugin.

== Description ==

Directorist Listing Tools provides powerful bulk management features for Directorist listings, making it easy for administrators to manage large numbers of listings efficiently.

== Features ==

* **Bulk Delete Listings**: Delete multiple listings at once by entering comma-separated listing IDs
* **Pending Listings Manager**: View and manage all pending listings with bulk publish or delete actions
* **Listing Type Manager**: Set or change listing types for multiple listings simultaneously
* **Form Repairs**: Fix hidden Directorist add-listing form required validation flags without touching listings
* **Migration Repairs**: Normalize migrated Directorist directory metadata that can break archive/search rendering
* **Builder Preset Reload**: Restore known missing Directorist preset fields without touching published listings
* **Pricing Plans Tags Save Fix**: Normalizes malformed Directorist Tags field keys so plan settings save correctly
* **Directorist Admin Assets Fix**: Protects Directorist Settings and Directory Builder admin screens from admin asset optimization/static-file blocking conflicts
* **User Role Capability Repair**: Restore core role capabilities such as `read` from the User Roles tab when listing preview/submission flows break for low-privilege users

== Installation ==

1. Upload the `directorist-listing-tools` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to Directorist → Listing Tools in the admin menu

== Requirements ==

* WordPress 5.0 or higher
* PHP 7.4 or higher
* Directorist plugin (must be installed and activated)

== Frequently Asked Questions ==

= Do I need Directorist installed? =

Yes, this plugin requires Directorist to be installed and activated. The plugin will display a notice if Directorist is not active.

= What permissions are required? =

Administrators can access all tools. Non-administrator roles can access standard Listing Tools pages when granted `dlt_manage_listing_tools` from the User Roles tab. File Manager and Trash remain administrator-only.

= Can I undo bulk deletions? =

No, bulk deletions are permanent. Please be careful when using the bulk delete feature.

== Screenshots ==

1. Bulk Delete interface
2. Pending Listings Manager
3. Listing Type Manager

== Changelog ==

= 2.2.26 =
* Fixed Listing Tools admin page registration so roles granted `dlt_manage_listing_tools` can open the standard tools pages.
* Kept File Manager and File Trash administrator-only while hiding those tabs from non-administrator role managers.

= 2.2.25 =
* Added the core WordPress `read` capability to the User Roles repair tools so subscriber listing preview/submission issues can be fixed from wp-admin.
* Updated User Roles AJAX responses to reflect the effective capability state while preserving the existing add-only safety policy.

= 2.2.24 =
* Fixed the Directorist Settings page blank spacer caused by an empty viewport-height wrapper before the rendered settings app.

= 2.2.23 =
* Extended the Directorist admin assets compatibility fix to protect the multi-directory builder edit screen script.

= 2.2.22 =
* Added an optional Directorist admin assets compatibility fix for blank Settings and broken Directory Builder screens caused by admin asset optimization or static-file blocking.

= 2.2.21 =
* Added an optional admin email notification when a Directorist Pricing Plans package is activated after payment.

= 2.2.20 =
* Added an optional Directory Builder custom field persistence fix for Directorist All Listing Layout card views.

= 2.2.18 =
* Added an admin-only Migration Repairs tool for malformed migrated Directorist choice-field options, search-form references, and scalar card layout items.

= 2.2.17 =
* Extended Form Repairs with an optional mode for all required fields that are stored but not placed in the Add Listing Form.

= 2.2.16 =
* Added an admin-only Form Repairs tool to turn off hidden Listing Type required validation in Directorist directory builder data.

= 2.2.15 =
* Added File Manager trash/restore handling so accidental deletes can be recovered.
* Added an optional admin-controlled fatal error log for diagnosing front-end crashes.

= 2.2.7 =
* Added Pricing Plans Tags save compatibility fix.

= 2.2.3 =
* Added pricing type tab navigation to the Add Listing page.

= 1.0.0 =
* Initial release
* Bulk delete listings
* Pending listings manager
* Listing type manager

== Upgrade Notice ==

= 2.2.24 =
Removes the empty spacer that can push the Directorist Settings app below the visible admin viewport.

= 2.2.23 =
Protects the Directorist multi-directory builder edit script from admin asset blocking.

= 2.2.22 =
Adds a scoped Directorist admin asset protection fix for Settings and Directory Builder screens.

= 2.2.20 =
Adds an optional List View custom field save fix for Directorist All Listing Layout builder persistence.

= 2.2.18 =
Adds Migration Repairs for migrated Directorist metadata that can break listing archives or homepage listing shortcodes.

= 2.2.17 =
Form Repairs can now fix hidden required validation for Listing Type only or for all unplaced required fields.

= 2.2.16 =
Admins can now fix hidden Listing Type required validation from Directorist Tools -> Form Repairs.

= 2.2.15 =
File Manager deletes now move to a recoverable trash area when possible, and admins can enable fatal error logging only when needed.

= 2.2.7 =
Pricing Plans Tags settings now save correctly when a directory stores the Tags field key without brackets.

= 2.2.3 =
Pricing type tabs now open the configured Add Listing page with the selected directory type.

= 1.0.0 =
Initial release of Directorist Listing Tools.

