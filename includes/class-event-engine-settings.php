<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Event_Engine_Settings {

    const OPTION_KEY = 'event_engine_settings';

    public static function get( $key = null ) {
        $defaults = [
            'api_key'       => '',
            'sheet_id'      => '',
            'sheet_name'    => '',
            'range'         => 'A1:Z1000',
            'notes'         => '',
            'slider_speed'  => '3',
            'carousel_speed'=> '3',
        ];
        $settings = wp_parse_args( get_option( self::OPTION_KEY, [] ), $defaults );

        if ( $key !== null ) {
            return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
        }

        return $settings;
    }

    public static function save( array $data ) {
        $clean = [
            'api_key'        => sanitize_text_field( $data['api_key']       ?? '' ),
            'sheet_id'       => sanitize_text_field( $data['sheet_id']      ?? '' ),
            'sheet_name'     => sanitize_text_field( $data['sheet_name']    ?? '' ),
            'range'          => sanitize_text_field( $data['range']         ?? 'A1:Z1000' ),
            'notes'          => sanitize_textarea_field( $data['notes']      ?? '' ),
            'slider_speed'   => max( 1, (int) ( $data['slider_speed']   ?? 3 ) ),
            'carousel_speed' => max( 1, (int) ( $data['carousel_speed'] ?? 3 ) ),
        ];
        update_option( self::OPTION_KEY, $clean );
    }
}
