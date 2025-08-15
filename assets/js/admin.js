(function ($) {
	function initAutocomplete(inputId, latId, lngId, placeIdField) {
		var input = document.getElementById(inputId);
		if (!input || typeof google === 'undefined' || !google.maps || !google.maps.places) {
			return null;
		}
		var autocomplete = new google.maps.places.Autocomplete(input, { 
			fields: ['geometry', 'formatted_address', 'name', 'place_id'],
			componentRestrictions: { country: ['vn'] }
		});
		autocomplete.addListener('place_changed', function () {
			var place = autocomplete.getPlace();
			if (place && place.geometry && place.geometry.location) {
				var lat = place.geometry.location.lat();
				var lng = place.geometry.location.lng();
				$("#" + latId).val(lat);
				$("#" + lngId).val(lng);
				if (placeIdField) {
					$("#" + placeIdField).val(place.place_id || '');
				}
				if (!$("#" + inputId).val()) {
					$("#" + inputId).val(place.formatted_address || place.name || '');
				}
			}
		});
		return autocomplete;
	}

	function computeDistance() {
		if (typeof google === 'undefined' || !google.maps) {
			alert(tgsTrips && tgsTrips.i18n ? tgsTrips.i18n.computeError : 'Error');
			return;
		}
		var pickupLat = parseFloat($("#tgs_pickup_lat").val());
		var pickupLng = parseFloat($("#tgs_pickup_lng").val());
		var dropLat = parseFloat($("#tgs_dropoff_lat").val());
		var dropLng = parseFloat($("#tgs_dropoff_lng").val());
		if (isNaN(pickupLat) || isNaN(pickupLng) || isNaN(dropLat) || isNaN(dropLng)) {
			alert(tgsTrips && tgsTrips.i18n ? tgsTrips.i18n.computeError : 'Error');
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
				alert(tgsTrips && tgsTrips.i18n ? tgsTrips.i18n.computeError : 'Error');
				return;
			}
			try {
				var element = res.rows[0].elements[0];
				$("#tgs_distance_text").val(element.distance.text);
				$("#tgs_distance_value").val(element.distance.value);
				$("#tgs_duration_text").val(element.duration.text);
				$("#tgs_duration_value").val(element.duration.value);
				// compute km and price
				var km = Math.round((element.distance.value / 1000.0) * 10) / 10; // 1 decimal
				var kmBill = Math.ceil(element.distance.value / 1000.0);
				var pricePerKm = (tgsTrips && tgsTrips.pricePerKm) ? parseInt(tgsTrips.pricePerKm, 10) : 3000;
				var price = kmBill * pricePerKm;
				// If car base fee exists on screen (not known from admin), we cannot read directly.
				// Keep computing total price only server-side where car base fee is known.
				$("#tgs_km").val(km);
				$("#tgs_price").val(price);
			} catch (e) {
				alert(tgsTrips && tgsTrips.i18n ? tgsTrips.i18n.computeError : 'Error');
			}
		});
	}

	$(document).ready(function () {
		if (!tgsTrips || !tgsTrips.apiKey) {
			console.warn('TGS Trips: no API key');
		}
		// Initialize Google Places autocomplete for admin with place_id capture
		if (typeof google !== 'undefined' && google.maps && google.maps.places) {
			var ac1 = new google.maps.places.Autocomplete(document.getElementById('tgs_pickup'), {
				fields: ['geometry', 'formatted_address', 'name', 'place_id'],
				componentRestrictions: { country: ['vn'] }
			});
			ac1.addListener('place_changed', function () {
				var place = ac1.getPlace();
				if (place && place.geometry && place.geometry.location) {
					$('#tgs_pickup_lat').val(place.geometry.location.lat());
					$('#tgs_pickup_lng').val(place.geometry.location.lng());
					$('#tgs_pickup_place_id').val(place.place_id || '');
					if (!$('#tgs_pickup').val()) {
						$('#tgs_pickup').val(place.formatted_address || place.name || '');
					}
				}
			});
			var ac2 = new google.maps.places.Autocomplete(document.getElementById('tgs_dropoff'), {
				fields: ['geometry', 'formatted_address', 'name', 'place_id'],
				componentRestrictions: { country: ['vn'] }
			});
			ac2.addListener('place_changed', function () {
				var place = ac2.getPlace();
				if (place && place.geometry && place.geometry.location) {
					$('#tgs_dropoff_lat').val(place.geometry.location.lat());
					$('#tgs_dropoff_lng').val(place.geometry.location.lng());
					$('#tgs_dropoff_place_id').val(place.place_id || '');
					if (!$('#tgs_dropoff').val()) {
						$('#tgs_dropoff').val(place.formatted_address || place.name || '');
					}
				}
			});
		}
		$("#tgs_compute_distance").on('click', computeDistance);
		// Enhance multi-select with Select2 if present
		if ($.fn.select2) {
			var $multi = $("#tgs_car_ids");
			if ($multi.length) {
				$multi.select2({ width: '100%', placeholder: 'Chọn xe', allowClear: true });
			}
		}
		// Update base fee and total when selecting car
		$(document).on('change', '#tgs_selected_car_id', function () {
			var base = 0;
			var sel = this.options[this.selectedIndex];
			if (sel && sel.getAttribute('data-base-fee')) {
				base = parseInt(sel.getAttribute('data-base-fee'), 10) || 0;
			}
			$("#tgs_base_fee").val(base);
			var price = parseInt($("#tgs_price").val(), 10) || 0;
			$("#tgs_total_price").val(price + base);
		});
		// Recompute total if km price changes
		$(document).on('input', '#tgs_price', function () {
			var base = parseInt($("#tgs_base_fee").val(), 10) || 0;
			var price = parseInt($(this).val(), 10) || 0;
			$("#tgs_total_price").val(price + base);
		});

		// Media uploader for payment proof on booking
		var mediaFrame;
		$(document).on('click', '#tgs_payment_proof_upload', function (e) {
			e.preventDefault();
			if (mediaFrame) { mediaFrame.open(); return; }
			mediaFrame = wp.media({ title: 'Chọn ảnh thanh toán', button: { text: 'Chọn' }, multiple: false });
			mediaFrame.on('select', function () {
				var attachment = mediaFrame.state().get('selection').first().toJSON();
				$('#tgs_payment_proof_id').val(attachment.id);
				$('#tgs_payment_proof_preview').attr('src', attachment.url).show();
				$('#tgs_payment_proof_remove').show();
			});
			mediaFrame.open();
		});
		$(document).on('click', '#tgs_payment_proof_remove', function(){
			$('#tgs_payment_proof_id').val('');
			$('#tgs_payment_proof_preview').hide().attr('src', '');
			$(this).hide();
		});
	});
})(jQuery);


