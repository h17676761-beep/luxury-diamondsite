function loadPromotions()
{
	jQuery(".mytrip-next-departures-wrapper").addClass('hidden');
	jQuery(".mytrip-loading").removeClass('hidden');
	boat_id = jQuery("#mytripDeparturesSelector").attr("data-boat_id");
	month = jQuery("#inputMonthSelect01").val();
	charter = jQuery("#inputCharterOnly").val();
    nonce = jQuery("#mytripDeparturesSelector").attr("data-nonce");
	jQuery.ajax({
        type : "post",
        dataType : "html",
        url : "/wp-admin/admin-ajax.php",
        data : {action: "mytrip_promotions", loadTable: 1, nonce: nonce, month: month, promo: charter},
        success: function(response) {
              jQuery(".mytrip-next-departures-wrapper").html(response);
              jQuery(".mytrip-next-departures-wrapper").removeClass('hidden');
          	jQuery(".mytrip-loading").addClass('hidden');
          	setTimeout(function(){
          		jQuery('.mytrip-responsive-table').stacktable();
                if(jQuery(window).width() > 500) {
                    jQuery('.mytrip-responsive-table').simpleLoadMore({
            	        item: '.tr-date',
                        btnWrapper: '<td colspan=8></td>'
                    });
                } else {
                    jQuery('.mytrip-responsive-table').simpleLoadMore({
            	        item: '.tr-date',
                        btnWrapper: '<td colspan=2></td>',
                        count: 29
                    });
                }
          	}, 1000);
          	
        }
     }) 
}
jQuery(document).ready(function(){
	loadPromotions();
});
function showInquireForm(boat, tour, departure, arrival)
{
	jQuery('.mytrip-next-departures').hide(500);
	jQuery('.mytrip-inquire-form').show(500);
	jQuery('.mytrip-inquire-form #txtBoat').val(boat);
	jQuery('.mytrip-inquire-form #txtTour').val(tour);
	jQuery('.mytrip-inquire-form #txtDepartureDate').val(departure);
	jQuery('.mytrip-inquire-form #txtArrivalDate').val(arrival);
}
function showReserveForm(boat, tour, departure, arrival)
{
	jQuery('.mytrip-next-departures').hide(500);
	jQuery('.mytrip-reserve-form').show(500);
	jQuery('.mytrip-reserve-form #txtReserveBoat').val(boat);
	jQuery('.mytrip-reserve-form #txtReserveTour').val(tour);
	jQuery('.mytrip-reserve-form #txtReserveDepartureDate').val(departure);
	jQuery('.mytrip-reserve-form #txtReserveArrivalDate').val(arrival);
}
function mytripBackToNextDepartures() {
	jQuery('.mytrip-inquire-form').hide(500);
	jQuery('.mytrip-reserve-form').hide(500);
	jQuery('.mytrip-next-departures').show(500);
	jQuery('.btn-inquire-button').show(500);
	jQuery('.btn-reserve-button').show(500);
}
function sendInquireForm()
{
	jQuery('.mytrip-error').html('');
	boatId = jQuery('.mytrip-inquire-form #txtBoat').val();
	tourId = jQuery('.mytrip-inquire-form #txtTour').val();
	departureDate = jQuery('.mytrip-inquire-form #txtDepartureDate').val();
	arrivalDate = jQuery('.mytrip-inquire-form #txtArrivalDate').val();
	firstName = jQuery('.mytrip-inquire-form #txtInquireFirstName').val();
	lastName = jQuery('.mytrip-inquire-form #txtInquireLastName').val();
	email = jQuery('.mytrip-inquire-form #txtInquireEmail').val();
	nationality = jQuery('.mytrip-inquire-form #selInquireNationality').val();
	guests = jQuery('.mytrip-inquire-form #selInquireGuests').val();
	phoneNumber = jQuery('.mytrip-inquire-form #txtInquirePhoneNumber').val();
	comments = jQuery('.mytrip-inquire-form #inquireRequirements').val();
	cabins = jQuery('.mytrip-inquire-form #txtSelectedCabins').val();
	let errors = 0;
	if(firstName.length <=2) {
		jQuery('#inquireFirstNameHelp').html('Please enter your first name');
		errors++;
	}
	if(lastName.length <=2) {
		jQuery('#inquireLastNameHelp').html('Please enter your last name');
		errors++;
	}
	if(email.length <=2) {
		jQuery('#inquireEmailHelp').html('Please enter your email');
		errors++;
	}
	if(phoneNumber.length <=2) {
		jQuery('#inquirePhoneNumberHelp').html('Please enter your phone number');
		errors++;
	}
	if(errors == 0) {
	nonce = jQuery("#mytripDeparturesSelector").attr("data-nonce");
	jQuery.ajax({
        type : "post",
        dataType : "html",
        url : "/wp-admin/admin-ajax.php",
        data : {action: "mytrip_submit_inquire", 
        	    boat_id : boatId, 
        	    tour_id: tourId, 
        	    departure_date: departureDate, 
        	    arrival_date: arrivalDate, 
        	    first_name: firstName, 
        	    last_name: lastName,
        	    email: email,
        	    nationality: nationality,
        	    guests: guests,
        	    phone_number: phoneNumber,
        	    comments, comments,
        	    cabins: cabins,
        	    nonce: nonce
        },
        success: function(response) {
              window.location.href=response;
        }
     });
	}
}