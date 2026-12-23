document.addEventListener( 'dblclick', function(event) {  
                event.preventDefault();  
                event.stopPropagation(); 
            },  true 
            );
jQuery(document).ready(function ()
{
    jQuery('.mytrip-responsive-table').stacktable();
    if(jQuery(window).width() > 500) {
        jQuery('.mytrip-responsive-table').simpleLoadMore({
	        item: '.tr-date',
            btnWrapper: '<td colspan=8></td>'
        });
    } else {
        jQuery('.mytrip-responsive-table').simpleLoadMore({
	        item: '.tr-date',
            btnWrapper: '<td colspan=8></td>',
            count: 29
        });
    }
    jQuery('#datepicker_from').datepicker({
        triggerID:'#datepicker_from',
        showOn: 'both',
        beforeShowDay: function(dateOne) {
            var secondDate=jQuery('#datepicker_to').datepicker('getDate');
            if(secondDate==null){
                return[true];
            }
            var modDate=new Date(secondDate);
            modDate.setDate(modDate.getDate()-3);
            var maxDate=new Date(secondDate);
            maxDate.setDate(maxDate.getDate() - 60);
            return [
                (dateOne < modDate && dateOne > maxDate)
            ];
        },
        dateFormat: 'mm\/dd\/yy',
        changeMonth: true,
        changeYear: true,
        firstDay: 1,
        changeFirstDay: false,
        minDate: +1
    });
    jQuery('#datepicker_from').focus(function() {
    	jQuery('#datepicker_to').val('');
    });
    jQuery('#datepicker_to').datepicker({
        triggerID:'#datepicker_to',
        showOn: 'both',
        beforeShowDay: function(dateTwo) {
            var firstDate=jQuery('#datepicker_from').datepicker('getDate');
            if(firstDate==null){
                return[true];
            }
            var modDate=new Date(firstDate);
            modDate.setDate(modDate.getDate() + 3);
            var maxDate=new Date(firstDate);
            maxDate.setDate(maxDate.getDate() + 60);
            return [
                (dateTwo > modDate && dateTwo < maxDate)
            ];
        },
        dateFormat: 'mm\/dd\/yy',
        changeMonth: true,
        changeYear: true,
        firstDay: 1,
        changeFirstDay: false,
        minDate: +1
    });
    setTimeout(function() {
    	jQuery( "#mytrip-itinerary-tabs" ).tabs();
    }, 1000);        
});
function checkCabins(checkbx) 
{
	var chk = jQuery(checkbx).prop('id'); 
	jQuery('.cabin-' + jQuery(checkbx).data('cabin-number') + '-check').each(function(){
		if(jQuery(this).prop('id')!== chk)
		{ 
			if(jQuery('#' + chk).prop('checked')){ 
				jQuery(this).prop('checked',false);
				jQuery(this).parent().css('visibility', 'hidden'); 
			} else {
				jQuery(this).parent().css('visibility', 'visible');
			}
		}
	});
	var unselected = 0;
	jQuery('.mytrip-cabin-selector').each(function() {
		if(jQuery(this).css('visibility')!=='hidden') {
			if(jQuery(this).find('input').prop('checked')=== false) {
				unselected++;
			}
		}
	});
	if(unselected === 0 ) {
		jQuery([document.documentElement, document.body]).animate({
	        scrollTop: jQuery("#reserveInquireButtons").offset().top - 200
	    }, 800, function() {jQuery('.mytrip-button').shake(50,13,5)});
	}
}
jQuery.fn.shake = function(interval,distance,times){
	interval = typeof interval == "undefined" ? 100 : interval;
	distance = typeof distance == "undefined" ? 10 : distance;
	times = typeof times == "undefined" ? 3 : times;
	var jTarget = jQuery(this);
	jTarget.css('position','relative');
	for(var iter=0;iter<(times+1);iter++){
	    jTarget.animate({ left: ((iter%2==0 ? distance : distance*-1))}, interval);
    }
	return jTarget.animate({ left: 0},interval);
}
function sendReserveForm() {
	var htmlErrors = '';
	var withErrors = 0;
	jQuery('#mytripReserveForm').find('input[required=required]').each(function(){
		if(jQuery(this).val() == '') {
			jQuery(this).addClass('mytrip-input-error');
			htmlErrors = 'Please Fill all Required Fields (marked in red)';
			withErrors = 1;
		}
	});
	if(withErrors) {
		jQuery('.mytrip-reserve-errors').html(htmlErrors);
		return false;
	} else {
		boatId = jQuery('.mytrip-reserve-form #txtReserveBoat').val();
		tourId = jQuery('.mytrip-reserve-form #txtReserveTour').val();
		departureDate = jQuery('.mytrip-reserve-form #txtReserveDepartureDate').val();
		arrivalDate = jQuery('.mytrip-reserve-form #txtReserveArrivalDate').val();
		firstName = jQuery('.mytrip-reserve-form #txtReserveFirstName').val();
		lastName = jQuery('.mytrip-reserve-form #txtReserveLastName').val();
		phone_number = jQuery('.mytrip-reserve-form #txtReservePhoneNumber').val();
		address = jQuery('.mytrip-reserve-form #txtReserveAddress').val();
		email = jQuery('.mytrip-reserve-form #txtReserveEmail').val();
		comments = jQuery('.mytrip-reserve-form #txtReserveComments').val();
		cabins = jQuery('.mytrip-reserve-form #txtReserveSelectedCabins').val();
		totalAmmount = jQuery('.mytrip-reserve-form .total-ammount span').html();
		totalAdults = jQuery('.mytrip-reserve-form .total-total-adults').val();
		totalChildren = jQuery('.mytrip-reserve-form .total-total-children').val();
		var cabinFormDetails = '[{ "cabins" : [';
		var cabinDetails = '[{ "cabins" : [';
		jQuery('.mytrip-selected-cabins').each(function() {
			cabinDetails += "{";
				cabinDetails += '"id" : ' + jQuery(this).find('.cabin-id').val() + ',';
				cabinFormDetails += '"id" : ' + jQuery(this).find('.cabin-id').val() + ',';
				cabinFormDetails += '"cabin_name" : "' + jQuery(this).find('.mytrip-cabin-band h4').html() + '",';
				cabinDetails += '"total_adults" :' + jQuery(this).find('.total-adults').val() + ',';
				cabinFormDetails += '"total_adults" :' + jQuery(this).find('.total-adults').val() + ',';
				cabinDetails += '"total_children" :' + jQuery(this).find('.total-children').val() + ',';
				cabinFormDetails += '"total_children" :' + jQuery(this).find('.total-children').val() + ',';
				cabinDetails += '"adult_price" : "'+ jQuery(this).find('.adult-price').val() + '",';
				cabinFormDetails += '"adult_price" : "'+ jQuery(this).find('.adult-price').val() + '",';
				cabinDetails += '"children_price" : "'+ jQuery(this).find('.children-price').val() + '",';
				cabinFormDetails += '"children_price" : "'+ jQuery(this).find('.children-price').val() + '",';
				cabinDetails += '"adults": [';
				cabinFormDetails += '"adults": [';
				jQuery(this).find('.mytrip-adult-block').each(function() {
					cabinDetails += "{";
					cabinFormDetails += "{";
						cabinDetails += '"first_name" : "' + jQuery(this).find('.adult-first-name').val()  + '",';
						cabinFormDetails += '"first_name" : "' + jQuery(this).find('.adult-first-name').val()  + '",';
						cabinDetails += '"last_name" : "' + jQuery(this).find('.adult-last-name').val()  + '",';
						cabinFormDetails += '"last_name" : "' + jQuery(this).find('.adult-last-name').val()  + '",';
						cabinDetails += '"email" : "' + jQuery(this).find('.adult-email').val()  + '",';
						cabinFormDetails += '"email" : "' + jQuery(this).find('.adult-email').val()  + '",';
						cabinDetails += '"passport_number" : "' + jQuery(this).find('.adult-passport-number').val()  + '",';
						cabinFormDetails += '"passport_number" : "' + jQuery(this).find('.adult-passport-number').val()  + '",';
						cabinDetails += '"passport_country" : "' + jQuery(this).find('.adult-passport-country').val()  + '",';
						cabinFormDetails += '"passport_country" : "' + jQuery(this).find('.adult-passport-country').val()  + '",';
						cabinDetails += '"date_of_birth" : "' + jQuery(this).find('.adult-date-of-birth').val()  + '",';
						cabinFormDetails += '"date_of_birth" : "' + jQuery(this).find('.adult-date-of-birth').val()  + '",';
						cabinDetails += '"comments" : "' + jQuery(this).find('.adult-comments').val()  + '"';
						cabinFormDetails += '"comments" : "' + jQuery(this).find('.adult-comments').val()  + '"';
					cabinDetails += "},";
					cabinFormDetails += "},";
				});
				cabinDetails += "],";
				cabinFormDetails += "],";
				cabinDetails += '"children":[';
				cabinFormDetails += '"children":[';
				jQuery(this).find('.mytrip-children-block').each(function() {
					cabinDetails += "{";
					cabinFormDetails += "{";
						cabinDetails += '"first_name" : "' + jQuery(this).find('.children-first-name').val()  + '",';
						cabinFormDetails += '"first_name" : "' + jQuery(this).find('.children-first-name').val()  + '",';
						cabinDetails += '"last_name" : "' + jQuery(this).find('.children-last-name').val()  + '",';
						cabinFormDetails += '"last_name" : "' + jQuery(this).find('.children-last-name').val()  + '",';
						cabinDetails += '"passport_number" : "' + jQuery(this).find('.children-passport-number').val()  + '",';
						cabinFormDetails += '"passport_number" : "' + jQuery(this).find('.children-passport-number').val()  + '",';
						cabinDetails += '"passport_country" : "' + jQuery(this).find('.children-passport-country').val()  + '",';
						cabinFormDetails += '"passport_country" : "' + jQuery(this).find('.children-passport-country').val()  + '",';
						cabinDetails += '"date_of_birth" : "' + jQuery(this).find('.children-date-of-birth').val()  + '",';
						cabinFormDetails += '"date_of_birth" : "' + jQuery(this).find('.children-date-of-birth').val()  + '",';
						cabinDetails += '"comments" : "' + jQuery(this).find('.children-comments').val()  + '"';
						cabinFormDetails += '"comments" : "' + jQuery(this).find('.children-comments').val()  + '"';
					cabinDetails += "},";
					cabinFormDetails += "},";
				});
				cabinDetails += ']';
				cabinFormDetails += ']';
			cabinDetails += "},";
			cabinFormDetails += "},";
		});
		cabinDetails += ']}]';
		cabinFormDetails += ']}]';
		
		try{
			jQuery('#field_mytrip_req_boat').val(jQuery('.mytrip-title h1').html());
			jQuery('#field_mytrip_req_tour').val(jQuery('.mytrip-tour-name').html());
			jQuery('#field_mytrip_req_cabins').val(cabins);
			jQuery('#field_mytrip_req_cabin_details').val(cabinFormDetails);
			jQuery('#field_mytrip_req_departure_date').val(departureDate);
			jQuery('#field_mytrip_req_arrival_date').val(arrivalDate);	
			jQuery('#field_mytrip_req_email_address').val(email);
			jQuery('#field_mytrip_req_first_name').val(firstName);
			jQuery('#field_mytrip_req_last_name').val(lastName);
			jQuery('#field_mytrip_req_phone').val(phone_number);
			jQuery('#field_mytrip_req_comments').val(comments);
			jQuery('.btn_mytrip_req_submit').click();
		}catch(e){
			
		}
		nonce = jQuery("#mytripDeparturesSelector").attr("data-nonce");
		jQuery.ajax({
	        type : "post",
	        dataType : "html",
	        url : "/wp-admin/admin-ajax.php",
	        data : {action: "mytrip_submit_request", 
	        	    boat_id : boatId, 
	        	    tour_id: tourId, 
	        	    departure_date: departureDate, 
	        	    arrival_date: arrivalDate, 
	        	    first_name: firstName, 
	        	    last_name: lastName,
	        	    phone_number: phone_number,
	        	    address: address,
	        	    email: email,
	        	    comments: comments,
	        	    totalAmmount: totalAmmount,
	        	    totalAdults: totalAdults,
	        	    totalChildren: totalChildren,
	        	    cabins: cabins,
	        	    cabinDetails: cabinDetails,
	        	    nonce: nonce
	        },
	        success: function(response) {
	              window.location.href=response;
	        }
	});
    }
}
jQuery(document).ready(function() {
	   jQuery('.ui-datepicker-trigger').html('');
	  // Obtén el select y el div por su ID (reemplaza "miSelect" y "miDiv" con los ID reales)
	  var selectElement = jQuery('#field_x0evm');
	  var divElement = jQuery('.mytrip_frm_form_fields .cabins');

	  // Mueve el div al final del body
	  divElement.appendTo('body');

	  // Calcula las coordenadas del select
	  var selectOffset = selectElement.offset();

	  // Establece las coordenadas del div justo debajo del select
	  setTimeout(function(){
		  divElement.css({
			    position: 'absolute',
			    top: selectOffset.top + selectElement.outerHeight() + 'px',
			    left: selectOffset.left + 'px',
			    zIndex: 9999999999,
			    display: 'none'
			  });
	  }, 1500);
	});
function filterBoats() {
	let parentObject = jQuery('.mytrip-boat-search-results').parent();
	parentObject.html('<div class="mytrip-loading"><svg width="128" height="128" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><style>.spinner_98HH{animation:spinner_mnRT 1.6s cubic-bezier(0.52,.6,.25,.99) infinite}.spinner_roCJ{animation-delay:.2s}.spinner_q4Oo{animation-delay:.4s}@keyframes spinner_mnRT{0%{r:0;opacity:1}75%,100%{r:11px;opacity:0}}</style><circle class="spinner_98HH" cx="12" cy="12" r="0"></circle><circle class="spinner_98HH spinner_roCJ" cx="12" cy="12" r="0"></circle><circle class="spinner_98HH spinner_q4Oo" cx="12" cy="12" r="0"></circle></svg><br><br><span>Loading your trip options...</span></div>');
	let mytrip_category = jQuery('#mytrip-side-cruise-class').val();
	let mytrip_boat_type = jQuery('#mytrip-side-cruise-type').val();
	let mytrip_tour_length = jQuery('#mytrip-side-tour-length').val();
	let mytrip_min_price = jQuery('#mytrip-min-price').val();
	let mytrip_max_price = jQuery('#mytrip-max-price').val();
	let mytrip_only_price = 0;
	if(jQuery('#mytrip_only_prices').prop('checked')) {
		mytrip_only_price = 1;
	}
	jQuery.ajax({
        type : "post",
        dataType : "html",
        url : "/wp-admin/admin-ajax.php",
        data : {action: "mytrip_ajax_search", mytrip_category: mytrip_category, mytrip_boat_type: mytrip_boat_type, mytrip_tour_length: mytrip_tour_length, mytrip_min_price: mytrip_min_price, mytrip_max_price: mytrip_max_price, mytrip_only_price: mytrip_only_price},
        success: function(response) {
              parentObject.html(response);
        }
     }); 
}