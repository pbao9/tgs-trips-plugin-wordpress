<?php
/*
Plugin Name: TGS Trips & Car Search
Description: Tạo post type "Chuyến đi", meta box Google Maps (Places Autocomplete), form tìm xe với Google API và trang cài đặt API Key.
Version: 1.0.0
Author: TGS
Text Domain: tgs-trips
*/

if (!defined('ABSPATH')) {
	exit;
}

define('TGS_TRIPS_VERSION', '1.2.0');
define('TGS_TRIPS_DIR', plugin_dir_path(__FILE__));
define('TGS_TRIPS_URL', plugin_dir_url(__FILE__));

add_action('plugins_loaded', function () {
	load_plugin_textdomain('tgs-trips', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

register_activation_hook(__FILE__, function () {
	if (!get_option('tgs_google_maps_api_key')) {
		add_option('tgs_google_maps_api_key', '');
	}
});

add_action('init', function () {
	$labels = [
		'name' => __('Chuyến đi', 'tgs-trips'),
		'singular_name' => __('Chuyến đi', 'tgs-trips'),
		'add_new' => __('Thêm mới', 'tgs-trips'),
		'add_new_item' => __('Thêm chuyến đi', 'tgs-trips'),
		'edit_item' => __('Sửa chuyến đi', 'tgs-trips'),
		'new_item' => __('Chuyến đi mới', 'tgs-trips'),
		'all_items' => __('Tất cả chuyến đi', 'tgs-trips'),
		'view_item' => __('Xem chuyến đi', 'tgs-trips'),
		'not_found' => __('Không tìm thấy', 'tgs-trips'),
		'not_found_in_trash' => __('Không có trong thùng rác', 'tgs-trips'),
	];

	register_post_type('tgs_trip', [
		'labels' => $labels,
		'public' => false,
		'show_ui' => true,
		'show_in_menu' => true,
		'menu_position' => 25,
		'menu_icon' => 'dashicons-location-alt',
		'supports' => ['title'],
		'has_archive' => false,
		'rewrite' => false,
	]);

	// Cars CPT
	$carLabels = [
		'name' => __('Xe', 'tgs-trips'),
		'singular_name' => __('Xe', 'tgs-trips'),
		'add_new' => __('Thêm xe', 'tgs-trips'),
		'add_new_item' => __('Thêm xe mới', 'tgs-trips'),
		'edit_item' => __('Sửa xe', 'tgs-trips'),
		'new_item' => __('Xe mới', 'tgs-trips'),
		'all_items' => __('Tất cả xe', 'tgs-trips'),
	];
	register_post_type('tgs_car', [
		'labels' => $carLabels,
		'public' => false,
		'show_ui' => true,
		'show_in_menu' => true,
		'menu_position' => 26,
		'menu_icon' => 'dashicons-car',
		'supports' => ['title'],
		'has_archive' => false,
		'rewrite' => false,
	]);

	// Car segments taxonomy
	register_taxonomy('tgs_car_segment', 'tgs_car', [
		'labels' => [
			'name' => __('Phân khúc xe', 'tgs-trips'),
			'singular_name' => __('Phân khúc', 'tgs-trips'),
		],
		'public' => false,
		'show_ui' => true,
		'hierarchical' => false,
	]);

	// Bookings CPT (Đơn chuyến)
	$bookingLabels = [
		'name' => __('Đơn chuyến', 'tgs-trips'),
		'singular_name' => __('Đơn chuyến', 'tgs-trips'),
		'add_new' => __('Thêm đơn', 'tgs-trips'),
		'add_new_item' => __('Thêm đơn chuyến', 'tgs-trips'),
		'edit_item' => __('Sửa đơn chuyến', 'tgs-trips'),
		'new_item' => __('Đơn chuyến mới', 'tgs-trips'),
		'all_items' => __('Tất cả đơn chuyến', 'tgs-trips'),
		'view_item' => __('Xem đơn chuyến', 'tgs-trips'),
		'not_found' => __('Không tìm thấy', 'tgs-trips'),
		'not_found_in_trash' => __('Không có trong thùng rác', 'tgs-trips'),
	];
    register_post_type('tgs_booking', [
		'labels' => $bookingLabels,
		'public' => false,
		'show_ui' => true,
		'show_in_menu' => true,
		'menu_position' => 27,
		'menu_icon' => 'dashicons-clipboard',
		'supports' => ['title'],
		'has_archive' => false,
		'rewrite' => false,
	]);
    // Custom booking status: success (confirmed with customer)
    register_post_status('tgs_success', [
        'label' => _x('Đã xác nhận', 'post', 'tgs-trips'),
        'public' => false,
        'exclude_from_search' => true,
        'show_in_admin_all_list' => true,
        'show_in_admin_status_list' => true,
        'label_count' => _n_noop('Đã xác nhận <span class="count">(%s)</span>', 'Đã xác nhận <span class="count">(%s)</span>'),
    ]);
});

add_action('add_meta_boxes', function () {
	add_meta_box(
		'tgs_trip_meta',
		__('Thông tin chuyến đi', 'tgs-trips'),
		function ($post) {
			$pickup = get_post_meta($post->ID, 'tgs_pickup', true);
			$pickup_lat = get_post_meta($post->ID, 'tgs_pickup_lat', true);
			$pickup_lng = get_post_meta($post->ID, 'tgs_pickup_lng', true);
			$pickup_place_id = get_post_meta($post->ID, 'tgs_pickup_place_id', true);
			$dropoff = get_post_meta($post->ID, 'tgs_dropoff', true);
			$dropoff_lat = get_post_meta($post->ID, 'tgs_dropoff_lat', true);
			$dropoff_lng = get_post_meta($post->ID, 'tgs_dropoff_lng', true);
			$dropoff_place_id = get_post_meta($post->ID, 'tgs_dropoff_place_id', true);
			$distance_text = get_post_meta($post->ID, 'tgs_distance_text', true);
			$distance_value = get_post_meta($post->ID, 'tgs_distance_value', true);
			$duration_text = get_post_meta($post->ID, 'tgs_duration_text', true);
			$duration_value = get_post_meta($post->ID, 'tgs_duration_value', true);
			wp_nonce_field('tgs_trip_meta_nonce', 'tgs_trip_meta_nonce_field');
			$car_ids = get_post_meta($post->ID, 'tgs_car_ids', true);
			if (!is_array($car_ids)) { $car_ids = array_filter([(int) get_post_meta($post->ID, 'tgs_car_id', true)]); }
			$customer_name = get_post_meta($post->ID, 'tgs_customer_name', true);
			$customer_phone = get_post_meta($post->ID, 'tgs_customer_phone', true);
			$customer_email = get_post_meta($post->ID, 'tgs_customer_email', true);
			$customer_address = get_post_meta($post->ID, 'tgs_customer_address', true);
            $available_cars = get_posts([
                'post_type' => 'tgs_car',
                'numberposts' => -1,
                'post_status' => 'publish',
                'orderby' => 'title',
                'order' => 'ASC',
                'meta_query' => [
                    [
                        'key' => 'tgs_car_available',
                        'value' => '1',
                        'compare' => '=',
                    ],
                ],
            ]);
			?>
			<div class="tgs-trip-fields" style="display:grid; gap:12px;">
				<div style="border:1px solid #e2e2e2; padding:12px; border-radius:4px;">
					<h4 style="margin:0 0 8px;"><?php echo esc_html(__('Điểm đón/trả', 'tgs-trips')); ?></h4>
					<p>
						<label for="tgs_pickup"><strong><?php echo esc_html(__('Điểm đón', 'tgs-trips')); ?></strong></label><br/>
						<input type="text" id="tgs_pickup" name="tgs_pickup" value="<?php echo esc_attr($pickup); ?>" class="regular-text" placeholder="<?php echo esc_attr(__('Nhập điểm đón...', 'tgs-trips')); ?>" />
						<input type="hidden" id="tgs_pickup_lat" name="tgs_pickup_lat" value="<?php echo esc_attr($pickup_lat); ?>" />
						<input type="hidden" id="tgs_pickup_lng" name="tgs_pickup_lng" value="<?php echo esc_attr($pickup_lng); ?>" />
						<input type="hidden" id="tgs_pickup_place_id" name="tgs_pickup_place_id" value="<?php echo esc_attr($pickup_place_id); ?>" />
					</p>
					<p>
						<label for="tgs_dropoff"><strong><?php echo esc_html(__('Điểm trả', 'tgs-trips')); ?></strong></label><br/>
						<input type="text" id="tgs_dropoff" name="tgs_dropoff" value="<?php echo esc_attr($dropoff); ?>" class="regular-text" placeholder="<?php echo esc_attr(__('Nhập điểm trả...', 'tgs-trips')); ?>" />
						<input type="hidden" id="tgs_dropoff_lat" name="tgs_dropoff_lat" value="<?php echo esc_attr($dropoff_lat); ?>" />
						<input type="hidden" id="tgs_dropoff_lng" name="tgs_dropoff_lng" value="<?php echo esc_attr($dropoff_lng); ?>" />
						<input type="hidden" id="tgs_dropoff_place_id" name="tgs_dropoff_place_id" value="<?php echo esc_attr($dropoff_place_id); ?>" />
					</p>
					<p>
						<button type="button" class="button" id="tgs_compute_distance"><?php echo esc_html(__('Tính khoảng cách', 'tgs-trips')); ?></button>
					</p>
				</div>

				<div style="border:1px solid #e2e2e2; padding:12px; border-radius:4px;">
					<h4 style="margin:0 0 8px;"><?php echo esc_html(__('Khoảng cách/Thời gian', 'tgs-trips')); ?></h4>
					<p>
						<label><strong><?php echo esc_html(__('Khoảng cách', 'tgs-trips')); ?></strong></label><br/>
						<input type="text" id="tgs_distance_text" name="tgs_distance_text" value="<?php echo esc_attr($distance_text); ?>" class="regular-text" placeholder="0 km" />
						<input type="hidden" id="tgs_distance_value" name="tgs_distance_value" value="<?php echo esc_attr($distance_value); ?>" />
					</p>
					<p>
						<label><strong><?php echo esc_html(__('Thời gian dự kiến', 'tgs-trips')); ?></strong></label><br/>
						<input type="text" id="tgs_duration_text" name="tgs_duration_text" value="<?php echo esc_attr($duration_text); ?>" class="regular-text" placeholder="0 min" />
						<input type="hidden" id="tgs_duration_value" name="tgs_duration_value" value="<?php echo esc_attr($duration_value); ?>" />
					</p>
					<p class="description" style="margin-top:8px;">
						<?php echo esc_html(__('Sử dụng Google Places Autocomplete để chọn địa điểm.', 'tgs-trips')); ?>
					</p>
				</div>

                

				<div style="border:1px solid #e2e2e2; padding:12px; border-radius:4px;">
					<h4 style="margin:0 0 8px;"><?php echo esc_html(__('Xe (chọn nhiều xe trống)', 'tgs-trips')); ?></h4>
					<p>
						<label for="tgs_car_ids"><strong><?php echo esc_html(__('Xe được gán (chọn nhiều)', 'tgs-trips')); ?></strong></label><br/>
                    <select id="tgs_car_ids" class="tgs-select2" name="tgs_car_ids[]" multiple size="6" style="min-width:280px;">
                        <?php foreach ($available_cars as $car) : $selected = in_array($car->ID, $car_ids, true) ? 'selected' : ''; $seats = (int) get_post_meta($car->ID, 'tgs_car_seats', true); $plate = get_post_meta($car->ID, 'tgs_car_plate', true); ?>
                            <option value="<?php echo esc_attr($car->ID); ?>" <?php echo $selected; ?>><?php echo esc_html(get_the_title($car->ID) . ' (' . $seats . ' chỗ' . ($plate ? ', ' . $plate : '') . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
					</p>
				</div>

                <!-- Removed customer info for trips -->
			</div>
			<?php
		},
		'tgs_trip',
		'normal',
		'high'
	);

	// Booking cost box removed (no pricing in admin)

	// Extra postbox: Xe (chọn nhiều)
	add_meta_box(
		'tgs_booking_cars',
		__('Xe (chọn nhiều)', 'tgs-trips'),
		function ($post) {
			$car_ids = get_post_meta($post->ID, 'tgs_car_ids', true);
			if (!is_array($car_ids)) { $car_ids = array_filter([(int) get_post_meta($post->ID, 'tgs_car_id', true)]); }
			$available_cars = get_posts([
				'post_type' => 'tgs_car',
				'numberposts' => -1,
				'post_status' => 'publish',
				'orderby' => 'title',
				'order' => 'ASC',
			]);
			?>
			<p>
				<label for="tgs_car_ids"><strong><?php echo esc_html(__('Xe được gán (chọn nhiều)', 'tgs-trips')); ?></strong></label><br/>
				<select id="tgs_car_ids" class="tgs-select2" name="tgs_car_ids[]" multiple size="6" style="min-width:280px;">
					<?php foreach ($available_cars as $car) : $selected = in_array($car->ID, $car_ids, true) ? 'selected' : ''; ?>
						<option value="<?php echo esc_attr($car->ID); ?>" <?php echo $selected; ?>><?php echo esc_html($car->post_title); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<?php
		},
		'tgs_booking',
		'normal',
		'default'
	);

	// Extra postbox: Thông tin khách
	add_meta_box(
		'tgs_booking_customer',
		__('Thông tin khách', 'tgs-trips'),
		function ($post) {
			$customer_name = get_post_meta($post->ID, 'tgs_customer_name', true);
			$customer_phone = get_post_meta($post->ID, 'tgs_customer_phone', true);
			$customer_email = get_post_meta($post->ID, 'tgs_customer_email', true);
			$customer_address = get_post_meta($post->ID, 'tgs_customer_address', true);
			?>
			<p><input type="text" name="tgs_customer_name" value="<?php echo esc_attr($customer_name); ?>" class="regular-text" placeholder="<?php echo esc_attr(__('Họ tên', 'tgs-trips')); ?>" /></p>
			<p><input type="text" name="tgs_customer_phone" value="<?php echo esc_attr($customer_phone); ?>" class="regular-text" placeholder="<?php echo esc_attr(__('Số điện thoại', 'tgs-trips')); ?>" /></p>
			<p><input type="email" name="tgs_customer_email" value="<?php echo esc_attr($customer_email); ?>" class="regular-text" placeholder="<?php echo esc_attr(__('Email', 'tgs-trips')); ?>" /></p>
			<p><input type="text" name="tgs_customer_address" value="<?php echo esc_attr($customer_address); ?>" class="regular-text" placeholder="<?php echo esc_attr(__('Địa chỉ cụ thể', 'tgs-trips')); ?>" /></p>
			<?php
		},
		'tgs_booking',
		'normal',
		'default'
	);

	// Extra postbox: Trạng thái & Thanh toán
	add_meta_box(
		'tgs_booking_payment',
		__('Trạng thái & Thanh toán', 'tgs-trips'),
		function ($post) {
			$contact_status = get_post_meta($post->ID, 'tgs_booking_contact_status', true);
			$payment_status = get_post_meta($post->ID, 'tgs_payment_status', true);
			$payment_method = get_post_meta($post->ID, 'tgs_payment_method', true);
			$proof_id = (int) get_post_meta($post->ID, 'tgs_payment_proof_id', true);
			$proof_url = $proof_id ? wp_get_attachment_url($proof_id) : '';
			?>
			<p>
				<label for="tgs_booking_contact_status"><strong><?php echo esc_html(__('Trạng thái liên hệ', 'tgs-trips')); ?></strong></label><br/>
				<select id="tgs_booking_contact_status" name="tgs_booking_contact_status">
					<?php $opts = [ '' => __('Chưa liên hệ', 'tgs-trips'), 'contacted' => __('Đã liên hệ', 'tgs-trips'), 'canceled' => __('Đã huỷ chuyến', 'tgs-trips') ]; foreach ($opts as $val => $label) : $sel = (string)$contact_status === (string)$val ? 'selected' : ''; ?>
						<option value="<?php echo esc_attr($val); ?>" <?php echo $sel; ?>><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="tgs_payment_status"><strong><?php echo esc_html(__('Tình trạng thanh toán', 'tgs-trips')); ?></strong></label><br/>
				<select id="tgs_payment_status" name="tgs_payment_status">
					<?php $payOpts = [ '' => __('Chưa thanh toán', 'tgs-trips'), 'paid' => __('Đã thanh toán', 'tgs-trips') ]; foreach ($payOpts as $val => $label) : $sel = (string)$payment_status === (string)$val ? 'selected' : ''; ?>
						<option value="<?php echo esc_attr($val); ?>" <?php echo $sel; ?>><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="tgs_payment_method"><strong><?php echo esc_html(__('Hình thức thanh toán', 'tgs-trips')); ?></strong></label><br/>
				<select id="tgs_payment_method" name="tgs_payment_method">
					<?php $methodOpts = [ 'cash' => __('Tiền mặt', 'tgs-trips'), 'bank' => __('Chuyển khoản', 'tgs-trips') ]; foreach ($methodOpts as $val => $label) : $sel = (string)$payment_method === (string)$val ? 'selected' : ''; ?>
						<option value="<?php echo esc_attr($val); ?>" <?php echo $sel; ?>><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label><strong><?php echo esc_html(__('Ảnh xác nhận thanh toán', 'tgs-trips')); ?></strong></label><br/>
				<input type="hidden" id="tgs_payment_proof_id" name="tgs_payment_proof_id" value="<?php echo esc_attr($proof_id); ?>" />
				<img id="tgs_payment_proof_preview" src="<?php echo esc_url($proof_url); ?>" style="max-width:160px; height:auto; display:<?php echo $proof_url ? 'block' : 'none'; ?>; margin-bottom:6px;" />
				<button type="button" class="button" id="tgs_payment_proof_upload"><?php echo esc_html(__('Tải ảnh lên', 'tgs-trips')); ?></button>
				<button type="button" class="button" id="tgs_payment_proof_remove" style="display:<?php echo $proof_url ? 'inline-block' : 'none'; ?>;">&times; <?php echo esc_html(__('Xoá', 'tgs-trips')); ?></button>
			</p>
			<?php
		},
		'tgs_booking',
		'normal',
		'default'
	);

	// Booking meta box: Tuyến đường (route only)
	add_meta_box(
		'tgs_booking_meta',
		__('Tuyến đường', 'tgs-trips'),
		function ($post) {
			$pickup = get_post_meta($post->ID, 'tgs_pickup', true);
			$pickup_lat = get_post_meta($post->ID, 'tgs_pickup_lat', true);
			$pickup_lng = get_post_meta($post->ID, 'tgs_pickup_lng', true);
			$pickup_place_id = get_post_meta($post->ID, 'tgs_pickup_place_id', true);
			$dropoff = get_post_meta($post->ID, 'tgs_dropoff', true);
			$dropoff_lat = get_post_meta($post->ID, 'tgs_dropoff_lat', true);
			$dropoff_lng = get_post_meta($post->ID, 'tgs_dropoff_lng', true);
			$dropoff_place_id = get_post_meta($post->ID, 'tgs_dropoff_place_id', true);
			$distance_text = get_post_meta($post->ID, 'tgs_distance_text', true);
			$distance_value = get_post_meta($post->ID, 'tgs_distance_value', true);
			$duration_text = get_post_meta($post->ID, 'tgs_duration_text', true);
			$duration_value = get_post_meta($post->ID, 'tgs_duration_value', true);
			wp_nonce_field('tgs_trip_meta_nonce', 'tgs_trip_meta_nonce_field');
			$car_ids = get_post_meta($post->ID, 'tgs_car_ids', true);
			if (!is_array($car_ids)) { $car_ids = array_filter([(int) get_post_meta($post->ID, 'tgs_car_id', true)]); }
			$customer_name = get_post_meta($post->ID, 'tgs_customer_name', true);
			$customer_phone = get_post_meta($post->ID, 'tgs_customer_phone', true);
			$customer_email = get_post_meta($post->ID, 'tgs_customer_email', true);
			$customer_address = get_post_meta($post->ID, 'tgs_customer_address', true);
            $available_cars = get_posts([
				'post_type' => 'tgs_car',
				'numberposts' => -1,
				'post_status' => 'publish',
				'orderby' => 'title',
				'order' => 'ASC',
			]);
			?>
			<div class="tgs-trip-fields" style="display:grid; gap:12px;">
				<div style="border:1px solid #e2e2e2; padding:12px; border-radius:4px;">
					<h4 style="margin:0 0 8px;"><?php echo esc_html(__('Tuyến đường', 'tgs-trips')); ?></h4>
					<p>
						<label for="tgs_pickup"><strong><?php echo esc_html(__('Điểm đón', 'tgs-trips')); ?></strong></label><br/>
						<input type="text" id="tgs_pickup" name="tgs_pickup" value="<?php echo esc_attr($pickup); ?>" class="regular-text" placeholder="<?php echo esc_attr(__('Nhập điểm đón...', 'tgs-trips')); ?>" />
						<input type="hidden" id="tgs_pickup_lat" name="tgs_pickup_lat" value="<?php echo esc_attr($pickup_lat); ?>" />
						<input type="hidden" id="tgs_pickup_lng" name="tgs_pickup_lng" value="<?php echo esc_attr($pickup_lng); ?>" />
						<input type="hidden" id="tgs_pickup_place_id" name="tgs_pickup_place_id" value="<?php echo esc_attr($pickup_place_id); ?>" />
					</p>
					<p>
						<label for="tgs_dropoff"><strong><?php echo esc_html(__('Điểm trả', 'tgs-trips')); ?></strong></label><br/>
						<input type="text" id="tgs_dropoff" name="tgs_dropoff" value="<?php echo esc_attr($dropoff); ?>" class="regular-text" placeholder="<?php echo esc_attr(__('Nhập điểm trả...', 'tgs-trips')); ?>" />
						<input type="hidden" id="tgs_dropoff_lat" name="tgs_dropoff_lat" value="<?php echo esc_attr($dropoff_lat); ?>" />
						<input type="hidden" id="tgs_dropoff_lng" name="tgs_dropoff_lng" value="<?php echo esc_attr($dropoff_lng); ?>" />
						<input type="hidden" id="tgs_dropoff_place_id" name="tgs_dropoff_place_id" value="<?php echo esc_attr($dropoff_place_id); ?>" />
					</p>
					<p>
						<button type="button" class="button" id="tgs_compute_distance"><?php echo esc_html(__('Tính khoảng cách', 'tgs-trips')); ?></button>
					</p>
					<p>
						<label><strong><?php echo esc_html(__('Khoảng cách', 'tgs-trips')); ?></strong></label><br/>
						<input type="text" id="tgs_distance_text" name="tgs_distance_text" value="<?php echo esc_attr($distance_text); ?>" class="regular-text" placeholder="0 km" />
						<input type="hidden" id="tgs_distance_value" name="tgs_distance_value" value="<?php echo esc_attr($distance_value); ?>" />
					</p>
					<p>
						<label><strong><?php echo esc_html(__('Thời gian dự kiến', 'tgs-trips')); ?></strong></label><br/>
						<input type="text" id="tgs_duration_text" name="tgs_duration_text" value="<?php echo esc_attr($duration_text); ?>" class="regular-text" placeholder="0 min" />
						<input type="hidden" id="tgs_duration_value" name="tgs_duration_value" value="<?php echo esc_attr($duration_value); ?>" />
					</p>
					<p class="description">
						<?php echo esc_html(__('Sử dụng Google Places Autocomplete để chọn địa điểm.', 'tgs-trips')); ?>
					</p>
				</div>
			</div>
			<?php
		},
		'tgs_booking',
		'normal',
		'high'
	);

	// Car meta
	add_meta_box(
		'tgs_car_meta',
		__('Thông tin xe', 'tgs-trips'),
		function ($post) {
			$plate = get_post_meta($post->ID, 'tgs_car_plate', true);
			$seats = get_post_meta($post->ID, 'tgs_car_seats', true);
			$available = get_post_meta($post->ID, 'tgs_car_available', true);
			wp_nonce_field('tgs_car_meta_nonce', 'tgs_car_meta_nonce_field');
			?>
			<p>
				<label><strong><?php echo esc_html(__('Biển số', 'tgs-trips')); ?></strong></label><br/>
				<input type="text" name="tgs_car_plate" value="<?php echo esc_attr($plate); ?>" class="regular-text" placeholder="51A-123.45" />
			</p>
			<p>
				<label><strong><?php echo esc_html(__('Số chỗ', 'tgs-trips')); ?></strong></label><br/>
				<input type="number" name="tgs_car_seats" value="<?php echo esc_attr($seats ?: 4); ?>" min="1" />
			</p>
			<p>
				<label>
					<input type="checkbox" name="tgs_car_available" value="1" <?php checked($available, '1'); ?> />
					<?php echo esc_html(__('Sẵn sàng (trống)', 'tgs-trips')); ?>
				</label>
			</p>
			<?php
		},
		'tgs_car',
		'normal',
		'default'
	);
});

add_action('save_post_tgs_trip', function ($post_id) {
	if (!isset($_POST['tgs_trip_meta_nonce_field']) || !wp_verify_nonce($_POST['tgs_trip_meta_nonce_field'], 'tgs_trip_meta_nonce')) {
		return;
	}
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}
	if (!current_user_can('edit_post', $post_id)) {
		return;
	}
	$fields = [
		'tgs_pickup',
		'tgs_pickup_lat',
		'tgs_pickup_lng',
		'tgs_pickup_place_id',
		'tgs_dropoff',
		'tgs_dropoff_lat',
		'tgs_dropoff_lng',
		'tgs_dropoff_place_id',
		'tgs_distance_text',
		'tgs_distance_value',
		'tgs_duration_text',
		'tgs_duration_value',
		'tgs_km',
		'tgs_price',
		'tgs_customer_name',
		'tgs_customer_phone',
		'tgs_customer_email',
		'tgs_customer_address',
	];
	foreach ($fields as $field) {
		if (isset($_POST[$field])) {
			$value = is_string($_POST[$field]) ? wp_kses_post(wp_unslash($_POST[$field])) : '';
			update_post_meta($post_id, $field, $value);
		}
	}
	// Save multiple cars
	if (isset($_POST['tgs_car_ids']) && is_array($_POST['tgs_car_ids'])) {
		$ids = array_map('absint', (array) $_POST['tgs_car_ids']);
		$ids = array_values(array_filter($ids));
		update_post_meta($post_id, 'tgs_car_ids', $ids);
	}
	// Save selected car
	if (isset($_POST['tgs_selected_car_id'])) {
		update_post_meta($post_id, 'tgs_selected_car_id', absint($_POST['tgs_selected_car_id']));
	}
	// Auto compute km & price from distance
	if ($distanceValue = get_post_meta($post_id, 'tgs_distance_value', true)) {
		$computed = tgs_compute_km_and_price($distanceValue);
		update_post_meta($post_id, 'tgs_km', $computed['km']);
		update_post_meta($post_id, 'tgs_price', $computed['price']);
		// If assigned car available, compute base fee and total as reference
		$ids = (array) get_post_meta($post_id, 'tgs_car_ids', true);
		$carId = is_array($ids) && !empty($ids) ? (int) $ids[0] : 0;
		$selectedId = (int) get_post_meta($post_id, 'tgs_selected_car_id', true);
		if ($selectedId) { $carId = $selectedId; }
		// pricing removed
	}
});

add_action('save_post_tgs_car', function ($post_id) {
	if (!isset($_POST['tgs_car_meta_nonce_field']) || !wp_verify_nonce($_POST['tgs_car_meta_nonce_field'], 'tgs_car_meta_nonce')) {
		return;
	}
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}
	if (!current_user_can('edit_post', $post_id)) {
		return;
	}
    $plate = isset($_POST['tgs_car_plate']) ? sanitize_text_field(wp_unslash($_POST['tgs_car_plate'])) : '';
    $seats = isset($_POST['tgs_car_seats']) ? absint($_POST['tgs_car_seats']) : 4;
    $available = isset($_POST['tgs_car_available']) ? '1' : '0';
	update_post_meta($post_id, 'tgs_car_plate', $plate);
	update_post_meta($post_id, 'tgs_car_seats', $seats);
	update_post_meta($post_id, 'tgs_car_available', $available);
    // remove base fee handling
});

// Save booking
add_action('save_post_tgs_booking', function ($post_id) {
	if (!isset($_POST['tgs_trip_meta_nonce_field']) || !wp_verify_nonce($_POST['tgs_trip_meta_nonce_field'], 'tgs_trip_meta_nonce')) {
		return;
	}
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}
	if (!current_user_can('edit_post', $post_id)) {
		return;
	}
    $fields = [
		'tgs_pickup',
		'tgs_pickup_lat',
		'tgs_pickup_lng',
		'tgs_pickup_place_id',
		'tgs_dropoff',
		'tgs_dropoff_lat',
		'tgs_dropoff_lng',
		'tgs_dropoff_place_id',
        'tgs_distance_text',
        'tgs_distance_value',
        'tgs_duration_text',
        'tgs_duration_value',
		'tgs_customer_name',
		'tgs_customer_phone',
		'tgs_customer_email',
		'tgs_customer_address',
		'tgs_booking_contact_status',
		'tgs_payment_status',
		'tgs_payment_method',
		'tgs_payment_proof_id',
	];
	foreach ($fields as $field) {
		if (isset($_POST[$field])) {
			$value = is_string($_POST[$field]) ? wp_kses_post(wp_unslash($_POST[$field])) : '';
			update_post_meta($post_id, $field, $value);
		}
	}
	if (isset($_POST['tgs_car_ids']) && is_array($_POST['tgs_car_ids'])) {
		$ids = array_map('absint', (array) $_POST['tgs_car_ids']);
		$ids = array_values(array_filter($ids));
		update_post_meta($post_id, 'tgs_car_ids', $ids);
	}
	if (isset($_POST['tgs_selected_car_id'])) {
		update_post_meta($post_id, 'tgs_selected_car_id', absint($_POST['tgs_selected_car_id']));
	}
	if ($distanceValue = get_post_meta($post_id, 'tgs_distance_value', true)) {
		$computed = tgs_compute_km_and_price($distanceValue);
		update_post_meta($post_id, 'tgs_km', $computed['km']);
		update_post_meta($post_id, 'tgs_price', $computed['price']);
		$ids = (array) get_post_meta($post_id, 'tgs_car_ids', true);
		$carId = is_array($ids) && !empty($ids) ? (int) $ids[0] : 0;
		$selectedId = (int) get_post_meta($post_id, 'tgs_selected_car_id', true);
		if ($selectedId) { $carId = $selectedId; }
		// pricing removed
	}
});

// When booking is marked as success, reduce available seats by 1 on each assigned car
add_action('transition_post_status', function ($new_status, $old_status, $post) {
    if ($post->post_type !== 'tgs_booking') {
        return;
    }
    if ($old_status === 'tgs_success' || $new_status !== 'tgs_success') {
        return;
    }
    $car_ids = get_post_meta($post->ID, 'tgs_car_ids', true);
    if (!is_array($car_ids)) {
        $car_ids = [];
    }
    foreach ($car_ids as $car_id) {
        $car_id = (int) $car_id;
        if (!$car_id) { continue; }
        $seats = (int) get_post_meta($car_id, 'tgs_car_seats', true);
        if ($seats > 0) {
            $new_seats = max(0, $seats - 1);
            update_post_meta($car_id, 'tgs_car_seats', $new_seats);
            if ($new_seats === 0) {
                update_post_meta($car_id, 'tgs_car_available', '0');
            }
        }
    }
}, 10, 3);

add_action('admin_menu', function () {
	add_options_page(
		__('Cài đặt Google Maps', 'tgs-trips'),
		__('Google Maps', 'tgs-trips'),
		'manage_options',
		'tgs-trips-settings',
		function () {
			?>
			<div class="wrap">
				<h1><?php echo esc_html(__('Cài đặt Google Maps', 'tgs-trips')); ?></h1>
				<form method="post" action="options.php">
					<?php
					settings_fields('tgs_trips_options');
					do_settings_sections('tgs-trips-settings');
					submit_button(__('Lưu thay đổi', 'tgs-trips'));
					?>
				</form>
			</div>
			<?php
		}
	);
});

add_action('admin_init', function () {
	register_setting('tgs_trips_options', 'tgs_google_maps_api_key', [
		'type' => 'string',
		'sanitize_callback' => function ($value) {
			return sanitize_text_field($value);
		},
		'default' => '',
	]);

	add_settings_section(
		'tgs_trips_api_section',
		__('Thiết lập API', 'tgs-trips'),
		function () {
			echo '<p>' . esc_html(__('Nhập Google Maps API Key để kích hoạt Autocomplete.', 'tgs-trips')) . '</p>';
		},
		'tgs-trips-settings'
	);

	add_settings_field(
		'tgs_google_maps_api_key',
		__('Google Maps API Key', 'tgs-trips'),
		function () {
			$val = get_option('tgs_google_maps_api_key', '');
			echo '<input type="text" name="tgs_google_maps_api_key" value="' . esc_attr($val) . '" class="regular-text" placeholder="AIza..." />';
		},
		'tgs-trips-settings',
		'tgs_trips_api_section'
	);

	// Price per km setting
	register_setting('tgs_trips_options', 'tgs_price_per_km', [
		'type' => 'integer',
		'sanitize_callback' => function ($value) {
			$value = (int) $value;
			return $value > 0 ? $value : 3000;
		},
		'default' => 3000,
	]);

	add_settings_field(
		'tgs_price_per_km',
		__('Giá theo km (VND)', 'tgs-trips'),
		function () {
			$val = (int) get_option('tgs_price_per_km', 3000);
			echo '<input type="number" min="0" name="tgs_price_per_km" value="' . esc_attr($val) . '" class="small-text" />';
		},
		'tgs-trips-settings',
		'tgs_trips_api_section'
	);

	// Pricing mode: car base fee or global fixed surcharge
	register_setting('tgs_trips_options', 'tgs_pricing_mode', [
		'type' => 'string',
		'sanitize_callback' => function ($value) {
			$val = in_array($value, ['car_base', 'global_fixed'], true) ? $value : 'car_base';
			return $val;
		},
		'default' => 'car_base',
	]);

	add_settings_field(
		'tgs_pricing_mode',
		__('Cách tính phụ phí', 'tgs-trips'),
		function () {
			$mode = (string) get_option('tgs_pricing_mode', 'car_base');
			echo '<select name="tgs_pricing_mode">'
				. '<option value="car_base"' . selected($mode, 'car_base', false) . '>' . esc_html(__('Theo phí xe (theo từng xe)', 'tgs-trips')) . '</option>'
				. '<option value="global_fixed"' . selected($mode, 'global_fixed', false) . '>' . esc_html(__('Phụ phí cố định (áp dụng mọi xe)', 'tgs-trips')) . '</option>'
				. '</select>';
		},
		'tgs-trips-settings',
		'tgs_trips_api_section'
	);

	// Global fixed surcharge
	register_setting('tgs_trips_options', 'tgs_fixed_fee', [
		'type' => 'integer',
		'sanitize_callback' => function ($value) { $v = (int) $value; return $v >= 0 ? $v : 0; },
		'default' => 0,
	]);

	add_settings_field(
		'tgs_fixed_fee',
		__('Phụ phí cố định (VND)', 'tgs-trips'),
		function () {
			$val = (int) get_option('tgs_fixed_fee', 0);
			echo '<input type="number" min="0" name="tgs_fixed_fee" value="' . esc_attr($val) . '" class="small-text" />';
		},
		'tgs-trips-settings',
		'tgs_trips_api_section'
	);

	// Surcharge application mode
	register_setting('tgs_trips_options', 'tgs_surcharge_mode', [
		'type' => 'string',
		'sanitize_callback' => function ($value) {
			return in_array($value, ['per_booking', 'per_passenger'], true) ? $value : 'per_booking';
		},
		'default' => 'per_booking',
	]);

	add_settings_field(
		'tgs_surcharge_mode',
		__('Áp dụng phụ phí', 'tgs-trips'),
		function () {
			$mode = (string) get_option('tgs_surcharge_mode', 'per_booking');
			echo '<select name="tgs_surcharge_mode">'
				. '<option value="per_booking"' . selected($mode, 'per_booking', false) . '>' . esc_html(__('Theo chuyến (một lần)', 'tgs-trips')) . '</option>'
				. '<option value="per_passenger"' . selected($mode, 'per_passenger', false) . '>' . esc_html(__('Theo người (mỗi ghế)', 'tgs-trips')) . '</option>'
				. '</select>';
		},
		'tgs-trips-settings',
		'tgs_trips_api_section'
	);

	// Email settings section
	add_settings_section(
		'tgs_trips_email_section',
		__('Thiết lập Email', 'tgs-trips'),
		function () {
			echo '<p>' . esc_html(__('Tuỳ chỉnh banner trong email thông báo đặt xe.', 'tgs-trips')) . '</p>';
		},
		'tgs-trips-settings'
	);

	// Email banner setting
	register_setting('tgs_trips_options', 'tgs_email_banner_url', [
		'type' => 'string',
		'sanitize_callback' => function ($value) { return esc_url_raw($value); },
		'default' => TGS_TRIPS_URL . 'assets/images/unnamed.png',
	]);

	add_settings_field(
		'tgs_email_banner_url',
		__('Ảnh banner email (URL)', 'tgs-trips'),
		function () {
			$val = (string) get_option('tgs_email_banner_url', TGS_TRIPS_URL . 'assets/images/unnamed.png');
			echo '<input type="url" name="tgs_email_banner_url" value="' . esc_attr($val) . '" class="regular-text" placeholder="https://..." />';
		},
		'tgs-trips-settings',
		'tgs_trips_email_section'
	);
});

// Admin list table: add contact status column with badge for Bookings
add_filter('manage_tgs_booking_posts_columns', function ($columns) {
	// Insert after title
	$new = [];
	foreach ($columns as $key => $label) {
		$new[$key] = $label;
		if ($key === 'title') {
			$new['tgs_contact_status'] = __('Trạng thái liên hệ', 'tgs-trips');
		}
	}
	if (!isset($new['tgs_contact_status'])) {
		$new['tgs_contact_status'] = __('Trạng thái liên hệ', 'tgs-trips');
	}
	return $new;
});

add_action('manage_tgs_booking_posts_custom_column', function ($column, $post_id) {
	if ($column !== 'tgs_contact_status') {
		return;
	}
	$status = (string) get_post_meta($post_id, 'tgs_booking_contact_status', true);
	$map = [
		'' => ['label' => __('Chưa liên hệ', 'tgs-trips'), 'class' => 'tgs-badge tgs-badge-gray'],
		'contacted' => ['label' => __('Đã liên hệ', 'tgs-trips'), 'class' => 'tgs-badge tgs-badge-blue'],
		'canceled' => ['label' => __('Đã huỷ chuyến', 'tgs-trips'), 'class' => 'tgs-badge tgs-badge-red'],
	];
	$conf = isset($map[$status]) ? $map[$status] : $map[''];
	echo '<span class="' . esc_attr($conf['class']) . '">' . esc_html($conf['label']) . '</span>';
}, 10, 2);

add_action('admin_head', function(){
	echo '<style>
	.tgs-badge{display:inline-block;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:600;line-height:1;}
	.tgs-badge-gray{background:#eef2f7;color:#374151;border:1px solid #e5e7eb;}
	.tgs-badge-blue{background:#e0f2fe;color:#075985;border:1px solid #bae6fd;}
	.tgs-badge-red{background:#fee2e2;color:#991b1b;border:1px solid #fecaca;}
	</style>';
});

add_action('admin_enqueue_scripts', function ($hook) {
	$screen = get_current_screen();
	$is_trip_screen = $screen && ($screen->post_type === 'tgs_trip' || $screen->post_type === 'tgs_booking');
	$is_settings = $hook === 'settings_page_tgs-trips-settings';
	if (!$is_trip_screen && !$is_settings) {
		return;
	}
	// Ensure media uploader (wp.media) is available on Trip/Booking screens
	if ($is_trip_screen) {
		wp_enqueue_media();
	}
	$key = trim((string) get_option('tgs_google_maps_api_key', ''));
	$maps_handle = 'tgs-google-maps';
	$deps = ['jquery'];
	// Select2 assets
	wp_enqueue_style('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css', [], null);
	wp_enqueue_script('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', ['jquery'], null, true);
	$deps[] = 'select2';
	if (!empty($key)) {
		wp_register_script($maps_handle, 'https://maps.googleapis.com/maps/api/js?key=' . rawurlencode($key) . '&libraries=places', [], null, true);
		wp_enqueue_script($maps_handle);
		$deps[] = $maps_handle;
	}
	wp_enqueue_script('tgs-trips-admin', TGS_TRIPS_URL . 'assets/js/admin.js', $deps, TGS_TRIPS_VERSION, true);
	wp_localize_script('tgs-trips-admin', 'tgsTrips', [
		'apiKey' => $key,
		'ajaxUrl' => admin_url('admin-ajax.php'),
		'nonce' => wp_create_nonce('tgs_trips_nonce'),
		'pricePerKm' => (int) get_option('tgs_price_per_km', 3000),
		'i18n' => [
			'noApiKey' => __('Chưa cấu hình API Key. Vào Cài đặt > Google Maps để nhập.', 'tgs-trips'),
			'computeError' => __('Không tính được khoảng cách. Vui lòng kiểm tra địa điểm.', 'tgs-trips'),
		],
	]);
});

// Admin menu badge for new bookings (pending)
add_filter('add_menu_classes', function ($menu) {
    try {
        $counts = wp_count_posts('tgs_booking');
        $pending = (int) (isset($counts->pending) ? $counts->pending : 0);
        if ($pending <= 0) {
            return $menu;
        }
        foreach ($menu as $index => $item) {
            if (!empty($item[2]) && $item[2] === 'edit.php?post_type=tgs_booking') {
                $bubble = ' <span class="update-plugins count-' . $pending . '"><span class="plugin-count">' . number_format_i18n($pending) . '</span></span>';
                $menu[$index][0] .= $bubble;
                break;
            }
        }
    } catch (Exception $e) {
        // noop
    }
    return $menu;
});

add_shortcode('tgs_car_search', function ($atts) {
	$key = trim((string) get_option('tgs_google_maps_api_key', ''));
	$maps_handle = 'tgs-google-maps-frontend';
	$deps = ['jquery'];
	if (!empty($key)) {
		wp_register_script($maps_handle, 'https://maps.googleapis.com/maps/api/js?key=' . rawurlencode($key) . '&libraries=places', [], null, true);
		wp_enqueue_script($maps_handle);
		$deps[] = $maps_handle;
	}
    // SweetAlert2 for success popup
    wp_enqueue_script('sweetalert2', 'https://cdn.jsdelivr.net/npm/sweetalert2@11', [], null, true);
    // Font Awesome 6 for icons (stepper check)
    wp_enqueue_style('tgs-trips-fa6', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', [], '6.5.1');
    wp_enqueue_style('tgs-trips-frontend', TGS_TRIPS_URL . 'assets/css/frontend.css', [], TGS_TRIPS_VERSION);
    wp_enqueue_script('tgs-trips-frontend', TGS_TRIPS_URL . 'assets/js/search-booking.js', array_merge($deps, ['sweetalert2']), TGS_TRIPS_VERSION, true);
    wp_localize_script('tgs-trips-frontend', 'tgsTrips', [
		'apiKey' => $key,
		'ajaxUrl' => admin_url('admin-ajax.php'),
		'nonce' => wp_create_nonce('tgs_trips_nonce'),
        'pricePerKm' => (int) get_option('tgs_price_per_km', 3000),
		'i18n' => [
			'searching' => __('Đang tìm xe trống...', 'tgs-trips'),
			'noCars' => __('Không có xe phù hợp.', 'tgs-trips'),
			'chooseCar' => __('Chọn xe', 'tgs-trips'),
			'bookCar' => __('Đặt xe', 'tgs-trips'),
			'customerInfo' => __('Thông tin khách đặt', 'tgs-trips'),
			'name' => __('Họ tên', 'tgs-trips'),
			'phone' => __('Số điện thoại', 'tgs-trips'),
			'email' => __('Email', 'tgs-trips'),
			'address' => __('Địa chỉ cụ thể', 'tgs-trips'),
			'submit' => __('Xác nhận đặt', 'tgs-trips'),
			'submitSuccess' => __('Đặt xe thành công. Chúng tôi sẽ liên hệ sớm.', 'tgs-trips'),
			'submitError' => __('Có lỗi xảy ra. Vui lòng thử lại.', 'tgs-trips'),
            'invalidPlace' => __('Vui lòng chọn điểm đón/trả từ gợi ý của Google (trong Việt Nam).', 'tgs-trips'),
            'price' => __('Giá', 'tgs-trips'),
            'kmPrice' => __('Giá theo km', 'tgs-trips'),
            'baseFee' => __('Phí xe', 'tgs-trips'),
            'total' => __('Tổng', 'tgs-trips'),
            'confirmTitle' => __('Xác nhận đặt chuyến?', 'tgs-trips'),
            'confirmText' => __('Bạn có chắc muốn xác nhận đặt chuyến cho xe đã chọn?', 'tgs-trips'),
            'confirm' => __('Xác nhận', 'tgs-trips'),
            'cancel' => __('Hủy', 'tgs-trips'),
			'invalidEmail' => __('Vui lòng nhập email hợp lệ.', 'tgs-trips'),
			'invalidPhone' => __('Vui lòng nhập số điện thoại hợp lệ.', 'tgs-trips'),
			'requiredPhone' => __('Số điện thoại là bắt buộc.', 'tgs-trips'),
		],
	]);

	ob_start();
	?>
	<div class="tgs-car-search">
		<div class="tgs-stepper">
			<div class="tgs-step tgs-step-active"><span class="tgs-step-index">1</span><span class="tgs-step-label"><?php echo esc_html(__('Xem giá', 'tgs-trips')); ?></span></div>
			<div class="tgs-step"><span class="tgs-step-index">2</span><span class="tgs-step-label"><?php echo esc_html(__('Nhập thông tin', 'tgs-trips')); ?></span></div>
			<div class="tgs-step"><span class="tgs-step-index">3</span><span class="tgs-step-label"><?php echo esc_html(__('Xác nhận', 'tgs-trips')); ?></span></div>
		</div>
		<form id="tgs_car_search_form" class="tgs-form">
			<div class="tgs-step1">
			<div class="tgs-grid">
				<div class="tgs-locations-grid">
					<div class="tgs-field">
						<label for="tgs_search_pickup" class="tgs-label"><?php echo esc_html(__('Điểm đón', 'tgs-trips')); ?> <span class="tgs-required">*</span></label>
						<input type="text" class="tgs-input tgs-input-lg tgs-location-input" id="tgs_search_pickup" name="pickup" placeholder="<?php echo esc_attr(__('Nhập điểm đón...', 'tgs-trips')); ?>" required />
						<input type="hidden" id="tgs_search_pickup_lat" name="pickup_lat" />
						<input type="hidden" id="tgs_search_pickup_lng" name="pickup_lng" />
						<input type="hidden" id="tgs_search_pickup_place_id" name="pickup_place_id" />
					</div>
					<div class="tgs-swap-col">
						<button type="button" class="tgs-btn tgs-swap-btn" id="tgs_swap_points" title="<?php echo esc_attr(__('Đổi điểm đón/trả', 'tgs-trips')); ?>" aria-label="<?php echo esc_attr(__('Đổi điểm đón/trả', 'tgs-trips')); ?>">⇄</button>
					</div>
					<div class="tgs-field">
						<label for="tgs_search_dropoff" class="tgs-label"><?php echo esc_html(__('Điểm trả', 'tgs-trips')); ?> <span class="tgs-required">*</span></label>
						<input type="text" class="tgs-input tgs-input-lg tgs-location-input" id="tgs_search_dropoff" name="dropoff" placeholder="<?php echo esc_attr(__('Nhập điểm trả...', 'tgs-trips')); ?>" required />
						<input type="hidden" id="tgs_search_dropoff_lat" name="dropoff_lat" />
						<input type="hidden" id="tgs_search_dropoff_lng" name="dropoff_lng" />
						<input type="hidden" id="tgs_search_dropoff_place_id" name="dropoff_place_id" />
					</div>
				</div>
				<div class="tgs-field">
					<label for="tgs_search_date" class="tgs-label"><?php echo esc_html(__('Ngày', 'tgs-trips')); ?> <span class="tgs-required">*</span></label>
					<input type="date" class="tgs-input" id="tgs_search_date" name="pickup_time_date" required />
				</div>
				<div class="tgs-field">
					<label for="tgs_search_time" class="tgs-label"><?php echo esc_html(__('Giờ', 'tgs-trips')); ?> <span class="tgs-required">*</span></label>
					<select class="tgs-input" id="tgs_search_time" name="pickup_time_time" required></select>
				</div>
				<!-- passengers moved to Step 2; keep hidden with default for searching -->
			</div>
            <input type="hidden" id="tgs_search_distance_text" name="distance_text" />
            <input type="hidden" id="tgs_search_distance_value" name="distance_value" />
            <input type="hidden" id="tgs_search_duration_text" name="duration_text" />
            <input type="hidden" id="tgs_search_duration_value" name="duration_value" />
			<input type="hidden" id="tgs_search_pickup_time" name="pickup_time" />
            <div class="tgs-actions">
				<button type="submit" id="tgs_search_btn" class="tgs-btn tgs-btn-primary tgs-btn-block" disabled><?php echo esc_html(__('TÌM XE', 'tgs-trips')); ?></button>
				<span class="tgs-form-message" style="display:none"></span>
			</div>
			</div><!-- /.tgs-step1 -->

			<div class="tgs-step2" style="display:none;">
				<h4 class="tgs-section-title"><?php echo esc_html(__('Thông tin khách đặt', 'tgs-trips')); ?></h4>
				<div class="tgs-grid">
					<div class="tgs-field">
						<label class="tgs-label" for="tgs_customer_passengers"><?php echo esc_html(__('Số người', 'tgs-trips')); ?></label>
						<input type="number" min="1" value="1" class="tgs-input" id="tgs_customer_passengers" placeholder="<?php echo esc_attr(__('Số người', 'tgs-trips')); ?>" />
					</div>
					<div class="tgs-field">
						<label class="tgs-label" for="tgs_customer_name"><?php echo esc_html(__('Họ và tên', 'tgs-trips')); ?></label>
						<input type="text" class="tgs-input" id="tgs_customer_name" placeholder="<?php echo esc_attr(__('Họ và tên', 'tgs-trips')); ?>" />
					</div>
					<div class="tgs-field">
						<label class="tgs-label" for="tgs_customer_phone"><?php echo esc_html(__('Số điện thoại', 'tgs-trips')); ?></label>
						<input type="text" class="tgs-input" id="tgs_customer_phone" placeholder="<?php echo esc_attr(__('Số điện thoại', 'tgs-trips')); ?>" />
					</div>
					<div class="tgs-field">
						<label class="tgs-label" for="tgs_customer_email"><?php echo esc_html(__('Email', 'tgs-trips')); ?></label>
						<input type="email" class="tgs-input" id="tgs_customer_email" placeholder="<?php echo esc_attr(__('Email', 'tgs-trips')); ?>" />
					</div>
					<div class="tgs-field" style="grid-column: 1 / -1;">
						<label class="tgs-label" for="tgs_customer_address"><?php echo esc_html(__('Địa chỉ cụ thể', 'tgs-trips')); ?></label>
						<input type="text" class="tgs-input" id="tgs_customer_address" placeholder="<?php echo esc_attr(__('Địa chỉ cụ thể', 'tgs-trips')); ?>" />
					</div>
				</div>
				<div class="tgs-actions">
					<button type="button" class="tgs-btn" id="tgs_back_to_choose"><?php echo esc_html(__('Quay lại', 'tgs-trips')); ?></button>
					<button type="button" class="tgs-btn tgs-btn-primary" id="tgs_confirm_booking"><?php echo esc_html(__('Xác nhận đặt', 'tgs-trips')); ?></button>
				</div>
			</div><!-- /.tgs-step2 -->
        </form>
		<div class="tgs-results-section" style="display:none;">
			<h3 class="tgs-section-title tgs-choose-title"><?php echo esc_html(__('Chọn xe', 'tgs-trips')); ?></h3>
            <div class="tgs-car-results tgs-grid-cards"></div>
            <div class="tgs-actions">
                <button type="button" id="tgs_continue_btn" class="tgs-btn tgs-btn-primary tgs-btn-block" disabled><?php echo esc_html(__('Tiếp tục', 'tgs-trips')); ?></button>
            </div>
        </div>
    </div>
    <?php
	return ob_get_clean();
});

add_action('wp_ajax_tgs_submit_trip', 'tgs_handle_submit_trip');
add_action('wp_ajax_nopriv_tgs_submit_trip', 'tgs_handle_submit_trip');

function tgs_handle_submit_trip() {
	check_ajax_referer('tgs_trips_nonce', 'nonce');
	$pickup = isset($_POST['pickup']) ? sanitize_text_field(wp_unslash($_POST['pickup'])) : '';
	$dropoff = isset($_POST['dropoff']) ? sanitize_text_field(wp_unslash($_POST['dropoff'])) : '';
	$pickup_lat = isset($_POST['pickup_lat']) ? sanitize_text_field(wp_unslash($_POST['pickup_lat'])) : '';
	$pickup_lng = isset($_POST['pickup_lng']) ? sanitize_text_field(wp_unslash($_POST['pickup_lng'])) : '';
	$dropoff_lat = isset($_POST['dropoff_lat']) ? sanitize_text_field(wp_unslash($_POST['dropoff_lat'])) : '';
	$dropoff_lng = isset($_POST['dropoff_lng']) ? sanitize_text_field(wp_unslash($_POST['dropoff_lng'])) : '';
	$distance_text = isset($_POST['distance_text']) ? sanitize_text_field(wp_unslash($_POST['distance_text'])) : '';
	$distance_value = isset($_POST['distance_value']) ? sanitize_text_field(wp_unslash($_POST['distance_value'])) : '';
	$duration_text = isset($_POST['duration_text']) ? sanitize_text_field(wp_unslash($_POST['duration_text'])) : '';
	$duration_value = isset($_POST['duration_value']) ? sanitize_text_field(wp_unslash($_POST['duration_value'])) : '';
	$pickup_time = isset($_POST['pickup_time']) ? sanitize_text_field(wp_unslash($_POST['pickup_time'])) : '';
	$passengers = isset($_POST['passengers']) ? absint($_POST['passengers']) : 1;

	if (empty($pickup) || empty($dropoff)) {
		wp_send_json_error(['message' => __('Thiếu thông tin điểm đón/trả.', 'tgs-trips')], 400);
	}

	$title = sprintf(__('Chuyến đi: %1$s ➜ %2$s', 'tgs-trips'), $pickup, $dropoff);
	$post_id = wp_insert_post([
		'post_type' => 'tgs_trip',
		'post_status' => 'pending',
		'post_title' => $title,
	]);

	if (is_wp_error($post_id) || !$post_id) {
		wp_send_json_error(['message' => __('Không thể lưu chuyến đi.', 'tgs-trips')], 500);
	}

	$meta = [
		'tgs_pickup' => $pickup,
		'tgs_pickup_lat' => $pickup_lat,
		'tgs_pickup_lng' => $pickup_lng,
		'tgs_dropoff' => $dropoff,
		'tgs_dropoff_lat' => $dropoff_lat,
		'tgs_dropoff_lng' => $dropoff_lng,
		'tgs_distance_text' => $distance_text,
		'tgs_distance_value' => $distance_value,
		'tgs_duration_text' => $duration_text,
		'tgs_duration_value' => $duration_value,
		'tgs_pickup_time' => $pickup_time,
		'tgs_passengers' => $passengers,
	];
	$computed = tgs_compute_km_and_price($distance_value);
	$meta['tgs_km'] = $computed['km'];
	$meta['tgs_price'] = $computed['price'];
	foreach ($meta as $key => $val) {
		update_post_meta($post_id, $key, $val);
	}

	wp_send_json_success(['postId' => $post_id]);
}

// Search available cars
add_action('wp_ajax_tgs_search_cars', 'tgs_handle_search_cars');
add_action('wp_ajax_nopriv_tgs_search_cars', 'tgs_handle_search_cars');
function tgs_handle_search_cars() {
	check_ajax_referer('tgs_trips_nonce', 'nonce');
    $passengers = isset($_POST['passengers']) ? absint($_POST['passengers']) : 1;
    $distance_value = isset($_POST['distance_value']) ? (float) $_POST['distance_value'] : 0.0; // meters
    $pickup_place_id = isset($_POST['pickup_place_id']) ? sanitize_text_field(wp_unslash($_POST['pickup_place_id'])) : '';
    $dropoff_place_id = isset($_POST['dropoff_place_id']) ? sanitize_text_field(wp_unslash($_POST['dropoff_place_id'])) : '';
    $pickup_text = isset($_POST['pickup']) ? sanitize_text_field(wp_unslash($_POST['pickup'])) : '';
    $dropoff_text = isset($_POST['dropoff']) ? sanitize_text_field(wp_unslash($_POST['dropoff'])) : '';
    $pickup_lat = isset($_POST['pickup_lat']) ? (float) $_POST['pickup_lat'] : 0.0;
    $pickup_lng = isset($_POST['pickup_lng']) ? (float) $_POST['pickup_lng'] : 0.0;
    $dropoff_lat = isset($_POST['dropoff_lat']) ? (float) $_POST['dropoff_lat'] : 0.0;
    $dropoff_lng = isset($_POST['dropoff_lng']) ? (float) $_POST['dropoff_lng'] : 0.0;

    // Strict validation: must have place_ids and coordinates
    if (empty($pickup_place_id) || empty($dropoff_place_id) || !$pickup_lat || !$pickup_lng || !$dropoff_lat || !$dropoff_lng) {
        wp_send_json_error(['message' => __('Vui lòng chọn điểm đón/trả từ gợi ý của Google trong Việt Nam.', 'tgs-trips')], 400);
    }

    $km_price = 0;
    // Match predefined trip and only show its assigned cars
    $matched_car_ids = [];
    
    // 1. PRIORITY: Try coordinate matching (most reliable)
    if ($pickup_lat && $pickup_lng && $dropoff_lat && $dropoff_lng) {
        $epsilon = 0.01; // ~1km tolerance for matching coordinates
        error_log("TGS Trips: Searching for coordinate match - pickup: ({$pickup_lat}, {$pickup_lng}), dropoff: ({$dropoff_lat}, {$dropoff_lng})");
        
        $trip_coord_query = new WP_Query([
            'post_type' => 'tgs_trip',
            'post_status' => ['publish','pending','draft'],
            'posts_per_page' => -1, // Get all trips for debugging
            'meta_query' => [
                'relation' => 'AND',
                [ 'key' => 'tgs_pickup_lat', 'value' => [ $pickup_lat - $epsilon, $pickup_lat + $epsilon ], 'compare' => 'BETWEEN', 'type' => 'NUMERIC' ],
                [ 'key' => 'tgs_pickup_lng', 'value' => [ $pickup_lng - $epsilon, $pickup_lng + $epsilon ], 'compare' => 'BETWEEN', 'type' => 'NUMERIC' ],
                [ 'key' => 'tgs_dropoff_lat', 'value' => [ $dropoff_lat - $epsilon, $dropoff_lat + $epsilon ], 'compare' => 'BETWEEN', 'type' => 'NUMERIC' ],
                [ 'key' => 'tgs_dropoff_lng', 'value' => [ $dropoff_lng - $epsilon, $dropoff_lng + $epsilon ], 'compare' => 'BETWEEN', 'type' => 'NUMERIC' ],
            ],
        ]);
        
        error_log("TGS Trips: Coordinate query found " . $trip_coord_query->found_posts . " trips");
        
        if ($trip_coord_query->have_posts()) {
            $trip = $trip_coord_query->posts[0];
            $ids = get_post_meta($trip->ID, 'tgs_car_ids', true);
            if (!is_array($ids) || empty($ids)) {
                // backwards compat: single car id legacy
                $legacy_id = (int) get_post_meta($trip->ID, 'tgs_car_id', true);
                $ids = $legacy_id ? [$legacy_id] : [];
            }
            if (is_array($ids) && !empty($ids)) { 
                $matched_car_ids = array_map('absint', $ids);
                error_log("TGS Trips: Found coordinate match for trip ID: {$trip->ID}, car IDs: " . implode(',', $matched_car_ids));
            } else {
                error_log("TGS Trips: Found matching trip ID: {$trip->ID} but no cars assigned");
            }
        }
        
        // Debug: Check all existing trips with coordinates
        $all_trips_query = new WP_Query([
            'post_type' => 'tgs_trip',
            'post_status' => ['publish','pending','draft'],
            'posts_per_page' => -1,
        ]);
        
        error_log("TGS Trips: DEBUG - Total trips in database: " . $all_trips_query->found_posts);
        foreach ($all_trips_query->posts as $debug_trip) {
            $debug_pickup_lat = get_post_meta($debug_trip->ID, 'tgs_pickup_lat', true);
            $debug_pickup_lng = get_post_meta($debug_trip->ID, 'tgs_pickup_lng', true);
            $debug_dropoff_lat = get_post_meta($debug_trip->ID, 'tgs_dropoff_lat', true);
            $debug_dropoff_lng = get_post_meta($debug_trip->ID, 'tgs_dropoff_lng', true);
            $debug_pickup_text = get_post_meta($debug_trip->ID, 'tgs_pickup', true);
            $debug_dropoff_text = get_post_meta($debug_trip->ID, 'tgs_dropoff', true);
            $debug_car_ids = get_post_meta($debug_trip->ID, 'tgs_car_ids', true);
            $debug_car_ids_str = is_array($debug_car_ids) ? implode(',', $debug_car_ids) : 'none';
            error_log("TGS Trips: Trip ID {$debug_trip->ID}: pickup='{$debug_pickup_text}' ({$debug_pickup_lat},{$debug_pickup_lng}), dropoff='{$debug_dropoff_text}' ({$debug_dropoff_lat},{$debug_dropoff_lng}), cars=[{$debug_car_ids_str}]");
        }
    }
    
    // 2. FALLBACK: Try place_id matching if no coordinate match
    if (empty($matched_car_ids) && !empty($pickup_place_id) && !empty($dropoff_place_id)) {
        error_log("TGS Trips: Trying place_id fallback - pickup: {$pickup_place_id}, dropoff: {$dropoff_place_id}");
        
        $trip_place_query = new WP_Query([
            'post_type' => 'tgs_trip',
            'post_status' => ['publish','pending','draft'],
            'posts_per_page' => 1,
            'meta_query' => [
                'relation' => 'AND',
                [ 'key' => 'tgs_pickup_place_id', 'value' => $pickup_place_id, 'compare' => '=' ],
                [ 'key' => 'tgs_dropoff_place_id', 'value' => $dropoff_place_id, 'compare' => '=' ],
            ],
        ]);
        
        if ($trip_place_query->have_posts()) {
            $trip = $trip_place_query->posts[0];
            $ids = get_post_meta($trip->ID, 'tgs_car_ids', true);
            if (!is_array($ids) || empty($ids)) {
                $legacy_id = (int) get_post_meta($trip->ID, 'tgs_car_id', true);
                $ids = $legacy_id ? [$legacy_id] : [];
            }
            if (is_array($ids) && !empty($ids)) { 
                $matched_car_ids = array_map('absint', $ids);
                error_log("TGS Trips: Found place_id match for trip ID: {$trip->ID}, car IDs: " . implode(',', $matched_car_ids));
            }
        }
    }
    
    // 3. FALLBACK: Try text matching if still no matches  
    if (empty($matched_car_ids) && $pickup_text && $dropoff_text) {
        $trip_text = new WP_Query([
            'post_type' => 'tgs_trip',
            'post_status' => ['publish','pending','draft'],
            'posts_per_page' => 1,
            'meta_query' => [
                'relation' => 'AND',
                [ 'key' => 'tgs_pickup', 'value' => $pickup_text, 'compare' => 'LIKE' ],
                [ 'key' => 'tgs_dropoff', 'value' => $dropoff_text, 'compare' => 'LIKE' ],
            ],
        ]);
        if ($trip_text->have_posts()) {
            $trip = $trip_text->posts[0];
            $ids = get_post_meta($trip->ID, 'tgs_car_ids', true);
            if (!is_array($ids) || empty($ids)) {
                $legacy_id = (int) get_post_meta($trip->ID, 'tgs_car_id', true);
                $ids = $legacy_id ? [$legacy_id] : [];
            }
            if (is_array($ids) && !empty($ids)) { 
                $matched_car_ids = array_map('absint', $ids);
                error_log("TGS Trips: Found text match for pickup: {$pickup_text}, dropoff: {$dropoff_text}");
            }
        }
    }
	$args = [
		'post_type' => 'tgs_car',
		'post_status' => 'publish',
		'posts_per_page' => -1,
		'orderby' => 'title',
		'order' => 'ASC',
		'meta_query' => [
			'relation' => 'AND',
			[
				'key' => 'tgs_car_available',
				'value' => '1',
				'compare' => '=',
			],
			[
				'key' => 'tgs_car_seats',
				'value' => $passengers,
				'compare' => '>=',
				'type' => 'NUMERIC',
			],
		],
	];
    if (!empty($matched_car_ids)) {
        $args['post__in'] = $matched_car_ids;
        error_log("TGS Trips: Matched trip with car IDs: " . implode(',', $matched_car_ids));
    } else {
        // No matching trip => return empty result (don't show any cars)
        error_log("TGS Trips: No matching trip found for pickup place_id: {$pickup_place_id}, dropoff place_id: {$dropoff_place_id}, pickup: {$pickup_text} ({$pickup_lat}, {$pickup_lng}) to dropoff: {$dropoff_text} ({$dropoff_lat}, {$dropoff_lng}) - no cars available");
        wp_send_json_success([
            'cars' => [],
            'distance_value' => $distance_value,
            'km' => $distance_value > 0 ? round($distance_value / 1000.0, 1) : 0.0,
            'km_price' => 0,
        ]);
        return;
    }
    $q = new WP_Query($args);
	$cars = [];
	if ($q->have_posts()) {
		foreach ($q->posts as $car) {
			$terms = get_the_terms($car->ID, 'tgs_car_segment');
			$segment = $terms && !is_wp_error($terms) ? $terms[0]->name : '';
            $totals = ['km_price' => 0, 'total' => 0];
			$cars[] = [
				'id' => $car->ID,
				'name' => get_the_title($car->ID),
				'plate' => get_post_meta($car->ID, 'tgs_car_plate', true),
				'seats' => (int) get_post_meta($car->ID, 'tgs_car_seats', true),
				'segment' => $segment,
                'base_fee' => 0,
                'km_price' => (int) $totals['km_price'],
                'total_price' => (int) $totals['total'],
			];
		}
        // sort by total price ascending
        usort($cars, function ($a, $b) {
            return $a['total_price'] <=> $b['total_price'];
        });
	}
    // Calculate distance in km for display
    $distance_km = $distance_value > 0 ? round($distance_value / 1000.0, 1) : 0.0;
    
    wp_send_json_success([
        'cars' => $cars,
        'distance_value' => $distance_value,
        'km' => $distance_km,
        'km_price' => $km_price,
    ]);
}

// Book a car and create trip
add_action('wp_ajax_tgs_book_car', 'tgs_handle_book_car');
add_action('wp_ajax_nopriv_tgs_book_car', 'tgs_handle_book_car');
function tgs_handle_book_car() {
	check_ajax_referer('tgs_trips_nonce', 'nonce');
    $car_id = isset($_POST['car_id']) ? absint($_POST['car_id']) : 0;
	$pickup = isset($_POST['pickup']) ? sanitize_text_field(wp_unslash($_POST['pickup'])) : '';
	$dropoff = isset($_POST['dropoff']) ? sanitize_text_field(wp_unslash($_POST['dropoff'])) : '';
	$pickup_lat = isset($_POST['pickup_lat']) ? sanitize_text_field(wp_unslash($_POST['pickup_lat'])) : '';
	$pickup_lng = isset($_POST['pickup_lng']) ? sanitize_text_field(wp_unslash($_POST['pickup_lng'])) : '';
	$dropoff_lat = isset($_POST['dropoff_lat']) ? sanitize_text_field(wp_unslash($_POST['dropoff_lat'])) : '';
	$dropoff_lng = isset($_POST['dropoff_lng']) ? sanitize_text_field(wp_unslash($_POST['dropoff_lng'])) : '';
	$distance_text = isset($_POST['distance_text']) ? sanitize_text_field(wp_unslash($_POST['distance_text'])) : '';
	$distance_value = isset($_POST['distance_value']) ? sanitize_text_field(wp_unslash($_POST['distance_value'])) : '';
	$duration_text = isset($_POST['duration_text']) ? sanitize_text_field(wp_unslash($_POST['duration_text'])) : '';
	$duration_value = isset($_POST['duration_value']) ? sanitize_text_field(wp_unslash($_POST['duration_value'])) : '';
	$pickup_time = isset($_POST['pickup_time']) ? sanitize_text_field(wp_unslash($_POST['pickup_time'])) : '';
	$passengers = isset($_POST['passengers']) ? absint($_POST['passengers']) : 1;
	$customer_name = isset($_POST['customer_name']) ? sanitize_text_field(wp_unslash($_POST['customer_name'])) : '';
	$customer_phone = isset($_POST['customer_phone']) ? sanitize_text_field(wp_unslash($_POST['customer_phone'])) : '';
	$customer_email = isset($_POST['customer_email']) ? sanitize_email(wp_unslash($_POST['customer_email'])) : '';
	$customer_address = isset($_POST['customer_address']) ? sanitize_text_field(wp_unslash($_POST['customer_address'])) : '';

    // Require valid place IDs previously set by autocomplete
    $pickup_place_id = isset($_POST['pickup_place_id']) ? sanitize_text_field(wp_unslash($_POST['pickup_place_id'])) : '';
    $dropoff_place_id = isset($_POST['dropoff_place_id']) ? sanitize_text_field(wp_unslash($_POST['dropoff_place_id'])) : '';
    if (!$car_id || empty($pickup) || empty($dropoff) || empty($pickup_place_id) || empty($dropoff_place_id)) {
		wp_send_json_error(['message' => __('Thiếu thông tin đặt xe.', 'tgs-trips')], 400);
	}

    // Captcha validation removed per request

	$title = sprintf(__('Chuyến đi: %1$s ➜ %2$s', 'tgs-trips'), $pickup, $dropoff);
	$post_id = wp_insert_post([
		'post_type' => 'tgs_booking',
		'post_status' => 'pending',
		'post_title' => $title,
	]);
	if (is_wp_error($post_id) || !$post_id) {
		wp_send_json_error(['message' => __('Không thể lưu chuyến đi.', 'tgs-trips')], 500);
	}
	$meta = [
		'tgs_pickup' => $pickup,
		'tgs_pickup_lat' => $pickup_lat,
		'tgs_pickup_lng' => $pickup_lng,
		'tgs_dropoff' => $dropoff,
		'tgs_dropoff_lat' => $dropoff_lat,
		'tgs_dropoff_lng' => $dropoff_lng,
		'tgs_distance_text' => $distance_text,
		'tgs_distance_value' => $distance_value,
		'tgs_duration_text' => $duration_text,
		'tgs_duration_value' => $duration_value,
		'tgs_pickup_time' => $pickup_time,
		'tgs_passengers' => $passengers,
		'tgs_car_ids' => [$car_id],
		'tgs_customer_name' => $customer_name,
		'tgs_customer_phone' => $customer_phone,
		'tgs_customer_email' => $customer_email,
		'tgs_customer_address' => $customer_address,
	];
    // remove pricing storage for contact-only flow
    $meta['tgs_km'] = '';
    $meta['tgs_price'] = '';
    $meta['tgs_base_fee'] = '';
    $meta['tgs_total_price'] = '';
    foreach ($meta as $key => $val) {
        update_post_meta($post_id, $key, $val);
    }
    // Do not mark car unavailable immediately; will be handled on status change

	// Send admin email notification for new booking
	try {
		if (function_exists('wp_mail')) {
			tgs_send_booking_email($post_id);
			tgs_send_booking_email_to_customer($post_id);
		}
	} catch (Exception $e) {
		// noop; avoid breaking booking flow if email fails
	}

	wp_send_json_success(['postId' => $post_id]);
}


// Helpers: pricing
function tgs_get_price_per_km() {
	return (int) get_option('tgs_price_per_km', 3000);
}

function tgs_compute_km_and_price($distance_value_meters) {
	$meters = (float) $distance_value_meters;
	$km = $meters > 0 ? $meters / 1000.0 : 0.0;
	$km_display = round($km, 1);
	$km_billable = (int) ceil($km);
    $price = $km_billable * tgs_get_price_per_km();
	return [
		'km' => $km_display,
		'price' => $price,
	];
}

/**
 * Compute total price from distance and car, based on selected pricing mode
 * Formula: distance_km_ceiled * price_per_km + surcharge
 * surcharge = car_base_fee (mode car_base) OR global fixed fee (mode global_fixed)
 */
function tgs_compute_total_for_car($distance_value_meters, $car_id, $passengers = 1) {
    $computed = tgs_compute_km_and_price($distance_value_meters);
    $km_price_per_passenger = (int) $computed['price'];
    $pricing_mode = (string) get_option('tgs_pricing_mode', 'car_base');
    $surcharge_mode = (string) get_option('tgs_surcharge_mode', 'per_booking');
    // Determine surcharge base
    $surcharge_unit = (int) get_option('tgs_fixed_fee', 0); // pricing removed, fallback to 0 unless global fixed set
    $surcharge_total = ($surcharge_mode === 'per_passenger') ? ($surcharge_unit * max(1, (int)$passengers)) : $surcharge_unit;
    $km_price_total = $km_price_per_passenger * max(1, (int)$passengers);
    return [
        'km' => $computed['km'],
        'km_price' => $km_price_total,
        'surcharge' => $surcharge_total,
        'total' => $km_price_total + $surcharge_total,
    ];
}

// Email helpers: send booking email via Easy WP SMTP configuration
function tgs_get_easy_smtp_from() {
	$fromEmail = get_option('admin_email');
	$fromName = get_bloginfo('name');
	$possibleOptions = [ 'easy_wp_smtp', 'easy_wp_smtp_settings', 'swpsmtp_options' ];
	foreach ($possibleOptions as $optKey) {
		$opts = get_option($optKey);
		if (is_array($opts) && !empty($opts)) {
			if (!empty($opts['from_email'])) { $fromEmail = sanitize_email($opts['from_email']); }
			if (!empty($opts['from'])) { $fromEmail = sanitize_email($opts['from']); }
			if (!empty($opts['mail_from'])) { $fromEmail = sanitize_email($opts['mail_from']); }
			if (!empty($opts['smtp_from'])) { $fromEmail = sanitize_email($opts['smtp_from']); }
			if (!empty($opts['smtp_user']) && is_email($opts['smtp_user'])) { $fromEmail = sanitize_email($opts['smtp_user']); }
			if (!empty($opts['from_name'])) { $fromName = sanitize_text_field($opts['from_name']); }
			if (!empty($opts['mail_from_name'])) { $fromName = sanitize_text_field($opts['mail_from_name']); }
			if (!empty($opts['smtp_from_name'])) { $fromName = sanitize_text_field($opts['smtp_from_name']); }
			break;
		}
	}
	return [ 'email' => $fromEmail, 'name' => $fromName ];
}

function tgs_send_booking_email($booking_id) {
	$booking = get_post($booking_id);
	if (!$booking || $booking->post_type !== 'tgs_booking') { return; }

	$to = get_option('admin_email');
	if (!is_email($to)) { return; }

	$pickup = get_post_meta($booking_id, 'tgs_pickup', true);
	$dropoff = get_post_meta($booking_id, 'tgs_dropoff', true);
	$distance = get_post_meta($booking_id, 'tgs_distance_text', true);
	$duration = get_post_meta($booking_id, 'tgs_duration_text', true);
	$pickup_time = get_post_meta($booking_id, 'tgs_pickup_time', true);
	$passengers = (int) get_post_meta($booking_id, 'tgs_passengers', true);
	$km = get_post_meta($booking_id, 'tgs_km', true);
	$price = (int) get_post_meta($booking_id, 'tgs_price', true);
	$base_fee = (int) get_post_meta($booking_id, 'tgs_base_fee', true);
	$total = (int) get_post_meta($booking_id, 'tgs_total_price', true);
	$car_ids = (array) get_post_meta($booking_id, 'tgs_car_ids', true);
	$car_text = '';
	if (!empty($car_ids)) {
		$car_id = (int) $car_ids[0];
		$car_name = get_the_title($car_id);
		$plate = get_post_meta($car_id, 'tgs_car_plate', true);
		$car_text = $car_name . ($plate ? ' (' . $plate . ')' : '');
	}
	$customer_name = get_post_meta($booking_id, 'tgs_customer_name', true);
	$customer_phone = get_post_meta($booking_id, 'tgs_customer_phone', true);
	$customer_email = get_post_meta($booking_id, 'tgs_customer_email', true);
	$customer_address = get_post_meta($booking_id, 'tgs_customer_address', true);

    $subject = sprintf(__('Yêu cầu đặt xe mới: %1$s ➜ %2$s', 'tgs-trips'), $pickup, $dropoff);
	$edit_link = admin_url('post.php?post=' . $booking_id . '&action=edit');

	$now_local = date_i18n('d/m/Y H:i');
	$payment_method_key = (string) get_post_meta($booking_id, 'tgs_payment_method', true);
	$payment_method = $payment_method_key === 'bank' ? __('Chuyển khoản', 'tgs-trips') : ($payment_method_key === 'cash' ? __('Tiền mặt', 'tgs-trips') : __('Chưa thiết lập', 'tgs-trips'));
    $logo = (string) get_option('tgs_email_banner_url', TGS_TRIPS_URL . 'assets/images/unnamed.png');

	$body =
	'<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />'
	. '<meta name="viewport" content="width=device-width, initial-scale=1.0" />'
	. '</head><body style="margin:0;background:#f5f6f8;">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f6f8;padding:20px 0;">
			<tr><td align="center">
				<table role="presentation" cellpadding="0" cellspacing="0" width="92%" style="max-width:960px;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;color:#111827;">
					<tr>
						<td style="padding:24px 24px 0 24px;text-align:center;background:#ffffff;">
							<img src="' . esc_url($logo) . '" alt="Logo" style="max-width:520px;width:100%;height:auto;display:block;margin:0 auto;" />
						</td>
					</tr>
					<tr>
						<td style="padding:12px 24px 24px 24px;background:#ffffff;">
                            <h2 style="margin:0 0 12px;font-size:18px;color:#111827;">' . esc_html__('Yêu cầu đặt xe', 'tgs-trips') . '</h2>
							<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="font-size:14px;color:#111827;">
								<tr><td style="padding:6px 0;width:200px;color:#6b7280;">' . esc_html__('Mã đơn', 'tgs-trips') . '</td><td style="padding:6px 0;">#' . esc_html((string) $booking_id) . '</td></tr>
								<tr><td style="padding:6px 0;color:#6b7280;">' . esc_html__('Ngày/giờ', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($now_local) . '</td></tr>
								<tr><td style="padding:6px 0;color:#6b7280;">' . esc_html__('Tuyến', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($pickup . ' ➜ ' . $dropoff) . '</td></tr>
								<tr><td style="padding:6px 0;color:#6b7280;">' . esc_html__('Điểm đón', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($pickup_time) . '</td></tr>
								<tr><td style="padding:6px 0;color:#6b7280;">' . esc_html__('Khoảng cách/Thời gian', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($distance . ' · ' . $duration) . '</td></tr>
							</table>

							<h2 style="margin:16px 0 8px;font-size:18px;color:#111827;">' . esc_html__('Thông tin Khách Hàng', 'tgs-trips') . '</h2>
							<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="font-size:14px;color:#111827;">
								<tr><td style="padding:6px 0;width:200px;color:#6b7280;">' . esc_html__('Họ tên', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($customer_name) . '</td></tr>
								<tr><td style="padding:6px 0;width:200px;color:#6b7280;">' . esc_html__('Số lượng khách', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($passengers) . '</td></tr>
								<tr><td style="padding:6px 0;color:#6b7280;">' . esc_html__('Số điện thoại', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($customer_phone) . '</td></tr>
								<tr><td style="padding:6px 0;color:#6b7280;">' . esc_html__('Email', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($customer_email) . '</td></tr>
								<tr><td style="padding:6px 0;color:#6b7280;">' . esc_html__('Địa chỉ', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($customer_address) . '</td></tr>
							</table>

                            <p style="margin:14px 0 0;color:#6b7280;">' . esc_html__('Giá sẽ được nhân viên báo trực tiếp sau khi xác nhận thông tin.', 'tgs-trips') . '</p>

							<p style="margin:18px 0 0;">
								<a href="' . esc_url($edit_link) . '" style="display:inline-block;padding:10px 14px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:6px;">' . esc_html__('Xem trong quản trị', 'tgs-trips') . '</a>
							</p>
						</td>
					</tr>
				</table>
			</td></tr>
		</table>
	</body></html>';

	$from = tgs_get_easy_smtp_from();
	$headers = [ 'Content-Type: text/html; charset=UTF-8' ];
	if (!empty($from['email']) && is_email($from['email'])) {
		$headers[] = 'From: ' . wp_specialchars_decode($from['name'], ENT_QUOTES) . ' <' . $from['email'] . '>';
	}
	if (!empty($customer_email) && is_email($customer_email)) {
		$headers[] = 'Reply-To: ' . $customer_email;
	}

	wp_mail($to, $subject, $body, $headers);
}

function tgs_send_booking_email_to_customer($booking_id) {
	$booking = get_post($booking_id);
	if (!$booking || $booking->post_type !== 'tgs_booking') { return; }
	$customer_email = get_post_meta($booking_id, 'tgs_customer_email', true);
	if (empty($customer_email) || !is_email($customer_email)) { return; }

	$pickup = get_post_meta($booking_id, 'tgs_pickup', true);
	$dropoff = get_post_meta($booking_id, 'tgs_dropoff', true);
	$distance = get_post_meta($booking_id, 'tgs_distance_text', true);
	$duration = get_post_meta($booking_id, 'tgs_duration_text', true);
	$pickup_time = get_post_meta($booking_id, 'tgs_pickup_time', true);
	$passengers = (int) get_post_meta($booking_id, 'tgs_passengers', true);
	$km = get_post_meta($booking_id, 'tgs_km', true);
	$price = (int) get_post_meta($booking_id, 'tgs_price', true);
	$base_fee = (int) get_post_meta($booking_id, 'tgs_base_fee', true);
	$total = (int) get_post_meta($booking_id, 'tgs_total_price', true);
	$car_ids = (array) get_post_meta($booking_id, 'tgs_car_ids', true);
	$car_text = '';
	if (!empty($car_ids)) {
		$car_id = (int) $car_ids[0];
		$car_name = get_the_title($car_id);
		$plate = get_post_meta($car_id, 'tgs_car_plate', true);
		$car_text = $car_name . ($plate ? ' (' . $plate . ')' : '');
	}

    $subject = sprintf(__('Yêu cầu đặt xe: %1$s ➜ %2$s', 'tgs-trips'), $pickup, $dropoff);
	$logo = (string) get_option('tgs_email_banner_url', TGS_TRIPS_URL . 'assets/images/unnamed.png');
    $site_name = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);

	$body =
	'<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />'
	. '<meta name="viewport" content="width=device-width, initial-scale=1.0" />'
	. '</head><body style="margin:0;background:#f5f6f8;">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f6f8;padding:20px 0;">
			<tr><td align="center">
				<table role="presentation" cellpadding="0" cellspacing="0" width="92%" style="max-width:960px;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;color:#111827;">
					<tr>
						<td style="padding:24px 24px 0 24px;text-align:center;background:#ffffff;">
							<img src="' . esc_url($logo) . '" alt="Logo" style="max-width:520px;width:100%;height:auto;display:block;margin:0 auto;" />
						</td>
					</tr>
					<tr>
						<td style="padding:12px 24px 24px 24px;background:#ffffff;">
                            <h2 style="margin:0 0 12px;font-size:18px;color:#111827;">' . esc_html__('Yêu cầu đặt xe', 'tgs-trips') . '</h2>
							<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="font-size:14px;color:#111827;">
								<tr><td style="padding:6px 0;width:200px;color:#6b7280;">' . esc_html__('Tuyến', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($pickup . ' ➜ ' . $dropoff) . '</td></tr>
								<tr><td style="padding:6px 0;color:#6b7280;">' . esc_html__('Ngày/giờ đón', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($pickup_time) . '</td></tr>
								<tr><td style="padding:6px 0;color:#6b7280;">' . esc_html__('Khoảng cách/Thời gian', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($distance . ' · ' . $duration) . '</td></tr>
								<tr><td style="padding:6px 0;color:#6b7280;">' . esc_html__('Số khách', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html((string) max(1, $passengers)) . '</td></tr>
								<tr><td style="padding:6px 0;color:#6b7280;">' . esc_html__('Xe dự kiến', 'tgs-trips') . '</td><td style="padding:6px 0;">' . esc_html($car_text) . '</td></tr>
							</table>

                            <p style="margin:14px 0 0;color:#6b7280;">' . esc_html__('Giá sẽ được nhân viên báo trực tiếp sau khi xác nhận thông tin.', 'tgs-trips') . '</p>

							<p style="margin:18px 0 0; color:#374151;">' . sprintf(esc_html__('Cảm ơn bạn đã đặt chuyến tại %s. Bộ phận chăm sóc khách hàng sẽ liên hệ xác nhận trong thời gian sớm nhất.', 'tgs-trips'), esc_html($site_name)) . '</p>
						</td>
					</tr>
				</table>
			</td></tr>
		</table>
	</body></html>';

	$from = tgs_get_easy_smtp_from();
	$headers = [ 'Content-Type: text/html; charset=UTF-8' ];
	if (!empty($from['email']) && is_email($from['email'])) {
		$headers[] = 'From: ' . wp_specialchars_decode($from['name'], ENT_QUOTES) . ' <' . $from['email'] . '>';
	}
	wp_mail($customer_email, $subject, $body, $headers);
}
