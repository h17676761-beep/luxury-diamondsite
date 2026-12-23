function loadDateDepartures()
{
	jQuery(".mytrip-next-departures-wrapper").addClass('hidden');
	jQuery(".mytrip-loading").removeClass('hidden');
	boats = jQuery("#txtGBEBoats").val();
	month = jQuery("#inputMonthSelect01").val();
    nonce = jQuery("#mytripDeparturesSelector").attr("data-nonce");
	jQuery.ajax({
        type : "post",
        dataType : "html",
        url : "/wp-admin/admin-ajax.php",
        data : {action: "mytrip_date_departures", boats : boats, nonce: nonce, month: month, loadGBE:1},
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
	loadDateDepartures();
});
function loadPromotions()
{
	jQuery("#mytripNextDeparturesTable tbody").addClass('hidden');
	jQuery(".mytrip-loading").removeClass('hidden');
	boat_id = jQuery("#mytripDeparturesSelector").attr("data-boat_id");
	boats = jQuery("#mytripBoats").val();
	promoType = jQuery("#mytripPromoType").val();
	month = jQuery("#inputMonthSelect01").val();
	days = jQuery("#mytripInputDays").val();
    nonce = jQuery("#mytripDeparturesSelector").attr("data-nonce");
	jQuery.ajax({
        type : "post",
        dataType : "html",
        url : "/wp-admin/admin-ajax.php",
        data : {action: "mytrip_promotions", nonce: nonce, month: month, days: days, promo: promoType, boats: boats},
        success: function(response) {
              jQuery("#mytripNextDeparturesTable tbody").html(response);
              jQuery("#mytripNextDeparturesTable tbody").removeClass('hidden');
          	jQuery(".mytrip-loading").addClass('hidden');
        }
     }) 
}
function showInquireForm(boat, tour, departure, arrival)
{
	jQuery('.mytrip-next-departures').hide(500);
	jQuery('.mytrip-inquire-form').show(500);
	jQuery('.mytrip-inquire-form #txtBoat').val(boat);
	jQuery('.mytrip-inquire-form #txtTour').val(tour);
	jQuery('.mytrip-inquire-form #txtDepartureDate').val(departure);
	jQuery('.mytrip-inquire-form #txtArrivalDate').val(arrival);
}
function mytripBackToNextDepartures() {
	jQuery('.mytrip-inquire-form').hide(500);
	jQuery('.mytrip-next-departures').show(500);
}
function sendInquireForm()
{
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
	
	if(firstName.length <=2) {
		jQuery('#inquireFirstNameHelp').html('Please enter your first name');
	}
	if(lastName.length <=2) {
		jQuery('#inquireLastNameHelp').html('Please enter your last name');
	}
	if(email.length <=2) {
		jQuery('#inquireEmailHelp').html('Please enter your email');
	}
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
        	    nonce: nonce
        },
        success: function(response) {
              window.location.href=response;
        }
     }) 
}