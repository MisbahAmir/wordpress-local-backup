=== Custom Exam Builder ===
Contributors: elearningevolve
Donate link: https://elearningevolve.com
Tags: learndash, quiz, exam, woocommerce, education
Requires at least: 6.0
Tested up to: 6.9.4
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Custom Exam Builder adds custom exam-building and question-cloning workflows for LearnDash quiz management.

== Description ==

Custom Exam Builder helps admins manage LearnDash quiz question cloning and custom exam flows with improved mapping consistency, scoring integrity, and secure admin-only actions.

== Installation ==

1. Upload the plugin folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Configure and use the plugin from the WordPress admin area.

== Frequently Asked Questions ==

= Who can clone questions? =

Only admin users with the proper capability can trigger cloning actions.

== Screenshots ==

1. Admin question list with clone action.
2. Cloned question reflected in quiz mapping.



== Changelog ==

= 1.1.2 =
* Reviewed clone question and CEB exam behavior to confirm how questions are selected and shown
* Completed testing changes and then reverted all temporary edits to keep the plugin on stable behavior
* Verified the current release keeps existing functionality working as expected without introducing new behavior

= 1.1.1 =

* The CEB quiz pool is now fully working in this version
* Quizzes are now correctly picked from the pool without issues

= 1.1.0 =

* Cloned questions now appear in the correct quiz more reliably.
* The admin clone action now opens the correct quiz context.
* Cloning is now admin-only for better safety and control.
* Question points and scoring details are copied more accurately.
* Old/unused clone code was removed for better stability.
* Small usability fixes were added for a smoother admin workflow.


