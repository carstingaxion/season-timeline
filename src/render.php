<?php
/**
 * Server-side rendering for the Season at a Glance Timeline block.
 *
 * This file is loaded by WordPress when rendering the block on the frontend.
 * It uses a Singleton renderer class to encapsulate all output logic, ensuring
 * clean separation of concerns and compliance with WordPress/VIP coding standards.
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block default content.
 * @var WP_Block $block      Block instance.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Telex_Season_Timeline_Renderer' ) ) {

	/**
	 * Handles server-side rendering of the Season Timeline block.
	 *
	 * Implements the Singleton pattern. Accepts block attributes and produces
	 * the complete HTML output including the timeline axis, production bars,
	 * tooltips, today-line indicator, and color legend.
	 *
	 * @since   0.1.0
	 * @package TelexSeasonTimeline
	 */
	final class Telex_Season_Timeline_Renderer {

		/**
		 * The single instance of this class.
		 *
		 * @since  0.1.0
		 * @access private
		 * @var    Telex_Season_Timeline_Renderer|null
		 */
		private static ?Telex_Season_Timeline_Renderer $instance = null;

		/**
		 * Returns the single instance of this class.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return Telex_Season_Timeline_Renderer The singleton instance.
		 */
		public static function get_instance(): Telex_Season_Timeline_Renderer {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/**
		 * Private constructor to enforce singleton pattern.
		 *
		 * @since  0.1.0
		 * @access private
		 */
		private function __construct() {}

		/**
		 * Prevent cloning of the singleton.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @return void
		 */
		private function __clone() {}

		/**
		 * Prevent unserializing of the singleton.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return void
		 *
		 * @throws \RuntimeException Always, to prevent unserialization.
		 */
		public function __wakeup(): void {
			throw new \RuntimeException( 'Cannot unserialize a singleton.' );
		}

		/**
		 * Renders the block HTML.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @param array $attributes The block attributes.
		 *
		 * @return string The rendered block HTML.
		 */
		public function render( array $attributes ): string {
			$season_id     = isset( $attributes['seasonId'] ) ? absint( $attributes['seasonId'] ) : 0;
			$color_by      = isset( $attributes['colorBy'] ) ? sanitize_text_field( $attributes['colorBy'] ) : 'genre';
			$order_by      = isset( $attributes['orderBy'] ) ? sanitize_text_field( $attributes['orderBy'] ) : 'upcoming';
			$order_dir     = isset( $attributes['order'] ) ? sanitize_text_field( $attributes['order'] ) : 'asc';
			$upcoming_only = ! empty( $attributes['upcomingOnly'] );
			$today_ymd     = wp_date( 'Y-m-d' );
			$today_ts      = strtotime( $today_ymd );

			if ( ! $season_id ) {
				return $this->render_empty_state(
					__( 'No season selected.', 'telex-season-timeline' )
				);
			}

			$production_posts = $this->query_season_productions( $season_id );

			if ( empty( $production_posts ) ) {
				return $this->render_empty_state(
					__( 'No productions found for this season.', 'telex-season-timeline' )
				);
			}

			$date_formats = $this->get_date_formats();
			$productions  = $this->build_productions_data( $production_posts, $date_formats, $color_by );

			if ( empty( $productions ) ) {
				return $this->render_empty_state(
					__( 'No productions found for this season.', 'telex-season-timeline' )
				);
			}

			$valid = $this->filter_and_sort_productions(
				$productions,
				$upcoming_only,
				$today_ymd,
				$order_by,
				$order_dir
			);

			if ( empty( $valid ) ) {
				return $this->render_empty_state(
					__( 'No productions with performance dates found.', 'telex-season-timeline' )
				);
			}

			$timeline = $this->compute_timeline_range( $valid, $upcoming_only, $today_ts );
			$color_map = $this->build_color_map( $valid, $color_by );
			$month_markers = $this->build_month_markers(
				$timeline['start'],
				$timeline['end'],
				$timeline['total_days']
			);
			$today_left = $this->compute_today_position(
				$today_ts,
				$timeline['start'],
				$timeline['end'],
				$timeline['total_days']
			);

			return $this->render_timeline(
				$valid,
				$timeline,
				$color_map,
				$month_markers,
				$today_left,
				$color_by,
				$date_formats
			);
		}

		/**
		 * Renders an empty state message wrapped in the block wrapper.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param string $message The message to display.
		 *
		 * @return string The HTML output.
		 */
		private function render_empty_state( string $message ): string {
			return sprintf(
				'<div %s><p class="telex-season-timeline__empty">%s</p></div>',
				get_block_wrapper_attributes(),
				esc_html( $message )
			);
		}

		/**
		 * Queries productions belonging to a given season term.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param int $season_id The season taxonomy term ID.
		 *
		 * @return WP_Post[] Array of production post objects.
		 */
		private function query_season_productions( int $season_id ): array {
			return get_posts( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'post_type'              => 'ft_production',
					'posts_per_page'         => 100,
					'post_status'            => 'publish',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => true,
					'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
						array(
							'taxonomy' => 'season',
							'field'    => 'term_id',
							'terms'    => $season_id,
						),
					),
				)
			);
		}

		/**
		 * Retrieves and assembles the filterable date/time format strings.
		 *
		 * Applies the following filters:
		 * - `telex_season_timeline_tooltip_date_format`
		 * - `telex_season_timeline_event_date_format`
		 * - `telex_season_timeline_event_time_format`
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @return array{site_date: string, site_time: string, tooltip_date: string, event_date: string, event_time: string} Format strings.
		 */
		private function get_date_formats(): array {
			$site_date_format = get_option( 'date_format', 'F j, Y' );
			$site_time_format = get_option( 'time_format', 'g:i a' );

			/**
			 * Filters the date format used in the tooltip (bar hover).
			 *
			 * Defaults to the site-wide date_format option.
			 *
			 * @since 0.1.0
			 *
			 * @param string $format PHP date format string.
			 */
			$tooltip_date_format = apply_filters( 'telex_season_timeline_tooltip_date_format', $site_date_format );

			/**
			 * Filters the date format used for individual event dots in the expanded panel.
			 *
			 * Defaults to the site-wide date_format option.
			 *
			 * @since 0.1.0
			 *
			 * @param string $format PHP date format string.
			 */
			$event_date_format = apply_filters( 'telex_season_timeline_event_date_format', $site_date_format );

			/**
			 * Filters the time format used for individual event dots in the expanded panel.
			 *
			 * Defaults to the site-wide time_format option.
			 *
			 * @since 0.1.0
			 *
			 * @param string $format PHP time format string.
			 */
			$event_time_format = apply_filters( 'telex_season_timeline_event_time_format', $site_time_format );

			return array(
				'site_date'    => $site_date_format,
				'site_time'    => $site_time_format,
				'tooltip_date' => $tooltip_date_format,
				'event_date'   => $event_date_format,
				'event_time'   => $event_time_format,
			);
		}

		/**
		 * Builds the structured data array for each production post.
		 *
		 * Collects event dates, taxonomy terms, thumbnails, excerpts, and
		 * formatted individual event data for each production. The color_by
		 * taxonomy is resolved dynamically from the linked events.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param WP_Post[] $production_posts Array of production post objects.
		 * @param array     $date_formats     The date format configuration.
		 * @param string    $color_by         The taxonomy slug used for color coding.
		 *
		 * @return array[] Array of production data arrays.
		 */
		private function build_productions_data( array $production_posts, array $date_formats, string $color_by = 'gatherpress_topic' ): array {
			$productions = array();
			$plugin      = Telex_Season_Timeline::get_instance();

			foreach ( $production_posts as $production ) {
				$event_dates = telex_season_timeline_get_event_dates( $production->ID );

				// Dynamically resolve the color_by taxonomy term from linked events.
				$color_label = $plugin->get_production_event_term( $production->ID, $color_by );

				$individual_events = telex_season_timeline_get_individual_events( $production->ID );
				$individual_events = $this->format_individual_events( $individual_events, $date_formats );

				$thumb_url = '';
				if ( has_post_thumbnail( $production->ID ) ) {
					$thumb_url = (string) get_the_post_thumbnail_url( $production->ID, 'medium' );
				}

				$productions[] = array(
					'id'                => $production->ID,
					'title'             => get_the_title( $production ),
					'url'               => get_permalink( $production ),
					'excerpt'           => get_the_excerpt( $production ),
					'thumbnail'         => $thumb_url,
					'color_label'       => $color_label,
					'start_date'        => $event_dates['start'],
					'end_date'          => $event_dates['end'],
					'performance_count' => $event_dates['count'],
					'events'            => $individual_events,
				);
			}

			return $productions;
		}

		/**
		 * Formats individual event dates using the filterable date/time settings.
		 *
		 * Adds `formatted_date`, `formatted_time`, and `formatted_full` keys
		 * to each event in the array, rendered via `date_i18n()`.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param array[] $events       Array of event data arrays.
		 * @param array   $date_formats The date format configuration.
		 *
		 * @return array[] The events with formatted date strings added.
		 */
		private function format_individual_events( array $events, array $date_formats ): array {
			foreach ( $events as &$evt ) {
				$evt_start_ts = strtotime( $evt['start'] );

				if ( $evt_start_ts ) {
					$evt['formatted_date'] = date_i18n( $date_formats['event_date'], $evt_start_ts );
					$evt['formatted_time'] = date_i18n( $date_formats['event_time'], $evt_start_ts );
					$evt['formatted_full'] = date_i18n(
						$date_formats['event_date'] . ' ' . $date_formats['event_time'],
						$evt_start_ts
					);
				} else {
					$evt['formatted_date'] = '';
					$evt['formatted_time'] = '';
					$evt['formatted_full'] = '';
				}
			}
			unset( $evt );

			return $events;
		}

		/**
		 * Filters out invalid productions and sorts them by the chosen criteria.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param array[] $productions   Array of production data arrays.
		 * @param bool    $upcoming_only Whether to exclude past productions.
		 * @param string  $today_ymd     Today's date in Y-m-d format.
		 * @param string  $order_by      Sort field: 'upcoming' or 'title'.
		 * @param string  $order_dir     Sort direction: 'asc' or 'desc'.
		 *
		 * @return array[] Filtered and sorted production data arrays.
		 */
		private function filter_and_sort_productions(
			array $productions,
			bool $upcoming_only,
			string $today_ymd,
			string $order_by,
			string $order_dir
		): array {
			$valid = array_filter(
				$productions,
				static function ( array $p ) use ( $upcoming_only, $today_ymd ): bool {
					if ( empty( $p['start_date'] ) || empty( $p['end_date'] ) ) {
						return false;
					}
					if ( $upcoming_only && strcmp( $p['end_date'], $today_ymd ) < 0 ) {
						return false;
					}
					return true;
				}
			);

			$valid = array_values( $valid );

			usort(
				$valid,
				static function ( array $a, array $b ) use ( $order_by, $order_dir ): int {
					if ( 'title' === $order_by ) {
						$cmp = strnatcasecmp( $a['title'], $b['title'] );
					} else {
						$cmp = strcmp( $a['start_date'], $b['start_date'] );
					}
					return 'desc' === $order_dir ? -$cmp : $cmp;
				}
			);

			return $valid;
		}

		/**
		 * Computes the overall timeline date range from the production data.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param array[] $valid         Filtered production data arrays.
		 * @param bool    $upcoming_only Whether to clip the start to today.
		 * @param int     $today_ts      Today's Unix timestamp.
		 *
		 * @return array{start: int, end: int, total_days: int} Timeline range data.
		 */
		private function compute_timeline_range( array $valid, bool $upcoming_only, int $today_ts ): array {
			$all_starts = array_map(
				static function ( array $p ): int {
					return (int) strtotime( $p['start_date'] );
				},
				$valid
			);
			$all_ends = array_map(
				static function ( array $p ): int {
					return (int) strtotime( $p['end_date'] );
				},
				$valid
			);

			$timeline_start = min( $all_starts );
			$timeline_end   = max( $all_ends );

			if ( $upcoming_only && $today_ts > $timeline_start ) {
				$timeline_start = $today_ts;
			}

			$total_days = max( 1, (int) round( ( $timeline_end - $timeline_start ) / 86400 ) );

			return array(
				'start'      => $timeline_start,
				'end'        => $timeline_end,
				'total_days' => $total_days,
			);
		}

		/**
		 * Builds the color map assigning a color to each taxonomy term label.
		 *
		 * Uses the `color_label` field which is dynamically resolved from
		 * events linked to each production.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param array[] $valid    Filtered production data arrays.
		 * @param string  $color_by The taxonomy slug (unused, kept for signature compat).
		 *
		 * @return array<string, string> Map of term label to hex color code.
		 */
		private function build_color_map( array $valid, string $color_by ): array {
			$color_map = array();
			$color_idx = 0;

			foreach ( $valid as $p ) {
				$label = isset( $p['color_label'] ) ? $p['color_label'] : '';
				$key   = ! empty( $label ) ? $label : __( 'Unknown', 'telex-season-timeline' );

				if ( ! isset( $color_map[ $key ] ) ) {
					$color_map[ $key ] = telex_season_timeline_get_color( $key, $color_idx );
					++$color_idx;
				}
			}

			return $color_map;
		}

		/**
		 * Builds localized month marker positions for the timeline axis.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param int $timeline_start The timeline start timestamp.
		 * @param int $timeline_end   The timeline end timestamp.
		 * @param int $total_days     Total days in the timeline.
		 *
		 * @return array<int, array{label: string, left: float}> Month markers with label and position.
		 */
		private function build_month_markers( int $timeline_start, int $timeline_end, int $total_days ): array {
			$month_markers   = array();
			$current_month_n = (int) gmdate( 'n', $timeline_start );
			$current_month_y = (int) gmdate( 'Y', $timeline_start );
			$current_month   = mktime( 0, 0, 0, $current_month_n, 1, $current_month_y );

			while ( $current_month <= $timeline_end ) {
				$offset = (int) round( ( $current_month - $timeline_start ) / 86400 );

				if ( $offset >= 0 ) {
					$month_markers[] = array(
						'label' => date_i18n( 'M Y', $current_month ),
						'left'  => ( $offset / $total_days ) * 100,
					);
				}

				$current_month = (int) strtotime( '+1 month', $current_month );
			}

			return $month_markers;
		}

		/**
		 * Computes the "Today" line position as a percentage of the timeline width.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param int $today_ts       Today's Unix timestamp.
		 * @param int $timeline_start The timeline start timestamp.
		 * @param int $timeline_end   The timeline end timestamp.
		 * @param int $total_days     Total days in the timeline.
		 *
		 * @return float|null The percentage position, or null if today is outside the range.
		 */
		private function compute_today_position( int $today_ts, int $timeline_start, int $timeline_end, int $total_days ): ?float {
			if ( $today_ts >= $timeline_start && $today_ts <= $timeline_end ) {
				return ( ( $today_ts - $timeline_start ) / 86400 ) / $total_days * 100;
			}

			return null;
		}

		/**
		 * Renders the complete timeline HTML.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param array[]    $valid         Sorted production data.
		 * @param array      $timeline      Timeline range data.
		 * @param array      $color_map     Color assignments by term.
		 * @param array[]    $month_markers Month marker data.
		 * @param float|null $today_left    Today-line position percentage.
		 * @param string     $color_by      The taxonomy used for coloring.
		 * @param array      $date_formats  Date format configuration.
		 *
		 * @return string The rendered HTML.
		 */
		private function render_timeline(
			array $valid,
			array $timeline,
			array $color_map,
			array $month_markers,
			?float $today_left,
			string $color_by,
			array $date_formats
		): string {
			$timeline_start = $timeline['start'];
			$total_days     = $timeline['total_days'];

			$timeline_data = array(
				'timelineStart' => $timeline_start,
				'timelineEnd'   => $timeline['end'],
				'totalDays'     => $total_days,
				'productions'   => array(),
			);

			foreach ( $valid as $p ) {
				$timeline_data['productions'][] = array(
					'id'        => $p['id'],
					'startDate' => $p['start_date'],
					'endDate'   => $p['end_date'],
					'events'    => $p['events'],
				);
			}

			ob_start();
			?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="telex-season-timeline__wrapper" data-timeline="<?php echo esc_attr( wp_json_encode( $timeline_data ) ); ?>">
		<button class="telex-season-timeline__zoom-out" aria-label="<?php esc_attr_e( 'Zoom out to full season view', 'telex-season-timeline' ); ?>" style="display:none;">
			<span aria-hidden="true">&larr;</span> <?php esc_html_e( 'Full Season', 'telex-season-timeline' ); ?>
		</button>
		<div class="telex-season-timeline__axis" aria-hidden="true">
			<?php foreach ( $month_markers as $marker ) : ?>
				<span class="telex-season-timeline__month-label" style="left:<?php echo esc_attr( $marker['left'] ); ?>%"><?php echo esc_html( $marker['label'] ); ?></span>
			<?php endforeach; ?>
			<?php if ( null !== $today_left ) : ?>
				<span class="telex-season-timeline__today-marker" style="left:<?php echo esc_attr( $today_left ); ?>%">
					<span class="telex-season-timeline__today-label"><?php esc_html_e( 'Today', 'telex-season-timeline' ); ?></span>
				</span>
			<?php endif; ?>
		</div>
		<?php if ( null !== $today_left ) : ?>
			<div class="telex-season-timeline__today-line" style="left:calc(var(--telex-label-offset, 172px) + (100% - var(--telex-label-offset, 172px)) * <?php echo esc_attr( $today_left / 100 ); ?>);top:0;bottom:0;position:absolute;" aria-hidden="true"></div>
		<?php endif; ?>
		<div class="telex-season-timeline__tracks" role="list">
			<?php
			foreach ( $valid as $p ) :
				echo $this->render_production_row( $p, $timeline_start, $total_days, $color_by, $color_map, $date_formats ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			endforeach;
			?>
		</div>
		<div class="telex-season-timeline__legend" aria-label="<?php esc_attr_e( 'Timeline legend', 'telex-season-timeline' ); ?>">
			<?php foreach ( $color_map as $legend_label => $legend_color ) : ?>
				<span class="telex-season-timeline__legend-item">
					<span class="telex-season-timeline__legend-swatch" style="background-color:<?php echo esc_attr( $legend_color ); ?>"></span>
					<?php echo esc_html( $legend_label ); ?>
				</span>
			<?php endforeach; ?>
		</div>
	</div>
</div>
			<?php
			return (string) ob_get_clean();
		}

		/**
		 * Renders a single production row within the timeline tracks.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param array  $p              Production data array.
		 * @param int    $timeline_start Timeline start timestamp.
		 * @param int    $total_days     Total days in the timeline.
		 * @param string $color_by       Taxonomy used for coloring.
		 * @param array  $color_map      Color assignments map.
		 * @param array  $date_formats   Date format configuration.
		 *
		 * @return string The rendered row HTML.
		 */
		private function render_production_row(
			array $p,
			int $timeline_start,
			int $total_days,
			string $color_by,
			array $color_map,
			array $date_formats
		): string {
			$start_ts  = (int) strtotime( $p['start_date'] );
			$end_ts    = (int) strtotime( $p['end_date'] );
			$offset_d  = (int) round( ( $start_ts - $timeline_start ) / 86400 );
			$duration  = max( 1, (int) round( ( $end_ts - $start_ts ) / 86400 ) );
			$left      = ( $offset_d / $total_days ) * 100;
			$width     = max( 1, ( $duration / $total_days ) * 100 );
			$label     = isset( $p['color_label'] ) ? $p['color_label'] : '';
			$key       = ! empty( $label ) ? $label : __( 'Unknown', 'telex-season-timeline' );
			$color     = $color_map[ $key ];

			$start_fmt = date_i18n( $date_formats['tooltip_date'], $start_ts );
			$end_fmt   = date_i18n( $date_formats['tooltip_date'], $end_ts );

			$perf_text = sprintf(
				/* translators: %d: number of performances */
				_n( '%d performance', '%d performances', $p['performance_count'], 'telex-season-timeline' ),
				$p['performance_count']
			);

			$start_aria  = date_i18n( $date_formats['site_date'], $start_ts );
			$end_aria    = date_i18n( $date_formats['site_date'], $end_ts );
			$events_json = wp_json_encode( $p['events'] );

			/* translators: 1: production title, 2: start date, 3: end date, 4: performance count text */
			$aria_label = sprintf(
				__( '%1$s: %2$s - %3$s, %4$s. Click to zoom in.', 'telex-season-timeline' ),
				$p['title'],
				$start_aria,
				$end_aria,
				$perf_text
			);

			/* translators: %s: production title */
			$trigger_aria = sprintf(
				__( 'Expand timeline for %s', 'telex-season-timeline' ),
				$p['title']
			);

			ob_start();
			?>
			<div class="telex-season-timeline__row" role="listitem" data-production-id="<?php echo esc_attr( $p['id'] ); ?>">
				<span class="telex-season-timeline__production-label">
					<button type="button" class="telex-season-timeline__production-trigger" data-production-id="<?php echo esc_attr( $p['id'] ); ?>" aria-label="<?php echo esc_attr( $trigger_aria ); ?>"><?php echo esc_html( $p['title'] ); ?></button>
				</span>
				<div class="telex-season-timeline__bar-track">
					<div
						class="telex-season-timeline__bar"
						style="left:<?php echo esc_attr( $left ); ?>%;width:<?php echo esc_attr( $width ); ?>%;background-color:<?php echo esc_attr( $color ); ?>"
						tabindex="0"
						role="button"
						data-production-id="<?php echo esc_attr( $p['id'] ); ?>"
						data-title="<?php echo esc_attr( $p['title'] ); ?>"
						data-color="<?php echo esc_attr( $color ); ?>"
						data-start="<?php echo esc_attr( $p['start_date'] ); ?>"
						data-end="<?php echo esc_attr( $p['end_date'] ); ?>"
						data-events="<?php echo esc_attr( $events_json ); ?>"
						data-excerpt="<?php echo esc_attr( $p['excerpt'] ); ?>"
						data-thumbnail="<?php echo esc_attr( $p['thumbnail'] ); ?>"
						data-url="<?php echo esc_url( $p['url'] ); ?>"
						aria-label="<?php echo esc_attr( $aria_label ); ?>"
					>
						<span class="telex-season-timeline__bar-text"><?php echo esc_html( $p['title'] ); ?></span>
						<span class="telex-season-timeline__tooltip" aria-hidden="true">
							<span class="telex-season-timeline__tooltip-title"><?php echo esc_html( $p['title'] ); ?></span>
							<span class="telex-season-timeline__tooltip-meta"><?php echo esc_html( $start_fmt . ' - ' . $end_fmt ); ?> &middot; <?php echo esc_html( $perf_text ); ?></span>
						</span>
					</div>
				</div>
			</div>
			<?php
			return (string) ob_get_clean();
		}
	}
}

/*
 * Execute the renderer.
 *
 * The $attributes variable is provided by WordPress when loading this file
 * as the block's render callback.
 */
echo Telex_Season_Timeline_Renderer::get_instance()->render( $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
