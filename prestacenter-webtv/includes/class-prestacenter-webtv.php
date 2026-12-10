<?php
if (!defined('ABSPATH')) exit;

final class Prestacenter_WebTV {
    private static $instance = null;

    public static function instance() {
        if (null === self::$instance) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_menu', array($this, 'admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_enqueue_scripts', array($this, 'register_assets'));
        add_shortcode('webtv', array($this, 'render_shortcode'));
    }

    private function defaults() {
        return array(
            'channel_name' => 'Prestacenter WebTV',
            'tagline' => 'Votre télévision en ligne',
            'logo_url' => '',
            'primary' => '#e50914',
            'background' => '#101116',
            'playlists' => '',
            'source_mode' => 'playlist',
            'channel_identifier' => '',
            'youtube_api_key' => '',
            'shuffle' => 0,
            'schedule' => '',
            'cache_minutes' => 15
        );
    }

    private function options() {
        $stored = get_option('prestacenter_webtv_options', array());
        if (!is_array($stored)) $stored = array();
        return wp_parse_args($stored, $this->defaults());
    }

    public function admin_menu() {
        add_menu_page('Prestacenter WebTV', 'Prestacenter WebTV', 'manage_options', 'prestacenter-webtv', array($this, 'settings_page'), 'dashicons-video-alt3', 26);
    }

    public function register_settings() {
        register_setting('prestacenter_webtv_group', 'prestacenter_webtv_options', array($this, 'sanitize_options'));
    }

    public function sanitize_options($input) {
        if (!is_array($input)) {
            return $this->options();
        }
        $defaults = $this->defaults();
        $output = $defaults;
        $scalar = static function ($value, $fallback = '') {
            return is_scalar($value) ? (string) $value : $fallback;
        };
        $output['channel_name'] = sanitize_text_field($scalar($input['channel_name'] ?? $defaults['channel_name'], $defaults['channel_name']));
        $output['tagline'] = sanitize_text_field($scalar($input['tagline'] ?? $defaults['tagline'], $defaults['tagline']));
        $output['logo_url'] = esc_url_raw($scalar($input['logo_url'] ?? ''));
        $output['primary'] = sanitize_hex_color($scalar($input['primary'] ?? '')) ?: $defaults['primary'];
        $output['background'] = sanitize_hex_color($scalar($input['background'] ?? '')) ?: $defaults['background'];
        $output['source_mode'] = ($scalar($input['source_mode'] ?? '') === 'channel') ? 'channel' : 'playlist';
        $output['channel_identifier'] = sanitize_text_field(trim($scalar($input['channel_identifier'] ?? '')));
        $output['playlists'] = $this->sanitize_playlists($scalar($input['playlists'] ?? ''));
        $output['shuffle'] = empty($input['shuffle']) ? 0 : 1;
        $output['schedule'] = sanitize_textarea_field($scalar($input['schedule'] ?? ''));
        $output['cache_minutes'] = max(5, min(1440, absint($scalar($input['cache_minutes'] ?? 15, '15'))));
        $current = get_option('prestacenter_webtv_options', array());
        if (!is_array($current)) $current = array();
        $current_key = isset($current['youtube_api_key']) && is_scalar($current['youtube_api_key']) ? (string) $current['youtube_api_key'] : '';
        if (!empty($input['remove_youtube_api_key'])) {
            $output['youtube_api_key'] = '';
        } elseif (!empty($input['youtube_api_key']) && is_scalar($input['youtube_api_key'])) {
            $output['youtube_api_key'] = sanitize_text_field(trim((string) $input['youtube_api_key']));
        } else {
            $output['youtube_api_key'] = $current_key;
        }
        return $output;
    }

    private function sanitize_playlists($raw) {
        $rows = array();
        foreach (preg_split('/[\r\n]+/', (string) $raw) as $line) {
            $parts = array_map('trim', explode('|', $line, 3));
            if (empty($parts[0]) || !preg_match('/^[A-Za-z0-9_-]{10,}$/', $parts[0])) continue;
            $category = sanitize_text_field($parts[1] ?? 'Général');
            $label = sanitize_text_field($parts[2] ?? $category);
            $rows[$parts[0]] = $parts[0] . '|' . ($category ?: 'Général') . '|' . ($label ?: 'Playlist');
        }
        return implode("\n", array_values($rows));
    }

    public function settings_page() {
        if (!current_user_can('manage_options')) return;
        $o = $this->options();
        ?>
        <div class="wrap">
            <h1>Prestacenter WebTV</h1>
            <form method="post" action="options.php">
                <?php settings_fields('prestacenter_webtv_group'); ?>
                <h2>Identité de la chaîne</h2>
                <table class="form-table">
                    <tr><th>Nom de la chaîne</th><td><input class="regular-text" name="prestacenter_webtv_options[channel_name]" value="<?php echo esc_attr($o['channel_name']); ?>"></td></tr>
                    <tr><th>Sous-titre</th><td><input class="regular-text" name="prestacenter_webtv_options[tagline]" value="<?php echo esc_attr($o['tagline']); ?>"></td></tr>
                    <tr><th>URL du logo</th><td><input class="regular-text" type="url" name="prestacenter_webtv_options[logo_url]" value="<?php echo esc_attr($o['logo_url']); ?>"></td></tr>
                    <tr><th>Couleur principale</th><td><input type="color" name="prestacenter_webtv_options[primary]" value="<?php echo esc_attr($o['primary']); ?>"></td></tr>
                    <tr><th>Couleur de fond</th><td><input type="color" name="prestacenter_webtv_options[background]" value="<?php echo esc_attr($o['background']); ?>"></td></tr>
                </table>
                <h2>Source des vidéos</h2>
                <table class="form-table">
                    <tr><th>Mode de diffusion</th><td><select name="prestacenter_webtv_options[source_mode]"><option value="playlist" <?php selected('playlist', $o['source_mode']); ?>>Playlists YouTube</option><option value="channel" <?php selected('channel', $o['source_mode']); ?>>Chaîne YouTube</option></select></td></tr>
                    <tr><th>Handle, URL ou ID de chaîne</th><td><input class="regular-text" name="prestacenter_webtv_options[channel_identifier]" value="<?php echo esc_attr($o['channel_identifier']); ?>" placeholder="@nomdelachaine"></td></tr>
                    <tr><th>Clé API YouTube (facultative)</th><td><input class="regular-text" type="password" autocomplete="new-password" name="prestacenter_webtv_options[youtube_api_key]" value="" placeholder="<?php echo !empty($o['youtube_api_key']) ? esc_attr('Clé enregistrée - laisser vide pour la conserver') : esc_attr('Saisissez votre clé API'); ?>"><p class="description">Une clé est nécessaire pour détecter un direct en cours et utiliser la récupération API étendue en mode chaîne. Les flux RSS publics restent disponibles sans clé. Dans Google Cloud, limitez la clé à YouTube Data API v3 et, si possible, aux adresses IP sortantes de votre hébergement. La vérification des directs est mise en cache pour limiter la consommation du quota API.</p><?php if (!empty($o['youtube_api_key'])) : ?><label><input type="checkbox" name="prestacenter_webtv_options[remove_youtube_api_key]" value="1"> Supprimer la clé enregistrée</label><?php endif; ?></td></tr>
                </table>
                <h2>Playlists</h2>
                <p>Une playlist par ligne : <code>ID_PLAYLIST|Catégorie|Nom affiché</code></p>
                <textarea class="large-text code" rows="8" name="prestacenter_webtv_options[playlists]"><?php echo esc_textarea($o['playlists']); ?></textarea>
                <table class="form-table">
                    <tr><th>Lecture aléatoire</th><td><label><input type="checkbox" name="prestacenter_webtv_options[shuffle]" value="1" <?php checked(1, (int) $o['shuffle']); ?>> Mélanger les vidéos au renouvellement du cache</label></td></tr>
                    <tr><th>Durée du cache (minutes)</th><td><input type="number" min="5" max="1440" name="prestacenter_webtv_options[cache_minutes]" value="<?php echo esc_attr($o['cache_minutes']); ?>"></td></tr>
                </table>
                <h2>Programmation</h2>
                <p>Une émission par ligne : <code>AAAA-MM-JJ HH:MM|ID_PLAYLIST|Titre</code></p>
                <textarea class="large-text code" rows="6" name="prestacenter_webtv_options[schedule]"><?php echo esc_textarea($o['schedule']); ?></textarea>
                <?php submit_button('Enregistrer la configuration'); ?>
            </form>
            <hr><p>Shortcode : <code>[webtv]</code></p>
        </div>
        <?php
    }

    public function register_assets() {
        wp_register_style('prestacenter-webtv', PRESTACENTER_WEBTV_URL . 'assets/css/prestacenter-webtv.css', array(), PRESTACENTER_WEBTV_VERSION);
        wp_register_script('prestacenter-webtv', PRESTACENTER_WEBTV_URL . 'assets/js/prestacenter-webtv.js', array(), PRESTACENTER_WEBTV_VERSION, true);
    }

    private function playlist_rows($raw) {
        $rows = array();
        foreach (preg_split('/[\r\n]+/', (string) $raw) as $line) {
            $parts = array_map('trim', explode('|', $line, 3));
            if (empty($parts[0]) || !preg_match('/^[A-Za-z0-9_-]{10,}$/', $parts[0])) continue;
            $rows[] = array('id' => $parts[0], 'category' => ($parts[1] ?? '') ?: 'Général', 'label' => ($parts[2] ?? '') ?: (($parts[1] ?? '') ?: 'Playlist'));
        }
        return $rows;
    }

    private function api_request($endpoint, $params, $key) {
        $allowed_endpoints = array('channels', 'playlistItems', 'search');
        if (!in_array($endpoint, $allowed_endpoints, true) || $key === '') return false;

        $params['key'] = $key;
        $url = add_query_arg($params, 'https://www.googleapis.com/youtube/v3/' . $endpoint);
        $response = wp_safe_remote_get($url, array(
            'timeout' => 12,
            'redirection' => 2,
            'limit_response_size' => 2097152,
            'headers' => array('Accept' => 'application/json')
        ));
        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) return false;

        $body = wp_remote_retrieve_body($response);
        if (!is_string($body) || $body === '' || strlen($body) > 2097152) return false;
        $data = json_decode($body, true);
        return is_array($data) && json_last_error() === JSON_ERROR_NONE ? $data : false;
    }

    private function normalize_channel($identifier) {
        $identifier = trim(str_replace('\\', '', (string) $identifier));
        if (preg_match('/^UC[A-Za-z0-9_-]{20,}$/', $identifier)) return array('type' => 'id', 'value' => $identifier);
        if (preg_match('~^https?://~i', $identifier) || preg_match('~^(www\.)?youtube\.com/~i', $identifier)) {
            $url = preg_match('~^https?://~i', $identifier) ? $identifier : 'https://' . $identifier;
            $parts = wp_parse_url($url);
            $host = strtolower($parts['host'] ?? '');
            $path = trim($parts['path'] ?? '', '/');
            $allowed_hosts = array('youtube.com', 'www.youtube.com', 'm.youtube.com');
            if (!in_array($host, $allowed_hosts, true) || !empty($parts['user']) || !empty($parts['pass']) || !empty($parts['port'])) {
                return array('type' => 'invalid', 'value' => '');
            }
            if (preg_match('~^channel/(UC[A-Za-z0-9_-]{20,})~i', $path, $m)) return array('type' => 'id', 'value' => $m[1]);
            if (preg_match('~^user/([^/]+)~i', $path, $m)) return array('type' => 'username', 'value' => rawurldecode($m[1]));
            if (preg_match('~^@([^/]+)~', $path, $m)) return array('type' => 'handle', 'value' => rawurldecode($m[1]));
            return array('type' => 'invalid', 'value' => '');
        }
        if ($identifier === '') return array('type' => 'empty', 'value' => '');
        $handle = ltrim($identifier, '@');
        if (!preg_match('/^[A-Za-z0-9._-]{3,100}$/', $handle)) return array('type' => 'invalid', 'value' => '');
        return array('type' => 'handle', 'value' => $handle);
    }

    private function resolve_channel_id($identifier, $key = '') {
        $normalized = $this->normalize_channel($identifier);
        if ($normalized['type'] === 'id') return $normalized['value'];
        if ($normalized['type'] === 'empty' || $normalized['type'] === 'invalid') return '';
        $cache_key = 'pc_webtv_channel_' . md5($normalized['type'] . '|' . $normalized['value']);
        $cached_id = get_transient($cache_key);
        if (is_string($cached_id) && preg_match('/^UC[A-Za-z0-9_-]{20,}$/', $cached_id)) return $cached_id;
        if (get_transient($cache_key . '_failed')) return '';
        if ($key !== '') {
            $params = array('part' => 'id', 'maxResults' => 1);
            if ($normalized['type'] === 'username') $params['forUsername'] = $normalized['value'];
            else $params['forHandle'] = ltrim($normalized['value'], '@');
            $data = $this->api_request('channels', $params, $key);
            if (!empty($data['items'][0]['id'])) {
                $channel_id = sanitize_text_field($data['items'][0]['id']);
                set_transient($cache_key, $channel_id, DAY_IN_SECONDS);
                return $channel_id;
            }
        }
        $base_url = ($normalized['type'] === 'username') ? 'https://www.youtube.com/user/' . rawurlencode($normalized['value']) : 'https://www.youtube.com/@' . rawurlencode($normalized['value']);
        $urls = array($base_url, $base_url . '/about', $base_url . '/videos');
        $patterns = array(
            '/"channelId"\s*:\s*"(UC[A-Za-z0-9_-]{20,})"/i',
            '/"externalId"\s*:\s*"(UC[A-Za-z0-9_-]{20,})"/i',
            '/"externalChannelId"\s*:\s*"(UC[A-Za-z0-9_-]{20,})"/i',
            '/"browseId"\s*:\s*"(UC[A-Za-z0-9_-]{20,})"/i',
            '/itemprop=["\']channelId["\'][^>]*content=["\'](UC[A-Za-z0-9_-]{20,})["\']/i',
            '/content=["\'](UC[A-Za-z0-9_-]{20,})["\'][^>]*itemprop=["\']channelId["\']/i',
            '/"channel_id"\s*:\s*"(UC[A-Za-z0-9_-]{20,})"/i'
        );
        foreach ($urls as $url) {
            $response = wp_safe_remote_get($url, array(
                'timeout' => 12,
                'redirection' => 3,
                'limit_response_size' => 2097152,
                'headers' => array(
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                    'Accept-Language' => 'en-US,en;q=0.9'
                )
            ));
            if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) continue;
            $html = wp_remote_retrieve_body($response);
            if (!is_string($html) || $html === '' || strlen($html) > 2097152) continue;
            $html = html_entity_decode(str_replace(array('\\u003d', '\\u0026', '\\u003c', '\\u003e', '\\"'), array('=', '&', '<', '>', '"'), $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $html, $match)) {
                    $channel_id = sanitize_text_field($match[1]);
                    set_transient($cache_key, $channel_id, DAY_IN_SECONDS);
                    return $channel_id;
                }
            }
        }
        set_transient($cache_key . '_failed', 1, 10 * MINUTE_IN_SECONDS);
        return '';
    }

    private function live_video($channel_id, $key) {
        $cache_key = 'pc_webtv_live_' . md5($channel_id);
        $cached = get_transient($cache_key);
        if (is_array($cached) && isset($cached['checked_at'])) {
            return !empty($cached['video']) && is_array($cached['video']) ? $cached['video'] : false;
        }

        $data = $this->api_request('search', array('part' => 'id,snippet', 'channelId' => $channel_id, 'eventType' => 'live', 'type' => 'video', 'maxResults' => 1), $key);
        if (empty($data['items'][0]['id']['videoId'])) {
            set_transient($cache_key, array('checked_at' => time(), 'video' => false), 30 * MINUTE_IN_SECONDS);
            return false;
        }
        $item = $data['items'][0];
        $id = sanitize_text_field($item['id']['videoId']);
        if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
            set_transient($cache_key, array('checked_at' => time(), 'video' => false), 30 * MINUTE_IN_SECONDS);
            return false;
        }
        $thumbs = $item['snippet']['thumbnails'] ?? array();
        $thumb = $thumbs['high']['url'] ?? ($thumbs['medium']['url'] ?? 'https://i.ytimg.com/vi/' . rawurlencode($id) . '/hqdefault.jpg');
        $video = array('id' => $id, 'title' => sanitize_text_field($item['snippet']['title'] ?? 'Direct en cours'), 'thumbnail' => esc_url_raw($thumb), 'published_ts' => time(), 'date' => 'EN DIRECT', 'category' => 'Direct', 'playlist_label' => 'Chaîne YouTube', 'playlist_id' => $channel_id, 'is_live' => true);
        set_transient($cache_key, array('checked_at' => time(), 'video' => $video), 30 * MINUTE_IN_SECONDS);
        return $video;
    }

    private function channel_api_videos($identifier, $key, $options) {
        $channel_id = $this->resolve_channel_id($identifier, $key);
        if (!$channel_id) return false;

        $cache_key = 'pc_webtv_api_videos_' . md5($channel_id);
        $cached = get_transient($cache_key);
        if (is_array($cached)) return $cached;
        $failure_key = $cache_key . '_failed';
        if (get_transient($failure_key)) return false;

        $live = $this->live_video($channel_id, $key);
        $channel = $this->api_request('channels', array('part' => 'contentDetails', 'id' => $channel_id), $key);
        $uploads = $channel['items'][0]['contentDetails']['relatedPlaylists']['uploads'] ?? '';
        if (!$uploads) {
            set_transient($failure_key, 1, 5 * MINUTE_IN_SECONDS);
            return false;
        }
        $page = $this->api_request('playlistItems', array('part' => 'snippet,contentDetails', 'playlistId' => $uploads, 'maxResults' => 20), $key);
        if (!isset($page['items']) || !is_array($page['items'])) {
            set_transient($failure_key, 1, 5 * MINUTE_IN_SECONDS);
            return false;
        }
        $videos = array();
        foreach ($page['items'] as $item) {
            $id = sanitize_text_field($item['contentDetails']['videoId'] ?? '');
            if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) continue;
            $snippet = $item['snippet'] ?? array();
            $thumbs = $snippet['thumbnails'] ?? array();
            $thumb = $thumbs['high']['url'] ?? ($thumbs['medium']['url'] ?? 'https://i.ytimg.com/vi/' . rawurlencode($id) . '/hqdefault.jpg');
            $published = !empty($snippet['publishedAt']) ? strtotime($snippet['publishedAt']) : 0;
            $videos[] = array('id' => $id, 'title' => sanitize_text_field(wp_strip_all_tags($snippet['title'] ?? 'Vidéo')), 'thumbnail' => esc_url_raw($thumb), 'published_ts' => $published ?: 0, 'date' => $published ? wp_date(get_option('date_format'), $published) : '', 'category' => 'Récentes', 'playlist_label' => 'Chaîne YouTube', 'playlist_id' => $channel_id);
        }
        usort($videos, function($a, $b) { return $b['published_ts'] <=> $a['published_ts']; });
        if ($live) {
            $videos = array_values(array_filter($videos, function($video) use ($live) { return $video['id'] !== $live['id']; }));
            array_unshift($videos, $live);
        }
        $videos = array_slice($videos, 0, 20);
        set_transient($cache_key, $videos, 10 * MINUTE_IN_SECONDS);
        return $videos;
    }

    private function get_videos($rows, $options) {
        $channel_mode = $options['source_mode'] === 'channel';
        $key = trim((string) $options['youtube_api_key']);
        if ($channel_mode && $key !== '') {
            $api_videos = $this->channel_api_videos($options['channel_identifier'], $key, $options);
            if (is_array($api_videos)) return $api_videos;
        }
        if ($channel_mode) {
            $channel_id = $this->resolve_channel_id($options['channel_identifier']);
            if (!$channel_id) return array();
            $sources = array(array('id' => $channel_id, 'category' => 'Récentes', 'label' => 'Chaîne YouTube'));
        } else {
            $sources = $rows;
        }
        $cache_key = 'pc_webtv_' . md5(wp_json_encode($sources) . '|' . (int) $options['shuffle']);
        $cached = get_transient($cache_key);
        if (is_array($cached)) return $cached;
        if (!function_exists('fetch_feed')) require_once ABSPATH . WPINC . '/feed.php';
        $videos = array();
        foreach ($sources as $source) {
            $url = $channel_mode ? 'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode($source['id']) : 'https://www.youtube.com/feeds/videos.xml?playlist_id=' . rawurlencode($source['id']);
            $feed = fetch_feed($url);
            if (is_wp_error($feed)) continue;
            foreach ($feed->get_items(0, 50) as $item) {
                $permalink = $item->get_permalink();
                $parts = wp_parse_url($permalink);
                $id = '';
                if (!empty($parts['query'])) {
                    parse_str($parts['query'], $query);
                    $id = sanitize_text_field($query['v'] ?? '');
                }
                if (!$id && preg_match('~youtu\.be/([A-Za-z0-9_-]+)~', $permalink, $m)) $id = $m[1];
                if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) continue;
                $published = $item->get_date('U');
                $videos[$id] = array('id' => $id, 'title' => sanitize_text_field(wp_strip_all_tags($item->get_title())), 'thumbnail' => 'https://i.ytimg.com/vi/' . rawurlencode($id) . '/hqdefault.jpg', 'published_ts' => $published ? absint($published) : 0, 'date' => $published ? wp_date(get_option('date_format'), $published) : '', 'category' => $source['category'], 'playlist_label' => $source['label'], 'playlist_id' => $source['id']);
            }
        }
        $videos = array_values($videos);
        if (!empty($options['shuffle'])) shuffle($videos);
        else usort($videos, function($a, $b) { return $b['published_ts'] <=> $a['published_ts']; });
        $videos = array_slice($videos, 0, 20);
        set_transient($cache_key, $videos, max(5, min(1440, absint($options['cache_minutes']))) * MINUTE_IN_SECONDS);
        return $videos;
    }

    private function schedule($raw) {
        $events = array();
        $now = current_time('timestamp');
        foreach (preg_split('/[\r\n]+/', (string) $raw) as $line) {
            $parts = array_map('trim', explode('|', $line, 3));
            if (count($parts) < 3) continue;
            $timestamp = strtotime($parts[0]);
            if (!$timestamp || $timestamp < $now) continue;
            $events[] = array('timestamp' => $timestamp, 'date' => wp_date(get_option('date_format') . ' ' . get_option('time_format'), $timestamp), 'title' => sanitize_text_field($parts[2]));
        }
        usort($events, function($a, $b) { return $a['timestamp'] <=> $b['timestamp']; });
        return array_slice($events, 0, 5);
    }

    public function render_shortcode($atts) {
        $options = $this->options();
        $atts = shortcode_atts(array('title' => $options['channel_name'], 'tagline' => $options['tagline'], 'logo' => $options['logo_url'], 'primary' => $options['primary'], 'background' => $options['background']), $atts, 'webtv');
        $rows = $this->playlist_rows($options['playlists']);
        if ($options['source_mode'] === 'channel' && !$options['channel_identifier']) return current_user_can('manage_options') ? '<p class="pc-webtv-error">Renseignez un identifiant de chaîne YouTube dans Prestacenter WebTV.</p>' : '';
        if ($options['source_mode'] !== 'channel' && !$rows) return current_user_can('manage_options') ? '<p class="pc-webtv-error">Configurez au moins une playlist dans Prestacenter WebTV.</p>' : '';
        $videos = $this->get_videos($rows, $options);
        if (!$videos && current_user_can('manage_options')) return '<p class="pc-webtv-error">Aucune vidéo récupérée. Vérifiez que la source est publique et accessible depuis votre hébergement.</p>';
        $events = $this->schedule($options['schedule']);
        $categories = array_values(array_unique(array_map(function($video) { return $video['category']; }, $videos)));
        wp_enqueue_style('prestacenter-webtv');
        wp_enqueue_script('prestacenter-webtv');
        $first = $videos[0] ?? null;
        $player_id = 'pc-webtv-player-' . wp_generate_uuid4();
        $primary = sanitize_hex_color($atts['primary']) ?: '#e50914';
        $background = sanitize_hex_color($atts['background']) ?: '#101116';
        ob_start();
        ?>
        <section class="pc-webtv" style="--pc-primary:<?php echo esc_attr($primary); ?>;--pc-bg:<?php echo esc_attr($background); ?>">
            <header class="pc-webtv__header">
                <div class="pc-webtv__brand">
                    <?php if ($atts['logo']) : ?><img src="<?php echo esc_url($atts['logo']); ?>" alt="<?php echo esc_attr($atts['title']); ?>"><?php else : ?><span class="pc-webtv__brand-mark">P</span><?php endif; ?>
                    <div><h2><?php echo esc_html($atts['title']); ?></h2><p><?php echo esc_html($atts['tagline']); ?></p></div>
                </div>
                <?php if ($first && !empty($first['is_live'])) : ?><span class="pc-webtv__live" aria-label="Diffusion en direct actuellement"><i></i> LIVE</span><?php endif; ?>
            </header>
            <div class="pc-webtv__main">
                <main class="pc-webtv__player-column">
                    <div class="pc-webtv__player">
                        <?php if ($first) : $src = add_query_arg(array('autoplay' => 0, 'controls' => 1, 'rel' => 0, 'playsinline' => 1, 'enablejsapi' => 1, 'modestbranding' => 1, 'showinfo' => 0, 'iv_load_policy' => 3, 'origin' => home_url()), 'https://www.youtube-nocookie.com/embed/' . rawurlencode($first['id'])); ?>
                            <iframe id="<?php echo esc_attr($player_id); ?>" src="<?php echo esc_url($src); ?>" title="<?php echo esc_attr($atts['title']); ?>" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
                        <?php else : ?><div class="pc-webtv__no-video">Aucune vidéo disponible pour le moment.</div><?php endif; ?>
                    </div>
                    <div class="pc-webtv__now-playing"><div class="pc-webtv__wave" aria-label="Spectre audio"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><div class="pc-webtv__now-text"><small>EN LECTURE</small><strong class="pc-webtv__current-title"><?php echo $first ? esc_html($first['title']) : 'Prestacenter WebTV'; ?></strong></div></div>
                </main>
                <aside class="pc-webtv__sidebar">
                    <div class="pc-webtv__section-title"><div><strong>Programmes</strong><small><?php echo count($videos); ?> vidéos disponibles</small></div></div>
                    <label class="pc-webtv__count-filter"><span>Trier</span><select class="pc-webtv__sort-select" aria-label="Ordre de tri des vidéos"><option value="newest" selected>Plus récentes</option><option value="oldest">Plus anciennes</option></select></label>
                    <label class="pc-webtv__count-filter"><span>Afficher</span><select class="pc-webtv__count-select" aria-label="Nombre de vidéos à afficher"><option value="3" selected>3 vidéos</option><option value="5">5 vidéos</option><option value="10">10 vidéos</option><option value="15">15 vidéos</option><option value="20">20 vidéos</option></select></label>
                    <label class="pc-webtv__search"><span>⌕</span><input type="search" class="pc-webtv__search-input" placeholder="Rechercher une vidéo..." aria-label="Rechercher une vidéo"></label>
                    <nav class="pc-webtv__categories" aria-label="Catégories"><button type="button" class="is-active" data-category="all">Tout</button><?php foreach ($categories as $category) : ?><button type="button" data-category="<?php echo esc_attr($category); ?>"><?php echo esc_html($category); ?></button><?php endforeach; ?></nav>
                    <div class="pc-webtv__video-list">
                        <?php foreach ($videos as $index => $video) : ?>
                            <button type="button" class="pc-webtv__video<?php echo $index === 0 ? ' is-active' : ''; ?>" data-video-index="<?php echo esc_attr($index); ?>" data-video-id="<?php echo esc_attr($video['id']); ?>" data-video-title="<?php echo esc_attr($video['title']); ?>" data-category="<?php echo esc_attr($video['category']); ?>" data-published="<?php echo esc_attr($video['published_ts'] ?? 0); ?>" aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>">
                                <span class="pc-webtv__thumb"><img src="<?php echo esc_url($video['thumbnail']); ?>" alt="" loading="lazy"><i>▶</i></span>
                                <span class="pc-webtv__video-info"><strong><?php echo esc_html($video['title']); ?></strong><small><?php echo esc_html($video['category']); ?> · <?php echo esc_html($video['date']); ?></small></span>
                            </button>
                        <?php endforeach; ?>
                        <p class="pc-webtv__no-results" hidden>Aucune vidéo ne correspond à votre recherche.</p>
                    </div>
                </aside>
            </div>
            <?php if ($events) : ?><section class="pc-webtv__schedule"><div class="pc-webtv__section-title"><div><strong>Prochainement</strong><small>Grille des émissions</small></div></div><div class="pc-webtv__schedule-grid"><?php foreach ($events as $event) : ?><div class="pc-webtv__schedule-item"><time><?php echo esc_html($event['date']); ?></time><strong><?php echo esc_html($event['title']); ?></strong></div><?php endforeach; ?></div></section><?php endif; ?>
            <footer class="pc-webtv__footer"><span><?php echo esc_html($atts['title']); ?></span><a href="https://prestacenter.com" target="_blank" rel="noopener noreferrer">Propulsé par Prestacenter</a></footer>
        </section>
        <?php
        return ob_get_clean();
    }
}
