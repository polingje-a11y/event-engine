<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Event_Engine_Shortcode {

    public function register() {
        add_shortcode( 'event_engine', [ $this, 'render' ] );
    }

    /**
     * [event_engine] shortcode.
     *
     * Atts:
     *   view               = grid|list        (default: grid)
     *   columns            = 1|2|3            (default: 3, grid only)
     *   limit              = number           (default: all)
     *   featured                              (bare keyword OR ="yes" — show only featured)
     *   view_layout_option = true             (show grid/list toggle above the display)
     *   slider             = true             (full-width one-event-at-a-time slider)
     *   carousel           = true             (multi-card auto-scrolling carousel row)
     */
    public function render( $atts ) {
        $atts = shortcode_atts( [
            'view'               => 'grid',
            'columns'            => '4',
            'limit'              => '-1',
            'featured'           => '',
            'announcements'      => '',
            'category'           => '',
            'view_layout_option' => '',
            'slider'             => '',
            'slider_lite'        => '',
            'carousel'           => '',
            'carousel_lite'      => '',
        ], $atts, 'event_engine' );

        wp_enqueue_style( 'swiper' );
        wp_enqueue_style( 'event-engine-public' );
        wp_enqueue_script( 'swiper' );
        wp_enqueue_script( 'event-engine-public' );

        $sheets = new Event_Engine_Google_Sheets();
        $events = $sheets->get_events();

        if ( is_wp_error( $events ) ) {
            return '<div class="ee-error">' . esc_html( $events->get_error_message() ) . '</div>';
        }
        if ( empty( $events ) ) {
            return '<div class="ee-empty"><p>' . esc_html__( 'No events found.', 'event-engine' ) . '</p></div>';
        }

        // Filter: featured only
        $featured_val       = strtolower( trim( $atts['featured'] ) );
        $show_featured_only = in_array( $featured_val, [ 'yes', 'true', '1', 'featured' ], true );
        if ( $show_featured_only ) {
            $events = array_values( array_filter( $events, function( $e ) {
                return $this->is_featured( $e );
            } ) );
        }

        // Filter: category (case-insensitive match against the Category column)
        $filter_category = trim( $atts['category'] );
        if ( $filter_category !== '' ) {
            $events = array_values( array_filter( $events, function( $e ) use ( $filter_category ) {
                return strcasecmp( trim( $e['category'] ?? '' ), $filter_category ) === 0;
            } ) );
        }

        // Determine mode: announcements = no date; default = has date
        $is_truthy     = fn( $v ) => in_array( strtolower( trim( $v ) ), [ 'true', '1', 'yes' ], true );
        $announcements = $is_truthy( $atts['announcements'] );

        // Today at midnight so events happening today are still shown
        $today = strtotime( 'today midnight' );

        if ( $announcements ) {
            // Announcements: only events WITHOUT a date, in original sheet order
            $events = array_values( array_filter( $events, function( $e ) {
                return empty( $e['date'] ) || ! strtotime( $e['date'] );
            } ) );
        } else {
            // Default: only events WITH a valid date that have NOT yet passed, sorted ascending
            $dated = [];
            foreach ( $events as $e ) {
                $ts = ! empty( $e['date'] ) ? strtotime( $e['date'] ) : false;
                if ( $ts && $ts >= $today ) {   // exclude past events
                    $e['_ts'] = $ts;
                    $dated[]  = $e;
                }
            }
            usort( $dated, function( $a, $b ) { return $a['_ts'] - $b['_ts']; } );
            $events = $dated;
        }

        // Limit
        if ( (int) $atts['limit'] > 0 ) {
            $events = array_slice( $events, 0, (int) $atts['limit'] );
        }

        // Determine display mode — slider/carousel variants take priority over grid/list
        $is_slider          = $is_truthy( $atts['slider'] );
        $is_carousel        = $is_truthy( $atts['carousel'] );
        $is_slider_lite     = $is_truthy( $atts['slider_lite'] );
        $is_carousel_lite   = $is_truthy( $atts['carousel_lite'] );

        if ( $is_slider_lite )   return $this->render_slider( $events, true );
        if ( $is_slider )        return $this->render_slider( $events, false );
        if ( $is_carousel_lite ) return $this->render_carousel( $events, true );
        if ( $is_carousel )      return $this->render_carousel( $events, false );

        $view        = ( strtolower( $atts['view'] ) === 'list' ) ? 'list' : 'grid';
        $cols        = in_array( $atts['columns'], [ '1', '2', '3', '4', '5', '6' ] ) ? $atts['columns'] : '4';
        $show_toggle = $is_truthy( $atts['view_layout_option'] );

        static $instance = 0;
        $instance++;
        $page_hash  = substr( md5( get_the_ID() . $_SERVER['REQUEST_URI'] ), 0, 6 );
        $wrapper_id = 'ee-wrapper-' . $page_hash . '-' . $instance;

        ob_start();
        ?>
        <div class="ee-wrapper" id="<?php echo esc_attr( $wrapper_id ); ?>"
             data-ee-cols="<?php echo esc_attr( $cols ); ?>"
             data-ee-view="<?php echo esc_attr( $view ); ?>">

            <?php if ( $show_toggle ) : ?>
                <div class="ee-toolbar">
                    <div class="ee-view-toggle" role="group" aria-label="<?php esc_attr_e( 'View layout', 'event-engine' ); ?>">
                        <button class="ee-toggle-btn ee-toggle-btn--grid<?php echo $view === 'grid' ? ' is-active' : ''; ?>"
                                data-ee-toggle="grid" aria-pressed="<?php echo $view === 'grid' ? 'true' : 'false'; ?>"
                                title="<?php esc_attr_e( 'Grid view', 'event-engine' ); ?>">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                            <span><?php esc_html_e( 'Grid', 'event-engine' ); ?></span>
                        </button>
                        <button class="ee-toggle-btn ee-toggle-btn--list<?php echo $view === 'list' ? ' is-active' : ''; ?>"
                                data-ee-toggle="list" aria-pressed="<?php echo $view === 'list' ? 'true' : 'false'; ?>"
                                title="<?php esc_attr_e( 'List view', 'event-engine' ); ?>">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="4" rx="1"/><rect x="3" y="11" width="18" height="4" rx="1"/><rect x="3" y="18" width="18" height="4" rx="1"/></svg>
                            <span><?php esc_html_e( 'List', 'event-engine' ); ?></span>
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <!-- GRID -->
            <div class="ee-grid ee-cols-<?php echo esc_attr( $cols ); ?><?php echo $view === 'list' ? ' ee-hidden' : ''; ?>">
                <?php foreach ( $events as $event ) : ?>
                    <?php echo $this->render_card( $event ); ?>
                <?php endforeach; ?>
            </div>

            <!-- LIST -->
            <div class="ee-list<?php echo $view === 'grid' ? ' ee-hidden' : ''; ?>">
                <?php foreach ( $events as $event ) : ?>
                    <?php echo $this->render_list_row( $event ); ?>
                <?php endforeach; ?>
            </div>

            <?php echo $this->render_modal(); ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /* -------------------------------------------------------
       SLIDER — full-width, one event at a time, Swiper
       $lite = true → image + title only
    ------------------------------------------------------- */
    private function render_slider( array $events, bool $lite = false ) {
        $settings = Event_Engine_Settings::get();
        $delay_ms = (int) $settings['slider_speed'] * 1000;

        static $slider_instance = 0;
        $slider_instance++;
        $id    = 'ee-slider-' . $slider_instance;
        $class = $lite ? 'swiper ee-slider ee-slider--lite' : 'swiper ee-slider';

        ob_start();
        ?>
        <div class="ee-wrapper ee-swiper-wrapper">
            <div class="<?php echo esc_attr( $class ); ?>" id="<?php echo esc_attr( $id ); ?>"
                 data-ee-delay="<?php echo esc_attr( $delay_ms ); ?>">
                <div class="swiper-wrapper">
                    <?php foreach ( $events as $event ) : ?>
                        <div class="swiper-slide">
                            <?php echo $lite ? $this->render_lite_card( $event ) : $this->render_card( $event ); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="swiper-pagination ee-slider-pagination"></div>
                <div class="swiper-button-prev ee-slider-prev"></div>
                <div class="swiper-button-next ee-slider-next"></div>
            </div>
            <?php echo $this->render_modal(); ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /* -------------------------------------------------------
       CAROUSEL — multi-card row, auto-scrolling, Swiper
       $lite = true → image + title only
    ------------------------------------------------------- */
    private function render_carousel( array $events, bool $lite = false ) {
        $settings = Event_Engine_Settings::get();
        $delay_ms = (int) $settings['carousel_speed'] * 1000;

        static $carousel_instance = 0;
        $carousel_instance++;
        $id    = 'ee-carousel-' . $carousel_instance;
        $class = $lite ? 'swiper ee-carousel ee-carousel--lite' : 'swiper ee-carousel';

        ob_start();
        ?>
        <div class="ee-wrapper ee-swiper-wrapper">
            <div class="<?php echo esc_attr( $class ); ?>" id="<?php echo esc_attr( $id ); ?>"
                 data-ee-delay="<?php echo esc_attr( $delay_ms ); ?>">
                <div class="swiper-wrapper">
                    <?php foreach ( $events as $event ) : ?>
                        <div class="swiper-slide">
                            <?php echo $lite ? $this->render_lite_card( $event ) : $this->render_card( $event ); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="swiper-pagination ee-carousel-pagination"></div>
                <div class="swiper-button-prev ee-carousel-prev"></div>
                <div class="swiper-button-next ee-carousel-next"></div>
            </div>
            <?php echo $this->render_modal(); ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /* -------------------------------------------------------
       LITE CARD — image + event name only
       Clicking image opens popup (or link if present)
    ------------------------------------------------------- */
    private function render_lite_card( array $event ) {
        $title       = $event['event name'] ?? '';
        $image       = $event['image']      ?? '';
        $event_link  = $event['event link'] ?? '';
        $date        = $event['date']       ?? '';
        $is_featured = $this->is_featured( $event );

        ob_start();
        ?>
        <article class="ee-card ee-card--lite<?php echo $is_featured ? ' ee-card--featured' : ''; ?>">

            <?php if ( $is_featured ) : ?>
                <div class="ee-featured-ribbon"><?php esc_html_e( 'Featured', 'event-engine' ); ?></div>
            <?php endif; ?>

            <div class="ee-card__top">
                <?php echo $this->render_date_badge( $date ); ?>

                <?php if ( $image ) : ?>
                    <?php if ( $event_link ) : ?>
                        <a class="ee-card__image ee-card__image--link" href="<?php echo esc_url( $event_link ); ?>" target="_blank" rel="noopener noreferrer">
                            <img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" />
                        </a>
                    <?php else : ?>
                        <div class="ee-card__image ee-card__image--clickable"
                             data-ee-img="<?php echo esc_url( $image ); ?>"
                             data-ee-title="<?php echo esc_attr( $title ); ?>"
                             role="button" tabindex="0"
                             aria-label="<?php esc_attr_e( 'View image', 'event-engine' ); ?>">
                            <img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" />
                            <span class="ee-img-zoom" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                            </span>
                        </div>
                    <?php endif; ?>
                <?php else : ?>
                    <div class="ee-card__image ee-card__image--placeholder">
                        <span class="ee-icon-calendar" aria-hidden="true"></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="ee-card__body ee-card__body--lite">
                <?php if ( $event_link ) : ?>
                    <a class="ee-card__title-link" href="<?php echo esc_url( $event_link ); ?>" target="_blank" rel="noopener noreferrer">
                        <h3 class="ee-card__title"><?php echo esc_html( $title ?: __( 'Untitled Event', 'event-engine' ) ); ?></h3>
                    </a>
                <?php else : ?>
                    <h3 class="ee-card__title"><?php echo esc_html( $title ?: __( 'Untitled Event', 'event-engine' ) ); ?></h3>
                <?php endif; ?>
            </div>

        </article>
        <?php
        return ob_get_clean();
    }

    /* -------------------------------------------------------
       Inject CSS custom properties from settings (once per page)
    ------------------------------------------------------- */
    /* -------------------------------------------------------
       GRID CARD
    ------------------------------------------------------- */
    private function render_card( array $event ) {
        $title         = $event['event name']    ?? '';
        $date          = $event['date']          ?? '';
        $time          = $event['time']          ?? '';
        $location      = $event['location']      ?? '';
        $details       = $event['details']       ?? '';
        $contact_name  = $event['contact name']  ?? '';
        $contact_email = $event['contact email'] ?? '';
        $contact_phone = $event['contact phone'] ?? '';
        $event_link    = $event['event link']    ?? '';
        $image         = $event['image']         ?? '';
        $is_featured   = $this->is_featured( $event );

        $date_display = $this->format_date( $date );

        ob_start();
        ?>
        <article class="ee-card<?php echo $is_featured ? ' ee-card--featured' : ''; ?>">

            <?php if ( $is_featured ) : ?>
                <div class="ee-featured-ribbon"><?php esc_html_e( 'Featured', 'event-engine' ); ?></div>
            <?php endif; ?>

            <div class="ee-card__top">
                <?php echo $this->render_date_badge( $date ); ?>

                <?php if ( $image ) : ?>
                    <div class="ee-card__image ee-card__image--clickable"
                         data-ee-img="<?php echo esc_url( $image ); ?>"
                         data-ee-title="<?php echo esc_attr( $title ); ?>"
                         role="button" tabindex="0"
                         aria-label="<?php esc_attr_e( 'View image', 'event-engine' ); ?>">
                        <img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" />
                        <span class="ee-img-zoom" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                        </span>
                    </div>
                <?php else : ?>
                    <div class="ee-card__image ee-card__image--placeholder">
                        <span class="ee-icon-calendar" aria-hidden="true"></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="ee-card__body">

                <h3 class="ee-card__title"><?php echo esc_html( $title ?: __( 'Untitled Event', 'event-engine' ) ); ?></h3>

                <div class="ee-card__meta">
                    <?php if ( $date_display ) : ?>
                        <span class="ee-meta-item ee-meta-date">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            <?php echo esc_html( $date_display ); ?><?php if ( $time ) : ?> &mdash; <?php echo esc_html( $time ); ?><?php endif; ?>
                        </span>
                    <?php endif; ?>
                    <?php if ( $location ) : ?>
                        <span class="ee-meta-item ee-meta-location">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            <?php echo esc_html( $location ); ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ( $details ) : ?>
                    <div class="ee-card__desc"><?php echo wp_kses_post( $details ); ?></div>
                <?php endif; ?>

                <div class="ee-card__footer">
                    <div class="ee-card__footer-left">
                        <?php echo $this->render_contact( $contact_name, $contact_email, $contact_phone ); ?>
                    </div>
                    <div class="ee-card__footer-right">
                        <?php echo $this->render_more_info_btn( $event_link, $image, $title ); ?>
                    </div>
                </div>

            </div><!-- .ee-card__body -->
        </article>
        <?php
        return ob_get_clean();
    }

    /* -------------------------------------------------------
       LIST ROW
    ------------------------------------------------------- */
    private function render_list_row( array $event ) {
        $title         = $event['event name']    ?? '';
        $date          = $event['date']          ?? '';
        $time          = $event['time']          ?? '';
        $location      = $event['location']      ?? '';
        $details       = $event['details']       ?? '';
        $contact_name  = $event['contact name']  ?? '';
        $contact_email = $event['contact email'] ?? '';
        $contact_phone = $event['contact phone'] ?? '';
        $event_link    = $event['event link']    ?? '';
        $image         = $event['image']         ?? '';
        $is_featured   = $this->is_featured( $event );

        $date_display = $this->format_date( $date );

        ob_start();
        ?>
        <article class="ee-list-row<?php echo $is_featured ? ' ee-card--featured' : ''; ?>">

            <?php if ( $is_featured ) : ?>
                <div class="ee-featured-ribbon"><?php esc_html_e( 'Featured', 'event-engine' ); ?></div>
            <?php endif; ?>

            <div class="ee-list-row__thumb">
                <?php echo $this->render_date_badge( $date ); ?>
                <?php if ( $image ) : ?>
                    <img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" />
                <?php else : ?>
                    <span class="ee-icon-calendar" aria-hidden="true"></span>
                <?php endif; ?>
            </div>

            <div class="ee-list-row__content">

                <h3 class="ee-card__title"><?php echo esc_html( $title ?: __( 'Untitled Event', 'event-engine' ) ); ?></h3>

                <div class="ee-card__meta">
                    <?php if ( $date_display ) : ?>
                        <span class="ee-meta-item ee-meta-date">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            <?php echo esc_html( $date_display ); ?><?php if ( $time ) : ?> &mdash; <?php echo esc_html( $time ); ?><?php endif; ?>
                        </span>
                    <?php endif; ?>
                    <?php if ( $location ) : ?>
                        <span class="ee-meta-item ee-meta-location">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            <?php echo esc_html( $location ); ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ( $details ) : ?>
                    <div class="ee-card__desc"><?php echo wp_kses_post( $details ); ?></div>
                <?php endif; ?>

            </div><!-- .ee-list-row__content -->

            <div class="ee-list-row__action">
                <?php echo $this->render_contact( $contact_name, $contact_email, $contact_phone ); ?>
                <?php echo $this->render_more_info_btn( $event_link, $image, $title ); ?>
            </div>

        </article>
        <?php
        return ob_get_clean();
    }

    /* -------------------------------------------------------
       Date badge: Day (number) above Month (3-char abbrev)
    ------------------------------------------------------- */
    private function render_date_badge( $date ) {
        if ( ! $date ) return '';
        $ts = strtotime( $date );
        if ( ! $ts ) return '';

        $day   = date_i18n( 'j',   $ts ); // numeric day, no leading zero
        $month = strtoupper( date_i18n( 'M', $ts ) ); // Jan→JAN

        return sprintf(
            '<div class="ee-date-badge" aria-hidden="true"><span class="ee-date-badge__day">%s</span><span class="ee-date-badge__month">%s</span></div>',
            esc_html( $day ),
            esc_html( $month )
        );
    }

    /* -------------------------------------------------------
       SHARED: Contact block
    ------------------------------------------------------- */
    private function render_contact( $name, $email, $phone ) {
        if ( ! $name && ! $email && ! $phone ) return '';
        ob_start();
        ?>
        <div class="ee-contact">
            <span class="ee-contact__label"><?php esc_html_e( 'Contact', 'event-engine' ); ?></span>
            <?php if ( $name ) : ?>
                <span class="ee-contact__name"><?php echo esc_html( $name ); ?></span>
            <?php endif; ?>
            <?php if ( $email ) : ?>
                <a class="ee-contact__link" href="mailto:<?php echo esc_attr( $email ); ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    <?php echo esc_html( $email ); ?>
                </a>
            <?php endif; ?>
            <?php if ( $phone ) : ?>
                <a class="ee-contact__link" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.61 3.41 2 2 0 0 1 3.6 1.21h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L7.91 8.81a16 16 0 0 0 6 6l.91-.91a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    <?php echo esc_html( $phone ); ?>
                </a>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /* -------------------------------------------------------
       SHARED: More Info button
    ------------------------------------------------------- */
    private function render_more_info_btn( $event_link, $image, $title ) {
        if ( $event_link ) {
            return sprintf(
                '<a class="ee-btn" href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
                esc_url( $event_link ),
                esc_html__( 'More Info', 'event-engine' )
            );
        }

        if ( $image ) {
            return sprintf(
                '<button class="ee-btn ee-btn--popup" type="button" data-ee-img="%s" data-ee-title="%s">%s</button>',
                esc_url( $image ),
                esc_attr( $title ),
                esc_html__( 'More Info', 'event-engine' )
            );
        }

        return sprintf(
            '<span class="ee-btn ee-btn--disabled" aria-disabled="true">%s</span>',
            esc_html__( 'More Info', 'event-engine' )
        );
    }

    /* -------------------------------------------------------
       SHARED: Lightbox modal
    ------------------------------------------------------- */
    private function render_modal() {
        ob_start();
        ?>
        <div class="ee-modal" id="ee-modal" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Event image', 'event-engine' ); ?>" hidden>
            <div class="ee-modal__backdrop"></div>
            <div class="ee-modal__box">
                <button class="ee-modal__close" aria-label="<?php esc_attr_e( 'Close', 'event-engine' ); ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
                <img class="ee-modal__img" src="" alt="" />
                <p class="ee-modal__caption"></p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /* -------------------------------------------------------
       Helpers
    ------------------------------------------------------- */
    private function is_featured( array $event ) {
        $val = strtolower( trim( $event['featured'] ?? '' ) );
        return in_array( $val, [ 'yes', 'true', '1', 'x', 'featured' ], true );
    }

    private function format_date( $date ) {
        if ( ! $date ) return '';
        $ts = strtotime( $date );
        return $ts ? date_i18n( get_option( 'date_format' ), $ts ) : $date;
    }
}
