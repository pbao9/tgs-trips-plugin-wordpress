(function ($) {
	function initAutocomplete(inputId, latId, lngId) {
		var input = document.getElementById(inputId);
		if (!input || typeof google === 'undefined' || !google.maps || !google.maps.places) {
			return null;
		}
		var autocomplete = new google.maps.places.Autocomplete(input, { fields: ['geometry', 'formatted_address', 'name'] });
		autocomplete.addListener('place_changed', function () {
			var place = autocomplete.getPlace();
			if (place && place.geometry && place.geometry.location) {
				var lat = place.geometry.location.lat();
				var lng = place.geometry.location.lng();
				$("#" + latId).val(lat);
				$("#" + lngId).val(lng);
				if (!$("#" + inputId).val()) {
					$("#" + inputId).val(place.formatted_address || place.name || '');
				}
			}
		});
		return autocomplete;
	}

	function computeDistance(cb) {
		if (typeof google === 'undefined' || !google.maps) {
			cb(new Error('no google'));
			return;
		}
		var pickupLat = parseFloat($("#tgs_search_pickup_lat").val());
		var pickupLng = parseFloat($("#tgs_search_pickup_lng").val());
		var dropLat = parseFloat($("#tgs_search_dropoff_lat").val());
		var dropLng = parseFloat($("#tgs_search_dropoff_lng").val());
		if (isNaN(pickupLat) || isNaN(pickupLng) || isNaN(dropLat) || isNaN(dropLng)) {
			cb(new Error('invalid coords'));
			return;
		}
		var service = new google.maps.DistanceMatrixService();
		service.getDistanceMatrix({
			origins: [{ lat: pickupLat, lng: pickupLng }],
			destinations: [{ lat: dropLat, lng: dropLng }],
			travelMode: google.maps.TravelMode.DRIVING,
			unitSystem: google.maps.UnitSystem.METRIC
		}, function (res, status) {
			if (status !== 'OK') {
				cb(new Error('status ' + status));
				return;
			}
			try {
				var element = res.rows[0].elements[0];
				$("#tgs_search_distance_text").val(element.distance.text);
				$("#tgs_search_distance_value").val(element.distance.value);
				$("#tgs_search_duration_text").val(element.duration.text);
				$("#tgs_search_duration_value").val(element.duration.value);
				cb(null);
			} catch (e) {
				cb(e);
			}
		});
	}

	$(document).ready(function () {
		initAutocomplete('tgs_search_pickup', 'tgs_search_pickup_lat', 'tgs_search_pickup_lng');
		initAutocomplete('tgs_search_dropoff', 'tgs_search_dropoff_lat', 'tgs_search_dropoff_lng');

		$("#tgs_car_search_form").on('submit', function (e) {
			e.preventDefault();
			var $form = $(this);
			var $msg = $form.find('.tgs-form-message');
			$msg.hide().text('');
			computeDistance(function (err) {
				if (err) {
					$msg.text(tgsTrips && tgsTrips.i18n ? tgsTrips.i18n.submitError : 'Error').css('color', 'red').show();
					return;
				}
				var data = {
					action: 'tgs_submit_trip',
					nonce: tgsTrips.nonce,
					pickup: $("#tgs_search_pickup").val(),
					dropoff: $("#tgs_search_dropoff").val(),
					pickup_lat: $("#tgs_search_pickup_lat").val(),
					pickup_lng: $("#tgs_search_pickup_lng").val(),
					dropoff_lat: $("#tgs_search_dropoff_lat").val(),
					dropoff_lng: $("#tgs_search_dropoff_lng").val(),
					distance_text: $("#tgs_search_distance_text").val(),
					distance_value: $("#tgs_search_distance_value").val(),
					duration_text: $("#tgs_search_duration_text").val(),
					duration_value: $("#tgs_search_duration_value").val(),
					pickup_time: $("#tgs_search_date").val(),
					passengers: $("#tgs_search_passengers").val()
				};
				$.post(tgsTrips.ajaxUrl, data)
					.done(function (resp) {
						if (resp && resp.success) {
							$msg.text(tgsTrips.i18n.submitSuccess).css('color', 'green').show();
							$form[0].reset();
						} else {
							$msg.text((resp && resp.data && resp.data.message) || tgsTrips.i18n.submitError).css('color', 'red').show();
						}
					})
					.fail(function () {
						$msg.text(tgsTrips.i18n.submitError).css('color', 'red').show();
					});
			});
		});
	});
})(jQuery);


