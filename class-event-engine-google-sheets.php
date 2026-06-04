<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Event_Engine_Google_Sheets {

    private $api_key;
    private $sheet_id;
    private $sheet_name;
    private $range;

    public function __construct() {
        $settings         = Event_Engine_Settings::get();
        $this->api_key    = $settings['api_key'];
        $this->sheet_id   = $settings['sheet_id'];
        $this->sheet_name = $settings['sheet_name'];
        $this->range      = $settings['range'];
    }

    /**
     * Fetch events from Google Sheets.
     * Returns array of associative arrays keyed by header row, or WP_Error.
     */
    public function get_events() {
        if ( empty( $this->api_key ) || empty( $this->sheet_id ) || empty( $this->sheet_name ) ) {
            return new WP_Error( 'missing_config', __( 'Event Engine: API Key, Sheet ID, and Sheet Name are required.', 'event-engine' ) );
        }

        $range    = urlencode( $this->sheet_name . '!' . $this->range );
        $url      = "https://sheets.googleapis.com/v4/spreadsheets/{$this->sheet_id}/values/{$range}?key={$this->api_key}";
        $cache_key = 'event_engine_' . md5( $url );

        $cached = get_transient( $cache_key );
        if ( $cached !== false ) {
            return $cached;
        }

        $response = wp_remote_get( $url, [ 'timeout' => 15 ] );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code !== 200 ) {
            $message = isset( $body['error']['message'] ) ? $body['error']['message'] : 'Unknown Google Sheets API error.';
            return new WP_Error( 'api_error', $message );
        }

        if ( empty( $body['values'] ) ) {
            return [];
        }

        $rows    = $body['values'];
        $headers = array_shift( $rows );
        $events  = [];

        foreach ( $rows as $row ) {
            if ( empty( array_filter( $row ) ) ) {
                continue; // skip blank rows
            }
            $event = [];
            foreach ( $headers as $i => $header ) {
                $event[ strtolower( trim( $header ) ) ] = isset( $row[ $i ] ) ? trim( $row[ $i ] ) : '';
            }
            $events[] = $event;
        }

        // Cache for 5 minutes
        set_transient( $cache_key, $events, 5 * MINUTE_IN_SECONDS );

        return $events;
    }

    /**
     * Clear the cached events.
     */
    public static function clear_cache() {
        global $wpdb;
        $wpdb->query(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_event_engine_%' OR option_name LIKE '_transient_timeout_event_engine_%'"
        );
    }
}
