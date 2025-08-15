(function ($) {
    	function initAutocomplete(inputId, latId, lngId, placeIdField) {
		var input = document.getElementById(inputId);
		if (!input || typeof google === 'undefined' || !google.maps || !google.maps.places) {
			return null;
		}
        
        try {
            var autocomplete = new google.maps.places.Autocomplete(input, {
                fields: ['geometry', 'formatted_address', 'name', 'place_id'],
                componentRestrictions: { country: ['vn'] }
            });
            
            autocomplete.addListener('place_changed', function () {
                var place = autocomplete.getPlace();
            
                
                if (place && place.geometry && place.geometry.location) {
                    $("#" + latId).val(place.geometry.location.lat());
                    $("#" + lngId).val(place.geometry.location.lng());
                    if (placeIdField) {
                        $("#" + placeIdField).val(place.place_id || '');
                    }
                    if (!$("#" + inputId).val()) {
                        $("#" + inputId).val(place.formatted_address || place.name || '');
                    }
                    
                    // Clear typing flag when place is selected
                    if (typeof window.typing !== 'undefined') {
                        if (inputId === 'tgs_search_pickup') {
                            window.typing.pickup = false;
                        } else if (inputId === 'tgs_search_dropoff') {
                            window.typing.dropoff = false;
                        }
                    }
                    
                } else {
                }
            });
            
            return autocomplete;
        } catch (error) {
            return null;
        }
	}

	function computeDistance(cb) {
		if (typeof google === 'undefined' || !google.maps) {
			cb(new Error('Google Maps API không khả dụng'));
			return;
		}
		
		var pickupLat = parseFloat($("#tgs_search_pickup_lat").val());
		var pickupLng = parseFloat($("#tgs_search_pickup_lng").val());
		var dropLat = parseFloat($("#tgs_search_dropoff_lat").val());
		var dropLng = parseFloat($("#tgs_search_dropoff_lng").val());
		
		if (isNaN(pickupLat) || isNaN(pickupLng) || isNaN(dropLat) || isNaN(dropLng)) {
			cb(new Error('Tọa độ không hợp lệ'));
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
				cb(new Error('Không thể tính khoảng cách: ' + status));
				return;
			}
			
			try {
				var element = res.rows[0].elements[0];
				if (element.status !== 'OK') {
					cb(new Error('Không thể tìm đường đi: ' + element.status));
					return;
				}
				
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
		function isValidEmail(email) {
			if (!email) return false;
			var re = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
			return re.test(String(email).toLowerCase());
		}

		function normalizePhone(phone) {
			if (!phone) return '';
			var p = String(phone).replace(/[^\d+]/g, '');
			if (p.indexOf('+84') === 0) { p = '0' + p.slice(3); }
			return p;
		}

		function isValidVNPhone(phone) {
			var p = normalizePhone(phone);
			return /^0[1-9][0-9]{8,9}$/.test(p);
		}
        var acPickup = initAutocomplete('tgs_search_pickup', 'tgs_search_pickup_lat', 'tgs_search_pickup_lng', 'tgs_search_pickup_place_id');
        var acDrop = initAutocomplete('tgs_search_dropoff', 'tgs_search_dropoff_lat', 'tgs_search_dropoff_lng', 'tgs_search_dropoff_place_id');
        // Stop typing-clear once Google place selected
        if (acPickup) { acPickup.addListener('place_changed', function(){ window.typing.pickup = false; }); }
        if (acDrop) { acDrop.addListener('place_changed', function(){ window.typing.dropoff = false; }); }

		var chosenCarId = null;
		var $results = $(".tgs-car-results");
		var $step1 = $(".tgs-step1");
		var $step2 = $(".tgs-step2");
		var $form = $("#tgs_car_search_form");
		var $msg = $form.find('.tgs-form-message');

		// Populate time dropdown with 15-minute intervals and select next quarter-hour
		(function initTimeDropdown(){
			var $time = $('#tgs_search_time');
			if (!$time.length || $time.prop('tagName') !== 'SELECT') return;
			$time.empty();
			for (var h=0; h<24; h++) {
				for (var m=0; m<60; m+=15) {
					var hh = ('0' + h).slice(-2);
					var mm = ('0' + m).slice(-2);
					var val = hh + ':' + mm;
					$time.append('<option value="' + val + '">' + val + '</option>');
				}
			}
			var now = new Date();
			var minutes = now.getMinutes();
			var nextQuarter = Math.ceil(minutes / 15) * 15;
			if (nextQuarter === 60) { now.setHours(now.getHours() + 1); nextQuarter = 0; }
			var def = ('0' + now.getHours()).slice(-2) + ':' + ('0' + nextQuarter).slice(-2);
			$time.val(def);
		})();

		function setStep(stepIdx) {
			var $steps = $(".tgs-stepper .tgs-step");
			$steps.removeClass('tgs-step-active tgs-step-done');
			$steps.each(function(i){
                if (i + 1 < stepIdx) { $(this).addClass('tgs-step-done'); }
				if (i + 1 === stepIdx) { $(this).addClass('tgs-step-active'); }
			});
		}
		setStep(1);

		function renderCars(cars) {
			if (!cars || !cars.length) {
                $results.html('<div class="tgs-empty">' + (tgsTrips.i18n.noCars || 'No cars') + '</div>');
				return;
			}
            var html = '';
			cars.forEach(function (car) {
				var seatsText = 'Còn ' + (car.seats || 0) + ' chỗ';
				html += '<div class="tgs-card">'
					+ '<div class="tgs-card-header">'
					+ '<div class="tgs-car-name">' + car.name + '</div>'
					+ '<div class="tgs-car-meta">' + (car.segment ? car.segment + ' · ' : '') + (car.plate || '') + ' · ' + seatsText + '</div>'
					+ '</div>'
					+ '<div class="tgs-card-body"></div>'
					+ '<div class="tgs-card-actions"><button type="button" class="button-7 tgs-choose-car" data-id="' + car.id + '" data-seats="' + (car.seats || 0) + '" data-total="' + (car.total_price || 0) + '">' + (tgsTrips.i18n.bookCar || 'Chọn') + '</button></div>'
					+ '</div>';
			});
			$results.html(html);
		}

		function searchCars(params) {
            $('.tgs-results-section').show();
            $results.text(tgsTrips.i18n.searching || 'Searching...');
            
			$.post(tgsTrips.ajaxUrl, {
				action: 'tgs_search_cars',
				nonce: tgsTrips.nonce,
                passengers: params.passengers,
                distance_value: $('#tgs_search_distance_value').val(),
                pickup: $('#tgs_search_pickup').val(),
                dropoff: $('#tgs_search_dropoff').val(),
                pickup_place_id: $('#tgs_search_pickup_place_id').val(),
                dropoff_place_id: $('#tgs_search_dropoff_place_id').val(),
                pickup_lat: $('#tgs_search_pickup_lat').val(),
                pickup_lng: $('#tgs_search_pickup_lng').val(),
                dropoff_lat: $('#tgs_search_dropoff_lat').val(),
                dropoff_lng: $('#tgs_search_dropoff_lng').val()
			}).done(function (resp) {
				if (resp && resp.success) {
                    renderCars(resp.data.cars);
					setStep(1);
				} else {
                    var msg = (resp && resp.data && resp.data.message) || tgsTrips.i18n.noCars || 'No cars';
                    $results.text(msg);
				}
			}).fail(function (xhr, status, error) {
				$results.text(tgsTrips.i18n.noCars || 'No cars');
			});
		}

        // Clear hidden coords only when user is typing manually, not when selecting from autocomplete
        window.typing = { pickup: false, dropoff: false };
        function clearFieldsFor(prefix) {
            $("#" + prefix + "_lat").val('');
            $("#" + prefix + "_lng").val('');
            $("#" + prefix + "_place_id").val('');
            $('#tgs_search_distance_text').val('');
            $('#tgs_search_distance_value').val('');
            $('#tgs_search_duration_text').val('');
            $('#tgs_search_duration_value').val('');
        }

        $('#tgs_search_pickup').on('keydown', function () { window.typing.pickup = true; });
        $('#tgs_search_dropoff').on('keydown', function () { window.typing.dropoff = true; });
        $('#tgs_search_pickup').on('input', function () { if (window.typing.pickup) { clearFieldsFor('tgs_search_pickup'); } });
        $('#tgs_search_dropoff').on('input', function () { if (window.typing.dropoff) { clearFieldsFor('tgs_search_dropoff'); } });

        // Swap pickup and dropoff values (including hidden fields)
        $('#tgs_swap_points').on('click', function(){
            var pickup = $('#tgs_search_pickup').val();
            var dropoff = $('#tgs_search_dropoff').val();
            var pLat = $('#tgs_search_pickup_lat').val();
            var pLng = $('#tgs_search_pickup_lng').val();
            var pId  = $('#tgs_search_pickup_place_id').val();
            var dLat = $('#tgs_search_dropoff_lat').val();
            var dLng = $('#tgs_search_dropoff_lng').val();
            var dId  = $('#tgs_search_dropoff_place_id').val();

            $('#tgs_search_pickup').val(dropoff);
            $('#tgs_search_dropoff').val(pickup);
            $('#tgs_search_pickup_lat').val(dLat);
            $('#tgs_search_pickup_lng').val(dLng);
            $('#tgs_search_pickup_place_id').val(dId);
            $('#tgs_search_dropoff_lat').val(pLat);
            $('#tgs_search_dropoff_lng').val(pLng);
            $('#tgs_search_dropoff_place_id').val(pId);

            // Clear any previously computed route since direction changed
            $('#tgs_search_distance_text').val('');
            $('#tgs_search_distance_value').val('');
            $('#tgs_search_duration_text').val('');
            $('#tgs_search_duration_value').val('');
        });

        // Compose datetime-local from separate date/time inputs to maintain previous backend param
        function syncPickupDatetime() {
            var d = $('#tgs_search_date').val();
            var t = $('#tgs_search_time').val();
            if (d && t) {
                $('#tgs_search_pickup_time').val(d + 'T' + t);
                $('#tgs_search_btn').prop('disabled', false);
            } else {
                $('#tgs_search_btn').prop('disabled', true);
            }
        }
        $('#tgs_search_date, #tgs_search_time').on('change input', syncPickupDatetime);
        // initialize date default to today
        (function initDefaultDate(){
            var $d = $('#tgs_search_date');
            if (!$d.val()) {
                var today = new Date();
                var dd = today.getDate();
                var mm = today.getMonth() + 1;
                var yyyy = today.getFullYear();
                var dateStr = yyyy + '-' + ('0'+mm).slice(-2) + '-' + ('0'+dd).slice(-2);
                $d.val(dateStr);
            }
            syncPickupDatetime();
        })();

        $form.on('submit', function (e) {
			e.preventDefault();
			$msg.hide().text('');
            
            // Enhanced validation with detailed error messages
            var pickupLat = $('#tgs_search_pickup_lat').val();
            var pickupLng = $('#tgs_search_pickup_lng').val();
            var pickupPlaceId = $('#tgs_search_pickup_place_id').val();
            var dropoffLat = $('#tgs_search_dropoff_lat').val();
            var dropoffLng = $('#tgs_search_dropoff_lng').val();
            var dropoffPlaceId = $('#tgs_search_dropoff_place_id').val();
            
            var errors = [];
            if (!pickupLat || !pickupLng || !pickupPlaceId) {
                errors.push('Điểm đón chưa được chọn từ gợi ý của Google');
            }
            if (!dropoffLat || !dropoffLng || !dropoffPlaceId) {
                errors.push('Điểm trả chưa được chọn từ gợi ý của Google');
            }
            
            if (errors.length > 0) {
                $msg.text(errors.join('. ')).css('color', 'red').show();
                return;
            }
            
            syncPickupDatetime();
			computeDistance(function (err) {
				if (err) {
					$msg.text(tgsTrips && tgsTrips.i18n ? tgsTrips.i18n.submitError : 'Error').css('color', 'red').show();
					return;
				}
                searchCars({ passengers: $("#tgs_customer_passengers").val() || 1 });
			});
		});

        $results.on('click', '.tgs-choose-car', function () {
            chosenCarId = $(this).data('id');
            // highlight selected card
            $('.tgs-card').removeClass('tgs-card-selected');
            $(this).closest('.tgs-card').addClass('tgs-card-selected');
            $('#tgs_continue_btn').prop('disabled', false);
            setStep(2);
        });

		$(document).on('click', '#tgs_back_to_choose', function(){
			$step2.hide();
			$step1.show();
			$results.show();
			setStep(1);
		});

        $(document).on('click', '#tgs_continue_btn', function(){
            if (!chosenCarId) return;
            $step1.hide();
            $('.tgs-results-section').hide();
            $step2.show();
            setStep(2);
            // Auto focus first field in Step 2 for better UX
            setTimeout(function(){ $('#tgs_customer_name').trigger('focus'); }, 0);
        });

		$("#tgs_confirm_booking").on('click', function () {
			if (!chosenCarId) {
				alert('No car chosen');
				return;
			}
            if (!$('#tgs_search_pickup_place_id').val() || !$('#tgs_search_dropoff_place_id').val()) {
                alert((tgsTrips && tgsTrips.i18n && tgsTrips.i18n.invalidPlace) || 'Invalid place');
                return;
            }

			// Basic validation for phone & email
			var $phoneEl = $("#tgs_customer_phone");
			var $emailEl = $("#tgs_customer_email");
			var phoneVal = ($phoneEl.val() || '').trim();
			var emailVal = ($emailEl.val() || '').trim();
			var invalidMsg = '';
			$phoneEl.removeClass('tgs-input-invalid');
			$emailEl.removeClass('tgs-input-invalid');
			if (!phoneVal || !isValidVNPhone(phoneVal)) {
				invalidMsg = (tgsTrips && tgsTrips.i18n && (tgsTrips.i18n.invalidPhone || tgsTrips.i18n.requiredPhone)) || 'Invalid phone';
				$phoneEl.addClass('tgs-input-invalid').focus();
			}
			if (!invalidMsg && (!emailVal || !isValidEmail(emailVal))) {
				invalidMsg = (tgsTrips && tgsTrips.i18n && (tgsTrips.i18n.invalidEmail || 'Invalid email')) || 'Invalid email';
				$emailEl.addClass('tgs-input-invalid').focus();
			}
			if (invalidMsg) {
				if (window.Swal && Swal.fire) {
					Swal.fire({ icon: 'warning', title: invalidMsg });
				} else {
					alert(invalidMsg);
				}
				return;
			}

			// Captcha removed per request
			var payload = {
				action: 'tgs_book_car',
				nonce: tgsTrips.nonce,
				car_id: chosenCarId,
				pickup: $("#tgs_search_pickup").val(),
				dropoff: $("#tgs_search_dropoff").val(),
				pickup_lat: $("#tgs_search_pickup_lat").val(),
				pickup_lng: $("#tgs_search_pickup_lng").val(),
				dropoff_lat: $("#tgs_search_dropoff_lat").val(),
				dropoff_lng: $("#tgs_search_dropoff_lng").val(),
                pickup_place_id: $("#tgs_search_pickup_place_id").val(),
                dropoff_place_id: $("#tgs_search_dropoff_place_id").val(),
				distance_text: $("#tgs_search_distance_text").val(),
				distance_value: $("#tgs_search_distance_value").val(),
				duration_text: $("#tgs_search_duration_text").val(),
				duration_value: $("#tgs_search_duration_value").val(),
				pickup_time: $("#tgs_search_date").val(),
                passengers: $("#tgs_customer_passengers").val() || 1,
				customer_name: $("#tgs_customer_name").val(),
				customer_phone: normalizePhone($("#tgs_customer_phone").val()),
				customer_email: $("#tgs_customer_email").val(),
				customer_address: $("#tgs_customer_address").val()
			};
			var $confirmBtn = $("#tgs_confirm_booking");
			var originalHtml = $confirmBtn.html();
			function setLoading(state){
				if (state) {
					$confirmBtn.prop('disabled', true).addClass('tgs-btn-loading')
						.html('<span class="tgs-spinner"></span>' + ((tgsTrips.i18n && tgsTrips.i18n.processing) || 'Đang xử lý...'));
				} else {
					$confirmBtn.prop('disabled', false).removeClass('tgs-btn-loading').html(originalHtml);
				}
			}

			var doSubmit = function(){
				setLoading(true);
                $.post(tgsTrips.ajaxUrl, payload)
                .done(function (resp) {
                    if (resp && resp.success) {
                        try {
						if (window.Swal && Swal.fire) {
                                Swal.fire({
                                    icon: 'success',
                                    title: tgsTrips.i18n.submitSuccess || 'Booked',
                                    showConfirmButton: true
                                });
                            } else {
                                $results.html('<div>' + (tgsTrips.i18n.submitSuccess || 'Booked') + '</div>');
                            }
                        } catch (e) {
                            $results.html('<div>' + (tgsTrips.i18n.submitSuccess || 'Booked') + '</div>');
                        }
						$("#tgs_car_search_form")[0].reset();
						$step2.hide();
						$step1.show();
						setStep(3);
                    } else {
                        alert((resp && resp.data && resp.data.message) || (tgsTrips.i18n.submitError || 'Error'));
                    }
				})
				.fail(function () {
                    alert(tgsTrips.i18n.submitError || 'Error');
				})
				.always(function(){ setLoading(false); });
            };

            if (window.Swal && Swal.fire) {
                Swal.fire({
                    icon: 'question',
                    title: (tgsTrips.i18n && tgsTrips.i18n.confirmTitle) || 'Confirm',
                    text: (tgsTrips.i18n && tgsTrips.i18n.confirmText) || '',
                    showCancelButton: true,
                    confirmButtonText: (tgsTrips.i18n && tgsTrips.i18n.confirm) || 'Confirm',
                    cancelButtonText: (tgsTrips.i18n && tgsTrips.i18n.cancel) || 'Cancel'
                }).then(function(result){ if (result.isConfirmed) { doSubmit(); } });
            } else {
                if (confirm('Confirm booking?')) { doSubmit(); }
            }
		});
	});
})(jQuery);


