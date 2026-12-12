=== Pulsewise – Heartbeat API Control ===
Contributors: n4th4ndev
Tags: heartbeat, heartbeat api, admin-ajax, performance, server load
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Disable or slow down the WordPress Heartbeat API to cut admin-ajax.php CPU load on the dashboard, editor and front end. Imports Heartbeat Control.

== Description ==

WordPress keeps every open admin tab talking to your server through the Heartbeat API: one `admin-ajax.php` request every 60 seconds, per tab, per user. On shared hosting, a few forgotten tabs are enough to eat CPU and trigger "resource limit" warnings.

Pulsewise lets you decide, for each part of your site, what Heartbeat does:

* **Dashboard** — every admin screen except the post editor.
* **Post editor** — editing a post or a page.
* **Front end** — your public site, when a theme or a plugin loads Heartbeat there.

For each one: leave it as WordPress sets it, slow it down (one call every 15 to 300 seconds), or disable it completely. No code, no configuration file: three choices on one settings page.

= Features =

* Three zones, three choices each, as described above.
* A local counter at the top of the settings page: how many Heartbeat calls were avoided over the last 7 days. It is computed on your site; nothing is sent anywhere.
* Automatic import of your settings from **Heartbeat Control** (by WP Rocket), which has not been updated since August 2023. Activate this plugin, check the imported settings, deactivate the old one.
* Clean uninstall: every option the plugin created is removed.
* Works with the block editor and the classic editor. Turning Heartbeat off keeps the scripts that depend on it (autosave, login expiry) loading without errors.

= Privacy =

The plugin does not track you or your visitors and makes no external request.

To count avoided calls, a small first-party cookie named `hbcr_visible` stores, for logged-in users only, how many seconds slowed or turned-off screens stayed visible. It is read and cleared by your own site and never leaves it.

== Installation ==

1. In your admin, go to **Plugins › Add New Plugin**, search for "Pulsewise", then click **Install Now** and **Activate**.
2. Go to **Settings › Pulsewise**.
3. Choose what Heartbeat does on the dashboard, in the post editor and on the front end, then click **Save Changes**.

If Heartbeat Control is installed, its settings are imported on activation. Check them, then deactivate Heartbeat Control on the Plugins screen.

== Frequently Asked Questions ==

= What is the WordPress Heartbeat API? =

A script that sends a request to `admin-ajax.php` at a regular interval while a WordPress page is open. WordPress uses it to warn you when someone else edits the same post, to tell you when your session has expired, and for plugins that need live updates.

= Is it safe to turn Heartbeat off? =

On the dashboard and the front end, usually yes. In the post editor, turning it off stops the warning shown when two people edit the same post, and the classic editor's autosave. If several people edit content, slow it down in the editor instead of turning it off.

= Which interval should I choose? =

Start with 120 seconds on the dashboard and the post editor. If your host still reports high CPU use, turn Heartbeat off on the dashboard.

= How is the counter calculated? =

While a slowed or turned-off screen is visible to a logged-in user, its visible time is added up. WordPress would send one call every 60 seconds during that time; the counter shows the difference with what your settings allow. Tabs left in the background are not counted, so the number is a low estimate.

= I used Heartbeat Control. Do I lose my settings? =

No. They are imported automatically when you activate this plugin, as long as you have not saved settings in Pulsewise before. Heartbeat Control's own settings are left untouched.

= Does the plugin work on multisite? =

Yes. Settings are per site. Uninstalling removes the plugin's data from every site of the network.

== Screenshots ==

1. Settings page: counter of avoided calls and the three zones.

== Changelog ==

= 1.0.0 =
* First release: Heartbeat per zone (dashboard, post editor, front end), 7-day local counter, import from Heartbeat Control, English and French.

== Upgrade Notice ==

= 1.0.0 =
First release.
