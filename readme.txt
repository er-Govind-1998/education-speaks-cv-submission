=== Education Speaks CV Submission ===
Contributors: goverdhverma
Tags: cv, job application, form, submission, dashboard, admin, education
Requires at least: 5.0
Requires PHP: 7.2
Tested up to: 6.4
Stable tag: 1.0.2
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

CV submission form and admin dashboard for Education Speaks.

== Description ==

Education Speaks CV Submission is a comprehensive plugin designed to manage CV submissions and applications for educational organizations. It provides:

- **Frontend CV Submission Form**: Elementor-compatible form for collecting CV submissions
- **Admin Dashboard**: Comprehensive application management interface
- **Application Scoring System**: Automatic scoring based on qualification, experience, role, and other criteria
- **Status Management**: Track applications through various statuses (pending, qualified, possible, unqualified)
- **Email Notifications**: Automated email updates for status changes
- **CSV Export**: Export applications to CSV for reporting and analysis
- **Advanced Filtering**: Filter applications by school, nationality, role, score range, and status
- **Custom Scoring Configuration**: Configurable point values for different qualification levels and experience ranges

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/education-speaks-cv-submission` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Navigate to the Education Speaks menu in the WordPress admin to configure the plugin.
4. Create a CV submission form using Elementor or add the shortcode to your pages.

== Frequently Asked Questions ==

= How do I create a CV submission form? =
The plugin integrates with Elementor. You can create a form using Elementor's form widget and the plugin will automatically handle the submission and scoring.

= Can I customize the scoring system? =
Yes, you can customize point values for qualifications, experience levels, roles, and other criteria through the admin dashboard under Education Speaks > Point Configuration.

= How do I export applications? =
Navigate to the Applications tab in the admin dashboard and use the Export to CSV button to download application data.

= What information is collected from submissions? =
The plugin collects name, email, phone, nationality, country of residence, current/applied schools, role, qualification level, years of experience, specialisms, key strengths, CV file URL, and consent information.

== Screenshots ==

1. Admin Dashboard - Application list with filtering and status management
2. Point Configuration - Customize scoring system
3. Application Details - View complete submission information
4. Email Notifications - Send status update emails to applicants

== Changelog ==

= 1.0.2 =
* Improved security: Added nonce verification to all AJAX handlers
* Added permission checks for admin operations
* Enhanced database query safety with prepared statements
* Improved error handling and user feedback

= 1.0.1 =
* Added internationalization support
* Improved form validation
* Fixed email notification formatting

= 1.0.0 =
* Initial release
* Core functionality for CV submission and management
* Admin dashboard with filtering and export
* Automatic scoring system
* Email notification system

== Upgrade Notice ==

= 1.0.2 =
Security update: All AJAX handlers now properly verify nonces and user permissions. Recommended for all users.

== Support ==

For support, please visit https://eshatechnologies.in

== Disclaimer ==

This plugin is provided as-is. The developer assumes no responsibility for any damages or data loss that may occur from using this plugin. Always backup your database before installing new plugins.

== Requirements ==

- WordPress 5.0 or higher
- PHP 7.2 or higher
- Elementor (for form functionality)
- MySQL 5.6+

== License ==

This plugin is licensed under the GPL v2 or later. See LICENSE file for details.
