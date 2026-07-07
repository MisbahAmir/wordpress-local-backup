=== Virtual Classroom for WordPress Pro ===
Contributors: elearningevolve, adeelraza_786@hotmail.com
Tags: BigBlueButton,BBB,bbb,bigbluebutton,videoconferencing,virtual classroom,web conferencing,online teaching,learning management,BigblueBottom,BigBlue,BigBottom
Requires at least: 5.1
Tested up to: 6.9.4  
Requires PHP: 7.2  
Stable tag: 6.1.0  
License: GPLv2 or later  
License URI: http://www.gnu.org/licenses/gpl-2.0.html  
Donate link: https://elearningevolve.com/  

Turns your WordPress site into an interactive Virtual Classroom using BigBlueButton

== Description ==

[BigBlueButton](http://bigbluebutton.org/ "BigBlueButton") is an open-source video conferencing system. This plugin integrates it into WordPress allowing teachers & instructors to manage their virtual classrooms.

For more information on setting up your own BigBlueButton server or for using an external hosting provider visit [https://elearningevolve.com/contact/](https://elearningevolve.com/contact/ "https://elearningevolve.com/contact/").

== Installation ==

Here's an overview of the installation.

   1. Log in as an admin and click on the Plugins menu on the sidebar.
   1. Click Add new.
   1. Upload the plugin zip file
   1. Activate the Plugin.
   1. Click on BBB Rooms in the sidebar and click on Server Settings.
   1. Fill out the URL of where the BigBlueButton server is running (be sure to add /bigbluebutton/ to the end of the URL) and it's salt. Then click on Save.
   1. Click on BBB Rooms in the sidebar.
   1. Add a new room and publish it.
   1. Click on BBB Rooms in the sidebar again and copy the token of your new room.
   1. Click on widgets under the Appearance menu.
   1. Find the BBB Rooms Widget. Then click and drag it to either the right, content or footer windows on the right of the screen depending on where you wish the BBB Rooms widget to appear.
   1. Enter the token you copied earlier into the widget and save it.
   1. You are ready to begin creating meetings and holding conferences.

== Frequently Asked Questions ==
**401 unauthorized error when BBB room window opens within the page**
It is required that your BBB hosting server supports the BBB room in an iFrame for our Pro plugin else the room window within a page will display a 401 unauthorized error when starting a meeting. The solution to add the iFrame support on BBB hosting server is mentioned on Github [here](https://github.com/bigbluebutton/bigbluebutton/issues/9998#issuecomment-678272306). Our list of [recommended BBB hosts](https://elearningevolve.com/blog/bigbluebutton-hosting/) already support this feature.

**How do I create meetings?**
After activating the BigBlueButton plugin, click on "BBB Rooms" and "Add New" and give the meeting a title and fill out the room details.

**How can users join the meetings?**

Users join meetings using a join room form. This form can be shown on a site as a sidebar element or as a page/post.

For setting up in the sidebar, add the BBB Rooms widget, as you do with any other widget, dragging the box to the position you want it to be in.

By default, each room will be on its own page, with the permalink listed in the BBB Rooms page on the admin panel. BBB Rooms can also be inserted into any post/page using the **[bigbluebutton] shortcode** with specified tokens, token1, token2 in the shortcode in the format, **[bigbluebutton token="token1,token2"]**.

**How can users view recordings?**

By default, each room will have its own page, which will display the room description, join button, and recordings.

To place recordings on a separate post/page, use the shortcode **[bigbluebutton type="recording"]**, with the room tokens of the desired recordings. For example, the recordings for the tokens, token1, token2 can be displayed using **[bigbluebutton type="recording" token="token1, token2"]**.

**How to let users select a specific BBB room to join from frontend**

Insert the token of your BBB Room that you would like the users to select from in the shortcode with this format, **[bigbluebutton token="token1,token2"]**.

**I've migrated my rooms. Now it says they're missing when I try to access them!**
Please try going to settings, and save permalinks. There is no need to change your permalink structure.

**I'm an admin and when I tried to enter a room, I couldn't enter as a moderator.**
Please try deactivating the plugin, and reactivating it again.

**Why sometimes the Name and Password are required, some others only the Name and others only the Password?**

The plugin gathers the much information it can from WordPress, but what will be taken depends on the configuration.

For registered users, their registered name or username will be taken as their Name.

For registered users whose role has been set for requiring always a password, only the Password will be required.

For anonymous users, the Name will be always required, but again the Password requirement will depend on the configuration. If Moderator/Attendee capability has been set for them no Password box will be shown in their join room form.

**How can I change the permissions of the users?**

You should install and activate the "Members" plugin by Justin Tadlock and in the Dashboard under the "Users" > "Roles", update the permissions.

To allow another user to create and edit rooms, assign them a role that has the permissions, activate_plugins and edit_bbb_rooms, publish_bbb_rooms, delete_bbb_rooms, delete_published_bbb_rooms, and edit_published_bbb_rooms. The permission structure is similar for posts and pages.

To allow another user to create and edit room categories, assign them a role that has the permissions, activate_plugins, and manage_categories. This does not give them permission to create rooms. They can only manage room categories.

To allow another user to join as moderator, viewer, or with a code, assign them to a role with one of the corresponding permissions, join_as_moderator_bbb_room, join_as_viewer_bbb_room, or join_with_password_bbb_room. By default, the owner of the room will always join their rooms as a moderator. The default does not apply to others' rooms.

To allow another user to manage recordings, assign them to a role that has the permissions, manage_bbb_room_recordings.

To allow another user to use shortcodes or the widget, assign them to a role that has the permissions, edit_bbb_rooms.

If there are no roles with the corresponding permissions, please create a custom role using the "Members" plugin and assign the permission to that role.

**Is there any way users can go directly into a meeting?**

Since version 1.3.4 it is possible to provide direct access to the meeting rooms by adding the meeting token ID to the shortcode: (eg. [bigbluebutton token="aa2817f3a1e1"]).

The joining form is the same, so with the right permission configuration users would be able to join meetings with one click.

**Why is it giving an error about creating a meeting room?**

Make sure you are using BigBlueButton 0.8 or higher. Ensure the server settings are configured correctly.

**How can I improve security?**

You should enable the curl extension in php.ini.

**I tried to preview my room, and nothing showed up!**

BBB Rooms may not be viewed until they are published. Please try again after publication.

**I want to edit my recordings. How do I do that?**

If a user has the capability to manage recordings, they will see a pencil icon next to the recording name and description. Click on the icon to start editing, and press enter to submit. A user can cancel editing by pressing the ESC key.

== Screenshots ==

1. BBB Rooms are a Content Type that has its own view.
2. BBB Rooms can be embedded into Posts, Pages, and other Content Types using shortcodes.
3. Multiple rooms can be accessed from the same Page or Post.
4. Server settings define where the meetings are hosted.
5. BBB Rooms can be managed through the Administrator Dashboard.
6. BBB Rooms can also be organized using Categories.

== Upgrade Notice ==

= 6.0.0 =
* ⚠️Important Notice: Please test on staging site before updating on a live site due to major changes to the plugin codebase.
* Major Upgrade: Pro plugin is 6.0.0 is a must to work with the Free plugin 3.0.0 major upgrade
* Major Upgrade: Updated all function names to comply with WordPress.org plugin standards
Updated all class names to comply with WordPress.org plugin standards
Updated all variable names to comply with WordPress.org plugin standards
* Breaking Changes: Significant refactoring of plugin codebase for WordPress.org compliance

== Changelog ==
= 6.1.0 =
* Fixed: WordPress email issue for Pro version flows
* Fixed: Recording shortcode display and recorded meetings view
* Fixed: Moderator login and "go back meeting" URL behavior from shortcodes
* Fixed: Copy buttons/copy URL issues tied to shortcodes and meeting name editing
* Fixed: Frontend meeting UI issues (start here / end meeting double frame, fullscreen)
* Fixed: BBB Rooms management bugs (config/timer sync) and improved license key display

= 6.0.0 =
* ⚠️Important Notice: Please test on staging site before updating on a live site due to major changes to the plugin codebase.
* Major Upgrade: Pro plugin is 6.0.0 is a must to work with the Free plugin 3.0.0 major upgrade
* Major Upgrade: Updated all function names to comply with WordPress.org plugin standards
Updated all class names to comply with WordPress.org plugin standards
Updated all variable names to comply with WordPress.org plugin standards
* Breaking Changes: Significant refactoring of plugin codebase for WordPress.org compliance

= 5.0.1 =
* Fixed: Translation strings now use actual default messages instead of placeholder keys so the correct text displays when translation files are missing or not loaded (presentation link text, room limit messages, permission errors, and related strings)
* Updated: Sample presentation PDF link changed to https://pdfobject.com/pdf/sample.pdf
* Updated: Regenerated .pot/.po translation files; compatibility tested with WordPress 6.9.1

= 5.0.0 =
* Updated: Default BBB hosting service switched to another hosting provider with [Free hosting plan](https://biggerbluebutton.com/plans). 
* Updated: Using a different Endpoint URL and secret by default in the plugin offered by Biggerbluebutton third-party hosting service

= 4.7.5 =
* Fixed: Countdown timer timezone issue - countdown now always uses WordPress site timezone for consistency
* Fixed: Countdown timer showing incorrect time for users in different timezones
* Updated: Countdown timer now ensures all users see the same countdown regardless of their browser timezone

= 4.7.4 =
* Updated: View All Create & Join Parameters documentation links in Settings -> Room Config

= 4.7.3 =
* Fixed: Warning for missing CSS file in the plugin. Resolved the issue reported [here](https://wordpress.org/support/topic/bbb-inner-window-css-error/)

= 4.7.2 =
* Fixed: Access codes not auto-generating on frontend module create room
* Fixed: recording option missing, and participant limit not configurable when adding a new room from frontend module
* Fixed: Room background from Room UI setting is not reflecting on the room
* Fixed: Load frontend module CSS/JS only on the module page and not site-wide

= 4.7.1 =
* Fixed: Instructor not able to add room from frontend module
* Fixed: frontend room module login not working

= 4.7.0 =
* Added: Support for LearnDash Instructor and Group Leader roles to access the frontend room management module
* Added: Display room shortcode in frontend module rooms list so it can be embedded with LearnDash frontend course creator by instructors

= 4.6.2 =
* Fixed: Shortcodes not working on frontend

= 4.6.1 =
* Fixed: Welcome message displaying as a URL in BBB chat window

= 4.6.0 =
* Fixed: Navbar and footer not changing as per background color set in plugin UI settings

= 4.5.2 =
* Fixed: Unable to Add rooms from Frontend Room management module when no existing rooms exist for moderator

= 4.5.1 =
* Fixed: Custom CSS entered from plugin settings was not working on some BBB hosts

= 4.5.0 =
* Added: Ability to add HTML markup in BBB Room welcome message
* Added: HTML editor added for BBB Rooms -> Setting -> Room UI -> Welcome Message

= 4.4.1 =
* Updated: Performance updates and speed optimization

= 4.4.0 =
* Added: Enable support to open room in iFrame window by default with BBB allowRequestsWithoutSession param
* Added: New setting option BBB Rooms -> Setting -> Room UI -> Join Fullscreen Button Text
* Added: New setting option BBB Rooms -> Setting -> Room UI -> Join Here Button Text
* Added: Ability to set custom button text on room join buttons

= 4.3.3 =
* Fixed: Remove max length limit for custom CSS setting field

= 4.3.2 =
* Fixed: Recording not displayed in some instances
* Fixed: Meeting not loading when mod security enabled on server with URL restriction

= 4.3.1 =
* Added: Check for room join errors before entering a room

= 4.3.0 =
* Added: Extensively customize all the Room Join Options [available in BBB](https://docs.bigbluebutton.org/administration/customize/#passing-custom-parameters-to-the-client-on-join) from Settings
* Added: Extensively customize all the Room Create Options [available in BBB](https://docs.bigbluebutton.org/development/api/#create) from Settings
* Added: New setting option BBB Rooms -> Setting -> Room Config -> Room Join Options
* Added: New setting option BBB Rooms -> Setting -> Room Config -> Room Create Options

= 4.2.0 =
* Added: New option to open recordings in full-screen on a separate page
* Added: BBB Rooms -> Setting -> Room UI -> Recording Fullscreen
* Updated: Improve layout for Recording list on room join page for mobile view

= 4.1.4 =
* Fixed: Redirect to frontend main room module page after room edit by instructor

= 4.1.3 =
* Fixed: Redirect to frontend main room module page after room create by instructor

= 4.1.2 =
* Added: New filter in plugin as 'virtual_classroom_pro_join_params' for BBB room join params modification 

= 4.1.1 =
* Fixed: Unable to Start meeting room from frontend room management module
* Fixed: Rooms not showing up in order on the frontend room management module

= 4.1.0 =
* Added: BBBHost.Cloud [test instance](https://elearningevolve.com/blog/hosting-virtual-classroom-for-wordpress/#start-test) start button on settings page
* Removed: BBBHost.Cloud credentials enforced on Pro plugin activation

= 4.0.1 =
* Updated: Plugin hosting notice on settings page

= 4.0.0 =
* Added: [Hosting guide](https://elearningevolve.com/blog/hosting-virtual-classroom-for-wordpress/) details on the plugin settings page.
* Added: Set BBBHost.Cloud [test instance](https://elearningevolve.com/blog/hosting-virtual-classroom-for-wordpress/#start-test) credentials as the default Endpoint URL and Secret
* Added: BBB Rooms will use the [BBBHost.Cloud](https://elearningevolve.com/blog/hosting-virtual-classroom-for-wordpress) test instance by default

= 3.1.0 =
* Added: Support for adding a meeting end redirect URL
* Added: New field under BBB Rooms-> Settings -> Room Config ->  Meeting End Redirect

= 3.0.0 =
* Added: Support for adding multiple BBB rooms on a single page
* Added: Support for adding multiple BBB room join forms on a single page
* Added: Support for adding multiple BBB room recordings on a single page

= 2.7.0 =
* Added: New option to add Custom CSS for the Room
* Added: BBB Rooms-> Settings -> Room UI ->  Custom CSS field to apply custom css rules for the room view

= 2.6.0 =
* Added: New option to hide the presentation from the default room view
* Added: Hide presentation from room view with BBB Rooms-> Settings -> Room UI ->  Hide Presentation

= 2.5.1 =
* Fixed: Recordings not working if recording URL is not HTTPS
* Fixed: 404 error for some recording URLs
* Removed: Nextcloud file upload option

= 2.5.0 =
* Added: Ability to add Nextcloud file upload URL from plugin settings to add documents directly from Nextcloud in BBB session
* Fixed: Join Here meeting button showing blank page

= 2.4.3 =
* Fixed: Join button UI issue on some browsers
* Fixed: Incorrect access code error when joining multiple rooms with shortcode [bigbluebutton_all_rooms] 

= 2.4.2 =
* Fixed: Ability to open BBB room in browser when Joining Fullscreen from BuddyBoss mobile App

= 2.4.1 =
* Fixed: Old recording is removed when a new meeting is started

= 2.4.0 =
* Added: New option to enable/disable Join Here button on the room page from BBB Rooms-> Settings -> Room UI 
* Updated: Increase logo display area in the BBB Room window

= 2.3.0 =
* Added: BBB Moderator user role for BBB room moderators

= 2.2.0 =
* Added: New field under BBB Rooms-> Settings -> Room Config ->  Remove Access code for Non Logged-in user
* Added: Ability to remove access code field for non logged in users via Room config

= 2.1.0 =
* Added: New recordings column in moderator manage rooms area
* Updated: Improve layout for moderator login page

= 2.0.0 =
* Added: New frontend room management section for moderators
* Added: Ability for moderators to View/Add/Edit BBB rooms from frontend
* Added: New shortcode to display moderator login form with [bigbluebutton_moderator_login]
* Added: New shortcode to display moderator room management area with [bigbluebutton_room_manage]
* Added: Automatically create new pages with moderator login and room manage shortcodes
* Added: Display the link for new page under BBB Rooms -> Settings -> Setup -> Frontend Moderator Login
* Added: Display the link for new page under BBB Rooms -> Settings -> Setup -> Frontend Moderator Rooms Manage

= 1.0.1 =
* Fixed: CreateRequestChanged: You called the create meeting request repeatedly with the same meeting ID - but other parameters changed
* Updated: Restrict room limit to admins or with user having capability can_limit_user_in_bbb_rooms
