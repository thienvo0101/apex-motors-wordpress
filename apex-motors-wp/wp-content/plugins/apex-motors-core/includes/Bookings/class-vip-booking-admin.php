<?php
/**
 * WP Admin metabox, custom list-table columns, status filters, and workflow notifications for VIP Bookings.
 *
 * @package ApexMotors\Bookings
 */

declare(strict_types=1);

namespace ApexMotors\Bookings;

defined( 'ABSPATH' ) || exit;

/**
 * Manages showroom staff administration UI and workflow transitions for apex_vip_booking.
 */
final class Vip_Booking_Admin {

	private const NONCE_ACTION = 'apex_motors_core_save_vip_booking';
	private const NONCE_NAME   = 'apex_vip_booking_save_nonce';

	/**
	 * Canonical booking statuses shared across CPT, REST API, and My Account.
	 *
	 * @var string[]
	 */
	public const ALLOWED_STATUSES = Vip_Booking_CPT::ALLOWED_STATUSES;

	/**
	 * Register WP Admin metabox, list-table, filter, and status email hooks.
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post_' . Vip_Booking_CPT::POST_TYPE, array( $this, 'save_meta_box' ), 10, 2 );
		add_filter( 'manage_' . Vip_Booking_CPT::POST_TYPE . '_posts_columns', array( $this, 'register_columns' ) );
		add_action( 'manage_' . Vip_Booking_CPT::POST_TYPE . '_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
		add_filter( 'manage_edit-' . Vip_Booking_CPT::POST_TYPE . '_sortable_columns', array( $this, 'register_sortable_columns' ) );
		add_action( 'restrict_manage_posts', array( $this, 'render_status_filter_dropdown' ) );
		add_action( 'pre_get_posts', array( $this, 'apply_admin_filters_and_sorting' ) );
		add_filter( 'views_edit-' . Vip_Booking_CPT::POST_TYPE, array( $this, 'add_status_views' ) );
		add_action( 'apex_motors_core_vip_booking_status_changed', array( $this, 'send_status_update_email' ), 10, 3 );
	}

	/**
	 * Attach the VIP Appointment Details metabox.
	 */
	public function register_meta_boxes(): void {
		add_meta_box(
			'apex_vip_booking_details',
			esc_html__( 'VIP Appointment Details', 'apex-motors-core' ),
			array( $this, 'render_meta_box' ),
			Vip_Booking_CPT::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render fully escaped VIP booking management controls inside WP Admin.
	 *
	 * @param \WP_Post $post Current booking post object.
	 */
	public function render_meta_box( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$status       = Vip_Booking_CPT::sanitize_status( get_post_meta( $post->ID, '_apex_booking_status', true ) );
		$type         = Vip_Booking_CPT::sanitize_type( get_post_meta( $post->ID, '_apex_booking_type', true ) );
		$product_id   = absint( get_post_meta( $post->ID, '_apex_booking_product_id', true ) );
		$variation_id = absint( get_post_meta( $post->ID, '_apex_booking_variation_id', true ) );
		$user_id      = absint( get_post_meta( $post->ID, '_apex_booking_user_id', true ) );
		$name         = (string) get_post_meta( $post->ID, '_apex_booking_name', true );
		$email        = (string) get_post_meta( $post->ID, '_apex_booking_email', true );
		$phone        = (string) get_post_meta( $post->ID, '_apex_booking_phone', true );
		$date         = (string) get_post_meta( $post->ID, '_apex_booking_date', true );
		$time_slot    = (string) get_post_meta( $post->ID, '_apex_booking_time_slot', true );
		$notes        = (string) get_post_meta( $post->ID, '_apex_booking_notes', true );
		$reference    = Vip_Booking_CPT::format_reference( $post->ID );
		$time_slots   = Vip_Booking_CPT::get_allowed_time_slots();
		$edit_link    = $product_id > 0 ? get_edit_post_link( $product_id ) : '';
		$user_obj     = $user_id > 0 ? get_userdata( $user_id ) : false;
		$user_link    = $user_id > 0 ? get_edit_user_link( $user_id ) : '';
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Booking Reference', 'apex-motors-core' ); ?></th>
				<td><strong><?php echo esc_html( $reference ); ?></strong></td>
			</tr>
			<tr>
				<th scope="row">
					<label for="apex_booking_status"><?php esc_html_e( 'Booking Status', 'apex-motors-core' ); ?></label>
				</th>
				<td>
					<select id="apex_booking_status" name="apex_booking_status">
						<?php foreach ( self::ALLOWED_STATUSES as $allowed_status ) : ?>
							<option value="<?php echo esc_attr( $allowed_status ); ?>" <?php selected( $status, $allowed_status ); ?>>
								<?php echo esc_html( Vip_Booking_CPT::get_status_label( $allowed_status ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="apex_booking_type"><?php esc_html_e( 'Appointment Type', 'apex-motors-core' ); ?></label>
				</th>
				<td>
					<select id="apex_booking_type" name="apex_booking_type">
						<?php foreach ( Vip_Booking_CPT::ALLOWED_TYPES as $allowed_type ) : ?>
							<option value="<?php echo esc_attr( $allowed_type ); ?>" <?php selected( $type, $allowed_type ); ?>>
								<?php echo esc_html( Vip_Booking_CPT::get_type_label( $allowed_type ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Requested Vehicle', 'apex-motors-core' ); ?></th>
				<td>
					<?php if ( $product_id > 0 && is_string( $edit_link ) && '' !== $edit_link ) : ?>
						<a href="<?php echo esc_url( $edit_link ); ?>">
							<?php echo esc_html( $this->format_vehicle_label( $product_id, $variation_id ) ); ?>
						</a>
					<?php else : ?>
						<em><?php esc_html_e( 'General Showroom Concierge Consultation', 'apex-motors-core' ); ?></em>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="apex_booking_date"><?php esc_html_e( 'Preferred Date', 'apex-motors-core' ); ?></label>
				</th>
				<td>
					<input type="date" id="apex_booking_date" name="apex_booking_date" value="<?php echo esc_attr( $date ); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="apex_booking_time_slot"><?php esc_html_e( 'Time Slot', 'apex-motors-core' ); ?></label>
				</th>
				<td>
					<select id="apex_booking_time_slot" name="apex_booking_time_slot">
						<?php foreach ( $time_slots as $slot ) : ?>
							<option value="<?php echo esc_attr( $slot ); ?>" <?php selected( $time_slot, $slot ); ?>>
								<?php echo esc_html( $slot ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="apex_booking_name"><?php esc_html_e( 'Client Name', 'apex-motors-core' ); ?></label>
				</th>
				<td>
					<input type="text" id="apex_booking_name" name="apex_booking_name" class="regular-text" value="<?php echo esc_attr( $name ); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="apex_booking_email"><?php esc_html_e( 'Client Email', 'apex-motors-core' ); ?></label>
				</th>
				<td>
					<input type="email" id="apex_booking_email" name="apex_booking_email" class="regular-text" value="<?php echo esc_attr( $email ); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="apex_booking_phone"><?php esc_html_e( 'Client Phone', 'apex-motors-core' ); ?></label>
				</th>
				<td>
					<input type="text" id="apex_booking_phone" name="apex_booking_phone" class="regular-text" value="<?php echo esc_attr( $phone ); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Linked Account', 'apex-motors-core' ); ?></th>
				<td>
					<?php if ( $user_obj instanceof \WP_User && '' !== $user_link ) : ?>
						<a href="<?php echo esc_url( $user_link ); ?>">
							<?php echo esc_html( $user_obj->display_name . ' (#' . $user_id . ')' ); ?>
						</a>
					<?php else : ?>
						<span><?php esc_html_e( 'Guest Visitor', 'apex-motors-core' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="apex_booking_notes"><?php esc_html_e( 'Concierge Notes', 'apex-motors-core' ); ?></label>
				</th>
				<td>
					<textarea id="apex_booking_notes" name="apex_booking_notes" rows="4" class="large-text"><?php echo esc_textarea( $notes ); ?></textarea>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Validate, sanitize, and persist admin edits to a VIP booking.
	 *
	 * @param int      $post_id Booking post ID.
	 * @param \WP_Post $post    Booking post object.
	 */
	public function save_meta_box( int $post_id, \WP_Post $post ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || Vip_Booking_CPT::POST_TYPE !== $post->post_type ) {
			return;
		}

		$nonce = isset( $_POST[ self::NONCE_NAME ] ) && is_string( $_POST[ self::NONCE_NAME ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$old_status = Vip_Booking_CPT::sanitize_status( get_post_meta( $post_id, '_apex_booking_status', true ) );
		$new_status = $old_status;

		if ( isset( $_POST['apex_booking_status'] ) && is_string( $_POST['apex_booking_status'] ) ) {
			$raw_status = sanitize_key( wp_unslash( $_POST['apex_booking_status'] ) );
			if ( in_array( $raw_status, self::ALLOWED_STATUSES, true ) ) {
				$new_status = $raw_status;
				update_post_meta( $post_id, '_apex_booking_status', $new_status );
			}
		}

		if ( isset( $_POST['apex_booking_type'] ) && is_string( $_POST['apex_booking_type'] ) ) {
			$raw_type = sanitize_key( wp_unslash( $_POST['apex_booking_type'] ) );
			if ( in_array( $raw_type, Vip_Booking_CPT::ALLOWED_TYPES, true ) ) {
				update_post_meta( $post_id, '_apex_booking_type', $raw_type );
			}
		}

		if ( isset( $_POST['apex_booking_date'] ) && is_string( $_POST['apex_booking_date'] ) ) {
			$raw_date = sanitize_text_field( wp_unslash( $_POST['apex_booking_date'] ) );
			$parsed   = \DateTimeImmutable::createFromFormat( '!Y-m-d', $raw_date, wp_timezone() );
			if ( false !== $parsed && $parsed->format( 'Y-m-d' ) === $raw_date ) {
				update_post_meta( $post_id, '_apex_booking_date', $raw_date );
			}
		}

		if ( isset( $_POST['apex_booking_time_slot'] ) && is_string( $_POST['apex_booking_time_slot'] ) ) {
			$raw_slot = sanitize_text_field( wp_unslash( $_POST['apex_booking_time_slot'] ) );
			if ( in_array( $raw_slot, Vip_Booking_CPT::get_allowed_time_slots(), true ) ) {
				update_post_meta( $post_id, '_apex_booking_time_slot', $raw_slot );
			}
		}

		if ( isset( $_POST['apex_booking_name'] ) && is_string( $_POST['apex_booking_name'] ) ) {
			update_post_meta( $post_id, '_apex_booking_name', sanitize_text_field( wp_unslash( $_POST['apex_booking_name'] ) ) );
		}

		if ( isset( $_POST['apex_booking_email'] ) && is_string( $_POST['apex_booking_email'] ) ) {
			$raw_email = sanitize_email( wp_unslash( $_POST['apex_booking_email'] ) );
			if ( is_email( $raw_email ) ) {
				update_post_meta( $post_id, '_apex_booking_email', $raw_email );
			}
		}

		if ( isset( $_POST['apex_booking_phone'] ) && is_string( $_POST['apex_booking_phone'] ) ) {
			update_post_meta( $post_id, '_apex_booking_phone', sanitize_text_field( wp_unslash( $_POST['apex_booking_phone'] ) ) );
		}

		if ( isset( $_POST['apex_booking_notes'] ) && is_string( $_POST['apex_booking_notes'] ) ) {
			$clean_notes = sanitize_textarea_field( wp_unslash( $_POST['apex_booking_notes'] ) );
			$clean_notes = function_exists( 'mb_substr' )
				? mb_substr( $clean_notes, 0, 1000, 'UTF-8' )
				: substr( $clean_notes, 0, 1000 );
			update_post_meta( $post_id, '_apex_booking_notes', $clean_notes );
		}

		if ( $old_status !== $new_status ) {
			/**
			 * Fires when a showroom administrator transitions a VIP booking status.
			 *
			 * @param int    $post_id    Booking post ID.
			 * @param string $old_status Previous status slug.
			 * @param string $new_status New status slug.
			 */
			do_action( 'apex_motors_core_vip_booking_status_changed', $post_id, $old_status, $new_status );
		}
	}

	/**
	 * Define custom WP Admin list-table columns for VIP Bookings.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function register_columns( array $columns ): array {
		return array(
			'cb'            => $columns['cb'] ?? '<input type="checkbox" />',
			'title'         => esc_html__( 'Reference & Summary', 'apex-motors-core' ),
			'apex_client'   => esc_html__( 'Client', 'apex-motors-core' ),
			'apex_vehicle'  => esc_html__( 'Vehicle', 'apex-motors-core' ),
			'apex_type'     => esc_html__( 'Type', 'apex-motors-core' ),
			'apex_schedule' => esc_html__( 'Preferred Schedule', 'apex-motors-core' ),
			'apex_status'   => esc_html__( 'Status', 'apex-motors-core' ),
			'date'          => esc_html__( 'Submitted', 'apex-motors-core' ),
		);
	}

	/**
	 * Render custom WP Admin list-table cells with strict escaping.
	 *
	 * @param string $column  Column slug.
	 * @param int    $post_id Booking post ID.
	 */
	public function render_column( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'apex_client':
				$name  = (string) get_post_meta( $post_id, '_apex_booking_name', true );
				$email = (string) get_post_meta( $post_id, '_apex_booking_email', true );
				$phone = (string) get_post_meta( $post_id, '_apex_booking_phone', true );
				echo '<strong>' . esc_html( $name ) . '</strong><br />';
				echo '<span>' . esc_html( $email ) . '</span>';
				if ( '' !== $phone ) {
					echo '<br /><span>' . esc_html( $phone ) . '</span>';
				}
				break;

			case 'apex_vehicle':
				$product_id   = absint( get_post_meta( $post_id, '_apex_booking_product_id', true ) );
				$variation_id = absint( get_post_meta( $post_id, '_apex_booking_variation_id', true ) );
				if ( $product_id > 0 ) {
					$edit_link = get_edit_post_link( $product_id );
					$label     = $this->format_vehicle_label( $product_id, $variation_id );
					if ( is_string( $edit_link ) && '' !== $edit_link ) {
						echo '<a href="' . esc_url( $edit_link ) . '">' . esc_html( $label ) . '</a>';
					} else {
						echo esc_html( $label );
					}
				} else {
					echo '<em>' . esc_html__( 'General Consultation', 'apex-motors-core' ) . '</em>';
				}
				break;

			case 'apex_type':
				$type = Vip_Booking_CPT::sanitize_type( get_post_meta( $post_id, '_apex_booking_type', true ) );
				echo esc_html( Vip_Booking_CPT::get_type_label( $type ) );
				break;

			case 'apex_schedule':
				$date = (string) get_post_meta( $post_id, '_apex_booking_date', true );
				$slot = (string) get_post_meta( $post_id, '_apex_booking_time_slot', true );
				echo '<strong>' . esc_html( $date ) . '</strong><br />';
				echo '<span>' . esc_html( $slot ) . '</span>';
				break;

			case 'apex_status':
				$status = Vip_Booking_CPT::sanitize_status( get_post_meta( $post_id, '_apex_booking_status', true ) );
				$colors = array(
					'pending'   => '#b45309',
					'confirmed' => '#15803d',
					'completed' => '#1d4ed8',
					'cancelled' => '#b91c1c',
				);
				$bg     = $colors[ $status ] ?? '#4b5563';
				echo '<span style="display:inline-block;padding:2px 8px;border-radius:3px;color:#fff;font-weight:600;background:' . esc_attr( $bg ) . ';">'
					. esc_html( Vip_Booking_CPT::get_status_label( $status ) )
					. '</span>';
				break;
		}
	}

	/**
	 * Register sortable columns on the VIP Bookings table.
	 *
	 * @param array<string, string> $columns Sortable columns.
	 * @return array<string, string>
	 */
	public function register_sortable_columns( array $columns ): array {
		$columns['apex_schedule'] = 'apex_booking_date';
		$columns['apex_status']   = 'apex_booking_status';
		return $columns;
	}

	/**
	 * Render status dropdown filter above the VIP Bookings admin table.
	 *
	 * @param string $post_type Current admin screen post type.
	 */
	public function render_status_filter_dropdown( string $post_type ): void {
		if ( Vip_Booking_CPT::POST_TYPE !== $post_type ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin list table filter.
		$selected = isset( $_GET['apex_booking_status'] ) && is_string( $_GET['apex_booking_status'] ) ? sanitize_key( wp_unslash( $_GET['apex_booking_status'] ) ) : '';
		?>
		<label for="filter-by-apex-booking-status" class="screen-reader-text">
			<?php esc_html_e( 'Filter by booking status', 'apex-motors-core' ); ?>
		</label>
		<select id="filter-by-apex-booking-status" name="apex_booking_status">
			<option value=""><?php esc_html_e( 'All Booking Statuses', 'apex-motors-core' ); ?></option>
			<?php foreach ( self::ALLOWED_STATUSES as $status ) : ?>
				<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $selected, $status ); ?>>
					<?php echo esc_html( Vip_Booking_CPT::get_status_label( $status ) ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Apply admin status filter and custom column sorting on VIP Bookings list table.
	 *
	 * @param \WP_Query $query Main admin query.
	 */
	public function apply_admin_filters_and_sorting( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( Vip_Booking_CPT::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin list table filter.
		$filter_status = isset( $_GET['apex_booking_status'] ) && is_string( $_GET['apex_booking_status'] ) ? sanitize_key( wp_unslash( $_GET['apex_booking_status'] ) ) : '';
		if ( in_array( $filter_status, self::ALLOWED_STATUSES, true ) ) {
			$meta_query   = (array) $query->get( 'meta_query' );
			$meta_query[] = array(
				'key'   => '_apex_booking_status',
				'value' => $filter_status,
			);
			$query->set( 'meta_query', $meta_query );
		}

		$orderby = (string) $query->get( 'orderby' );
		if ( 'apex_booking_date' === $orderby ) {
			$query->set( 'meta_key', '_apex_booking_date' );
			$query->set( 'orderby', 'meta_value' );
		} elseif ( 'apex_booking_status' === $orderby ) {
			$query->set( 'meta_key', '_apex_booking_status' );
			$query->set( 'orderby', 'meta_value' );
		}
	}

	/**
	 * Add quick-filter status views with prepared aggregate SQL counts above the list table.
	 *
	 * @param array<string, string> $views Existing view links.
	 * @return array<string, string>
	 */
	public function add_status_views( array $views ): array {
		$counts = $this->get_status_counts();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin list table view highlight.
		$current = isset( $_GET['apex_booking_status'] ) && is_string( $_GET['apex_booking_status'] ) ? sanitize_key( wp_unslash( $_GET['apex_booking_status'] ) ) : '';

		foreach ( self::ALLOWED_STATUSES as $status ) {
			$url   = add_query_arg(
				array(
					'post_type'           => Vip_Booking_CPT::POST_TYPE,
					'apex_booking_status' => $status,
				),
				admin_url( 'edit.php' )
			);
			$class = $current === $status ? ' class="current"' : '';
			$count = $counts[ $status ] ?? 0;

			$views[ 'apex_' . $status ] = sprintf(
				'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
				esc_url( $url ),
				$class,
				esc_html( Vip_Booking_CPT::get_status_label( $status ) ),
				absint( $count )
			);
		}

		return $views;
	}

	/**
	 * Return prepared aggregate booking counts keyed by status.
	 *
	 * @return array<string, int>
	 */
	public function get_status_counts(): array {
		global $wpdb;

		$counts = array_fill_keys( self::ALLOWED_STATUSES, 0 );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.meta_value AS booking_status, COUNT(p.ID) AS total
				 FROM {$wpdb->posts} AS p
				 INNER JOIN {$wpdb->postmeta} AS pm
				   ON p.ID = pm.post_id AND pm.meta_key = %s
				 WHERE p.post_type = %s
				   AND p.post_status = %s
				 GROUP BY pm.meta_value",
				'_apex_booking_status',
				Vip_Booking_CPT::POST_TYPE,
				'publish'
			),
			ARRAY_A
		);

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$status = sanitize_key( (string) ( $row['booking_status'] ?? '' ) );
				if ( array_key_exists( $status, $counts ) ) {
					$counts[ $status ] = absint( $row['total'] ?? 0 );
				}
			}
		}

		return $counts;
	}

	/**
	 * Send a non-blocking customer status notification when confirmed or cancelled.
	 *
	 * @param int    $booking_id Booking post ID.
	 * @param string $old_status Previous status.
	 * @param string $new_status New status.
	 */
	public function send_status_update_email( int $booking_id, string $old_status, string $new_status ): void {
		unset( $old_status );

		if ( ! in_array( $new_status, array( 'confirmed', 'cancelled' ), true ) ) {
			return;
		}

		$email = sanitize_email( (string) get_post_meta( $booking_id, '_apex_booking_email', true ) );
		if ( ! is_email( $email ) ) {
			return;
		}

		$name      = (string) get_post_meta( $booking_id, '_apex_booking_name', true );
		$date      = (string) get_post_meta( $booking_id, '_apex_booking_date', true );
		$slot      = (string) get_post_meta( $booking_id, '_apex_booking_time_slot', true );
		$reference = Vip_Booking_CPT::format_reference( $booking_id );
		$label     = Vip_Booking_CPT::get_status_label( $new_status );

		$subject = sprintf(
			/* translators: 1: booking reference, 2: status label */
			__( 'Apex Motors VIP Appointment %1$s — %2$s', 'apex-motors-core' ),
			$reference,
			$label
		);

		$message = sprintf(
			/* translators: 1: client name, 2: reference, 3: status label, 4: date, 5: slot */
			__( "Dear %1\$s,\n\nYour VIP showroom appointment (%2\$s) status has been updated to: %3\$s.\n\nScheduled Date: %4\$s\nTime Slot: %5\$s\n\nWarm regards,\nApex Motors Concierge", 'apex-motors-core' ),
			$name,
			$reference,
			$label,
			$date,
			$slot
		);

		$sent = wp_mail( $email, $subject, $message );
		if ( ! $sent && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( sprintf( '[Apex Motors] Status update email could not be dispatched for %s (non-blocking).', $reference ) );
		}
	}

	/**
	 * Build a readable vehicle and variation label for admin screens.
	 *
	 * @param int $product_id   Parent product ID.
	 * @param int $variation_id Optional variation ID.
	 * @return string
	 */
	private function format_vehicle_label( int $product_id, int $variation_id ): string {
		$title = get_the_title( $product_id );
		if ( '' === $title ) {
			return sprintf( '#%d', $product_id );
		}

		if ( $variation_id > 0 && function_exists( 'wc_get_product' ) ) {
			$variation = wc_get_product( $variation_id );
			if ( $variation instanceof \WC_Product_Variation ) {
				$attrs = array_values( array_filter( $variation->get_attributes() ) );
				if ( ! empty( $attrs ) ) {
					return $title . ' — ' . implode( ' / ', $attrs );
				}
			}
		}

		return $title;
	}
}
