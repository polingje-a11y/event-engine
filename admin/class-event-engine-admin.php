<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Event_Engine_Admin {

    const PAGE_SLUG = 'event-engine-settings';

    public function __construct() {
        add_action( 'admin_menu',            [ $this, 'add_menu' ] );
        add_action( 'admin_init',            [ $this, 'handle_save' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
    }

    public function add_menu() {
        add_options_page(
            __( 'Event Engine Settings', 'event-engine' ),
            __( 'Event Engine', 'event-engine' ),
            'manage_options',
            self::PAGE_SLUG,
            [ $this, 'render_page' ]
        );
    }

    public function enqueue_assets( $hook ) {
        if ( $hook !== 'settings_page_' . self::PAGE_SLUG ) return;
        wp_enqueue_style(
            'event-engine-admin',
            EVENT_ENGINE_PLUGIN_URL . 'admin/admin.css',
            [],
            EVENT_ENGINE_VERSION
        );
    }

    public function handle_save() {
        if (
            ! isset( $_POST['event_engine_nonce'] ) ||
            ! wp_verify_nonce( $_POST['event_engine_nonce'], 'event_engine_save' ) ||
            ! current_user_can( 'manage_options' )
        ) {
            return;
        }

        Event_Engine_Settings::save( $_POST );
        Event_Engine_Google_Sheets::clear_cache();

        add_settings_error( 'event_engine', 'settings_saved', __( 'Settings saved and cache cleared.', 'event-engine' ), 'updated' );
    }

    public function render_page() {
        $settings   = Event_Engine_Settings::get();
        settings_errors( 'event_engine' );
        ?>
        <div class="ee-admin-wrap wrap">
            <div class="ee-admin-header">
                <div class="ee-admin-logo">
                    <svg viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg" width="40" height="40">
                        <rect width="40" height="40" rx="10" fill="#1a56db"/>
                        <rect x="8" y="10" width="24" height="22" rx="3" fill="none" stroke="#fff" stroke-width="2"/>
                        <line x1="8" y1="16" x2="32" y2="16" stroke="#fff" stroke-width="2"/>
                        <line x1="14" y1="8" x2="14" y2="13" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                        <line x1="26" y1="8" x2="26" y2="13" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                        <rect x="13" y="20" width="5" height="5" rx="1" fill="#fff"/>
                        <rect x="22" y="20" width="5" height="5" rx="1" fill="#fff"/>
                    </svg>
                </div>
                <div>
                    <h1><?php esc_html_e( 'Event Engine', 'event-engine' ); ?> <span style="font-size:13px;font-weight:400;color:#6b7280;">v<?php echo esc_html( EVENT_ENGINE_VERSION ); ?></span></h1>
                    <p class="ee-admin-subtitle"><?php esc_html_e( 'Connect your Google Sheet to display beautiful event listings.', 'event-engine' ); ?></p>
                </div>
            </div>

            <div class="ee-admin-body">

                <!-- LEFT COLUMN: Settings form -->
                <div class="ee-admin-card">
                    <form method="post" action="">
                        <?php wp_nonce_field( 'event_engine_save', 'event_engine_nonce' ); ?>

                        <h2><?php esc_html_e( 'Google Sheets Configuration', 'event-engine' ); ?></h2>
                        <table class="ee-form-table">
                            <tr>
                                <th><label for="api_key"><?php esc_html_e( 'API Key', 'event-engine' ); ?></label></th>
                                <td>
                                    <input type="password" id="api_key" name="api_key"
                                        value="<?php echo esc_attr( $settings['api_key'] ); ?>"
                                        class="ee-input" autocomplete="off" />
                                    <p class="ee-hint"><?php esc_html_e( 'Your Google Cloud API key with Sheets API access enabled.', 'event-engine' ); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="sheet_id"><?php esc_html_e( 'Sheet ID', 'event-engine' ); ?></label></th>
                                <td>
                                    <input type="text" id="sheet_id" name="sheet_id"
                                        value="<?php echo esc_attr( $settings['sheet_id'] ); ?>"
                                        class="ee-input" placeholder="e.g. 1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgVE2upms" />
                                    <p class="ee-hint"><?php esc_html_e( 'Found in your Google Sheet URL between /d/ and /edit.', 'event-engine' ); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="sheet_name"><?php esc_html_e( 'Sheet Name', 'event-engine' ); ?></label></th>
                                <td>
                                    <input type="text" id="sheet_name" name="sheet_name"
                                        value="<?php echo esc_attr( $settings['sheet_name'] ); ?>"
                                        class="ee-input" placeholder="e.g. Sheet1" />
                                    <p class="ee-hint"><?php esc_html_e( 'The tab name within your spreadsheet.', 'event-engine' ); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="range"><?php esc_html_e( 'Range', 'event-engine' ); ?></label></th>
                                <td>
                                    <input type="text" id="range" name="range"
                                        value="<?php echo esc_attr( $settings['range'] ); ?>"
                                        class="ee-input" placeholder="A1:Z1000" />
                                    <p class="ee-hint"><?php esc_html_e( 'Cell range to pull. First row must be your column headers.', 'event-engine' ); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="notes"><?php esc_html_e( 'Notes', 'event-engine' ); ?></label></th>
                                <td>
                                    <textarea id="notes" name="notes" class="ee-input" rows="4" style="width:100%;"><?php echo esc_textarea( $settings['notes'] ); ?></textarea>
                                    <p class="ee-hint"><?php esc_html_e( 'Indicate where the Google Sheet is, the name, and under what account.', 'event-engine' ); ?></p>
                                </td>
                            </tr>
                        </table>

                        <h2 style="margin-top:28px;padding-top:20px;border-top:1px solid #f3f4f6;"><?php esc_html_e( 'Slider &amp; Carousel', 'event-engine' ); ?></h2>
                        <table class="ee-form-table">
                            <tr>
                                <th><label for="slider_speed"><?php esc_html_e( 'Slider Speed', 'event-engine' ); ?></label></th>
                                <td>
                                    <input type="number" id="slider_speed" name="slider_speed" min="1" max="30" step="1"
                                        value="<?php echo esc_attr( $settings['slider_speed'] ); ?>"
                                        class="ee-input" style="width:80px;" />
                                    <span style="margin-left:6px;color:#6b7280;font-size:13px;"><?php esc_html_e( 'seconds per slide', 'event-engine' ); ?></span>
                                    <p class="ee-hint"><?php esc_html_e( 'How long each event displays in slider mode. Default: 3.', 'event-engine' ); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="carousel_speed"><?php esc_html_e( 'Carousel Speed', 'event-engine' ); ?></label></th>
                                <td>
                                    <input type="number" id="carousel_speed" name="carousel_speed" min="1" max="30" step="1"
                                        value="<?php echo esc_attr( $settings['carousel_speed'] ); ?>"
                                        class="ee-input" style="width:80px;" />
                                    <span style="margin-left:6px;color:#6b7280;font-size:13px;"><?php esc_html_e( 'seconds per advance', 'event-engine' ); ?></span>
                                    <p class="ee-hint"><?php esc_html_e( 'How long before the carousel advances. Default: 3.', 'event-engine' ); ?></p>
                                </td>
                            </tr>
                        </table>

                        <p style="margin-top:20px;">
                            <button type="submit" class="ee-btn-primary">
                                <?php esc_html_e( 'Save Settings', 'event-engine' ); ?>
                            </button>
                        </p>
                    </form>
                </div><!-- .ee-admin-card -->

                <!-- RIGHT COLUMN: How to use -->
                <div class="ee-admin-card ee-admin-card--info">
                    <h2><?php esc_html_e( 'How to Use', 'event-engine' ); ?></h2>
                    <p><?php esc_html_e( 'Add this shortcode to any page or post:', 'event-engine' ); ?></p>
                    <code class="ee-code">[event_engine]</code>

                    <h3><?php esc_html_e( 'Shortcode Options', 'event-engine' ); ?></h3>
                    <table class="ee-form-table">
                        <tr><th><code>view</code></th><td><?php esc_html_e( 'grid or list (default: grid)', 'event-engine' ); ?></td></tr>
                        <tr><th><code>columns</code></th><td><?php esc_html_e( '1–6 columns (default: 4)', 'event-engine' ); ?></td></tr>
                        <tr><th><code>limit</code></th><td><?php esc_html_e( 'Max events to show (default: all)', 'event-engine' ); ?></td></tr>
                        <tr><th><code>featured</code></th><td><?php esc_html_e( 'Show only featured events', 'event-engine' ); ?></td></tr>
                        <tr><th><code>category</code></th><td><?php esc_html_e( 'Filter by category value (e.g. category=red)', 'event-engine' ); ?></td></tr>
                        <tr><th><code>view_layout_option</code></th><td><?php esc_html_e( 'true — show grid/list toggle', 'event-engine' ); ?></td></tr>
                        <tr><th><code>slider</code></th><td><?php esc_html_e( 'true — full-width 1-up slider', 'event-engine' ); ?></td></tr>
                        <tr><th><code>slider_lite</code></th><td><?php esc_html_e( 'true — slider, image + title only', 'event-engine' ); ?></td></tr>
                        <tr><th><code>carousel</code></th><td><?php esc_html_e( 'true — multi-card scrolling carousel', 'event-engine' ); ?></td></tr>
                        <tr><th><code>carousel_lite</code></th><td><?php esc_html_e( 'true — carousel, image + title only', 'event-engine' ); ?></td></tr>
                    </table>

                    <h3><?php esc_html_e( 'Sheet Column Headers', 'event-engine' ); ?></h3>
                    <div class="ee-tags">
                        <?php foreach ( [ 'Date', 'Time', 'Location', 'Event Name', 'Details', 'Contact Name', 'Contact Email', 'Contact Phone', 'Event Link', 'Image', 'Featured', 'Category' ] as $tag ) : ?>
                            <span class="ee-tag"><?php echo esc_html( $tag ); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <p class="ee-hint" style="margin-top:10px;"><?php esc_html_e( 'Set "Featured" column to yes, true, or 1 to highlight an event.', 'event-engine' ); ?></p>

                    <h3><?php esc_html_e( 'CSS Class Reference', 'event-engine' ); ?></h3>
                    <p class="ee-hint"><?php esc_html_e( 'Use these classes to target Event Engine elements in your theme\'s CSS or the WordPress Customizer:', 'event-engine' ); ?></p>
                    <table class="ee-form-table">
                        <tr><th><code>.ee-card</code></th><td><?php esc_html_e( 'Grid/slider card', 'event-engine' ); ?></td></tr>
                        <tr><th><code>.ee-card--lite</code></th><td><?php esc_html_e( 'Lite card (image+title)', 'event-engine' ); ?></td></tr>
                        <tr><th><code>.ee-card--featured</code></th><td><?php esc_html_e( 'Featured event card', 'event-engine' ); ?></td></tr>
                        <tr><th><code>.ee-list-row</code></th><td><?php esc_html_e( 'List view row', 'event-engine' ); ?></td></tr>
                        <tr><th><code>.ee-btn</code></th><td><?php esc_html_e( 'More Info button', 'event-engine' ); ?></td></tr>
                        <tr><th><code>.ee-date-badge</code></th><td><?php esc_html_e( 'Date badge overlay', 'event-engine' ); ?></td></tr>
                        <tr><th><code>.ee-slider</code></th><td><?php esc_html_e( 'Slider wrapper', 'event-engine' ); ?></td></tr>
                        <tr><th><code>.ee-carousel</code></th><td><?php esc_html_e( 'Carousel wrapper', 'event-engine' ); ?></td></tr>
                    </table>
                </div><!-- .ee-admin-card--info -->

            </div><!-- .ee-admin-body -->
        </div>

        <?php
    }
}
