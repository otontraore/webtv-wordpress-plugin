=== Prestacenter WebTV ===
Contributors: prestacenter
Tags: youtube, video, playlist, streaming, webtv
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.5.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create a web TV from public YouTube channels or playlists. Includes an embedded player, video search, categories, sorting and an editorial schedule.

== Description ==

Prestacenter WebTV lets you display a YouTube-based web TV on your WordPress website using the [webtv] shortcode.

Features:
* Use one or more public YouTube playlists.
* Use a public YouTube channel ID, handle or channel URL.
* Display videos in an embedded privacy-enhanced YouTube player.
* Search videos by title.
* Filter videos by category.
* Sort videos from newest to oldest or oldest to newest.
* Let visitors choose how many videos to display.
* Display an editorial schedule.
* Configure the channel title, tagline, logo and colors.
* Optionally connect a YouTube Data API v3 key to retrieve extended channel data and detect live streams.
* Cache YouTube results to reduce external requests and API quota usage.

The plugin does not host or upload video files. Videos are streamed by YouTube and remain subject to YouTube availability, access restrictions and terms.

== Installation ==

1. Upload the `prestacenter-webtv` folder to the `/wp-content/plugins/` directory, or install the ZIP file through the WordPress Plugins screen.
2. Activate **Prestacenter WebTV** from the Plugins screen.
3. Open **Prestacenter WebTV** in the WordPress administration menu.
4. Choose playlist mode or channel mode and configure your public YouTube source.
5. Add the `[webtv]` shortcode to any page or post where the player should appear.

== Configuration ==

=== Playlist mode ===

Add one public playlist per line using this format:

`PLAYLIST_ID|Category|Display name`

Example:

`PLxxxxxxxxxxxxxxxx|News|Latest news`

=== Channel mode ===

Enter a YouTube channel ID (starting with UC), a channel handle such as `@channelname`, or a public YouTube channel URL.

=== YouTube API key (optional) ===

A YouTube Data API v3 key is optional for public RSS feeds and playlist mode. It enables extended channel retrieval and live-stream detection in channel mode.

Restrict your API key to YouTube Data API v3 in Google Cloud Console. Where possible, also restrict it to the outbound IP addresses of your hosting server. Do not share the key publicly.

=== Editorial schedule ===

Add one item per line using this format:

`YYYY-MM-DD HH:MM|PLAYLIST_ID|Program title`

The schedule is an editorial display. It does not automatically start or broadcast a live stream.

== Frequently Asked Questions ==

= Does the plugin host video files? =

No. The plugin displays public YouTube videos using YouTube's player. Video files are not uploaded to or stored by your WordPress website.

= Is a YouTube API key required? =

No. Public playlist and channel feeds can be used without an API key. A key is needed for extended channel retrieval and live-stream detection.

= Why are some videos missing? =

YouTube controls feed availability and video access. Private, deleted, age-restricted, region-restricted or otherwise unavailable videos may not be displayed or played. YouTube may also limit the number of feed items returned.

= Does the schedule broadcast programs automatically? =

No. It displays upcoming editorial items only. It does not schedule or initiate a YouTube broadcast.

== Screenshots ==

1. The public WebTV interface, showing the embedded video player, available programs and video navigation. (assets/screenshots/screenshot-1.png)
2. The Prestacenter WebTV administration page, showing channel identity, video source, playlists, cache and programming settings. (assets/screenshots/screenshot-2.png)

== External Services ==

This plugin connects to YouTube and Google services to retrieve public video information and display video playback.

* YouTube video feeds are requested from YouTube when the plugin retrieves public channel or playlist videos. See the [YouTube Terms of Service](https://www.youtube.com/t/terms) and [Google Privacy Policy](https://policies.google.com/privacy).
* If a YouTube Data API key is configured, the WordPress server sends API requests to the YouTube Data API at Google to retrieve channel videos and check for live streams. The API key is sent to Google as part of those requests. See the [YouTube API Services Terms of Service](https://developers.google.com/youtube/terms/api-services-terms-of-service).
* The visitor's browser loads the YouTube privacy-enhanced embedded player and YouTube's iframe player script when a page containing the shortcode is viewed. The browser may connect to YouTube domains to play the selected video.
* Video thumbnails are loaded from YouTube image servers.

The plugin does not send WordPress account credentials or website content to these services. YouTube and Google may process connection data such as IP address, browser information and requested video identifiers under their own policies.

== Upgrade Notice ==

= 2.5.4 =
* This release improves YouTube API caching, input validation and external request handling. Existing settings are preserved.

== Changelog ==

= 2.5.4 =
* Prepared plugin metadata and documentation for WordPress.org submission.
* Removed the unsolicited external promotional link from the public player footer.

= 2.5.3 =
* Hardened settings validation and external HTTP requests.
* Added caching for YouTube API results, live detection and failed lookups.
* Validated YouTube channel hosts and video identifiers.

= 2.5.2 =
* Added sorting by publication date.

= 2.5.1 =
* Improved YouTube channel handle resolution.
