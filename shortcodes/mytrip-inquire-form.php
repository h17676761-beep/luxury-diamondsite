<?php
/**
 * The inquire form used by the promotions and date-departures shortcodes.
 *
 * These two functions are all that survived shortcodes/render-selected-boat.php,
 * a 2,216-line legacy file whose fourteen shortcodes had no remaining callers.
 * They live here because promotions.php and show-date-departures.php build their
 * markup by calling mytrip_rendering_inquire_form() directly.
 *
 * The file must stay in shortcodes/: the loading image is resolved with
 * plugin_dir_url( __FILE__ ) . '../assets/loading.gif'.
 *
 * @package MyTrip\CruisesStudio
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

function mytrip_rendering_inquire_form($showCabins = false)
{
    if(isset($_SESSION["search_name"])) {
        $exploded_names = explode(" ", sanitize_text_field( $_SESSION["search_name"] ));
        switch(count($exploded_names)) {
            case 1:
                $firstName = $exploded_names[0];
                $lastName = "";
                break;
            case 2:
                $firstName = $exploded_names[0];
                $lastName = $exploded_names[1];
                break;
            case 3:
                $firstName = $exploded_names[0] . " " . $exploded_names[1];
                $lastName = $exploded_names[2];
                break;
            case 4:
                $firstName = $exploded_names[0] . " " . $exploded_names[1];
                $lastName = $exploded_names[2] . " " . $exploded_names[3];
                break;
        }
    }
    $guestsOptions = "";
    for($i=1; $i<=10; $i++) {
        if(isset($_SESSION["guests"]) && absint( $_SESSION["guests"] )==$i) {
            $selected = ' selected="selected" ';
        } else {
            $selected = "";
        }
        $guestsOptions .= '<option value="'.$i.'" '. $selected .'>'.$i.'</option>';
    }
    if(!isset($_SESSION['guests'])) {
        $_SESSION['guests'] = '';
    }
    $htmlToReturn = '<div class="mytrip-inquire-form" id="mytripInquireForm" style="display: none;">
                         <fieldset>
                             <input type="hidden" class="form-control" id="txtBoat">
                             <input type="hidden" class="form-control" id="txtTour">
                             <input type="hidden" class="form-control" id="txtDepartureDate">
                             <input type="hidden" class="form-control" id="txtArrivalDate">
                             <input type="hidden" class="form-control" id="txtSelectedCabins">
                             <div>
                             <div class="form-group">
                                 <label for="txtInquireEmail">Email address</label>
                                 <input type="email" class="form-control" id="txtInquireEmail" aria-describedby="inquireEmailHelp" placeholder="Enter email" value="">
                                 <label id="inquireEmailHelp" class="mytrip-error">
                                 </label>
                             </div>
                             <div class="mytrip_frm_form_field form-field mytrip_frm_first mytrip_frm_half">
                                        <div class="form-group">
                                            <label for="txtInquireFirstName">First Name</label>
                                            <input type="text" class="form-control" id="txtInquireFirstName" aria-describedby="inquireFirstNameHelp" placeholder="Enter first name" value="">
                                            <label id="inquireFirstNameHelp" class="mytrip-error">
                                            </label>
                                        </div>
                             </div>
                             <div class="mytrip_frm_form_field form-field mytrip_frm_last mytrip_frm_half">
                                        <div class="form-group">
                                            <label for="txtInquireLastName">Last Name</label>
                                            <input type="text" class="form-control" id="txtInquireLastName" aria-describedby="inquireLastNameHelp" placeholder="Enter last name" value="">
                                            <label id="inquireLastNameHelp" class="mytrip-error">
                                            </label>
                                        </div>
                              </div>
                              <div class="mytrip_frm_form_field form-field mytrip_frm_first mytrip_frm_half">
                                        <div class="form-group">
                                            <label for="txtInquireNationality">Nationality</label>
                                            <select class="form-control" id="selInquireNationality" aria-describedby="inquireNationalityHelp" placeholder="Select Nationality">
                                            ' . mytrip_rendering_nationality_options() .'
                                            </select>
                                        </div>
                               </div>
                               <div class="mytrip_frm_form_field form-field mytrip_frm_last mytrip_frm_half">
                                        <div class="form-group">
                                            <label for="txtInquireGuests">Guests</label>
                                            <select class="form-control" id="selInquireGuests" aria-describedby="inquireGuestsHelp" value="'. absint( $_SESSION['guests'] ?? 0 ) .'" placeholder="Select Guests">
                                                '. $guestsOptions .'
                                                <option value="10+">10+</option>
                                            </select>
                                        </div>
                                 </div>
                                 <div class="mytrip_frm_form_field form-field" style="padding-top:20px;">
                                        <div class="form-group">
                                            <label for="txtInquireNationality">*Phone Number / Whatsapp</label>
                                            <input class="form-control" type="text" id="txtInquirePhoneNumber" aria-describedby="inquirePhoneNumberHelp" placeholder="Phone Number">
                                            <label id="inquirePhoneNumberHelp" class="mytrip-error">
                                            </label>
                                        </div>
                                 </div>
                                 <div class="mytrip_frm_form_field form-field">
                                 <div class="form-group">
                                    <label for="txtInquireComments">Comments or Special Requirements</label>
                                    <textarea class="form-control" id="inquireRequirements" aria-describedby="inquireRequirementsHelp" placeholder="Enter any comment or special requirements"></textarea>
                                 </div>
                             </div>
                             <div class="row">
                                     <div class="col-lg-6 col-md-6 col-sm-12 mytrip-btn-back">
                                        <div class="form-group">
                                            <button type="button" class="button btn btn-default" onclick="mytripBackToNextDepartures()">&lt; Back</input>
                                        </div>
                                     </div>
                                     <div class="col-lg-6 col-md-6 col-sm-12 text-right mytrip-btn-send">
                                        <div class="form-group">
                                            <button type="button" class="button btn btn-success" onclick="sendInquireForm()">Send Inquire &gt;</button>
                                        </div>
                                     </div>
                                 </div>
                         </fieldset>
                         <div class="mytrip-loading hidden" style="min-height:500px;">
                             <img src="'. plugin_dir_url( __FILE__ ) .'../assets/loading.gif" alt="Loading"/>
                             <span>Loading...</span>
                         </div>
                     ';
    if (is_plugin_active('formidable/formidable.php')) {
        $htmlToReturn .= '<div class="mytrip-formidable-inquire-container" style="visibility:hidden; height:0px;">';
        $htmlToReturn .= '[formidable key="gdsinquireform"]';
        $htmlToReturn .= '</div>';
    }
    $htmlToReturn .= '</div>';
    return $htmlToReturn;
}

function mytrip_rendering_nationality_options()
{
    $html = "<option value=''>-- select one --</option>
            <option value='american'>American</option>
            <option value='british'>British</option>
            <option value='australian'>Australian</option>
            <option value='canadian'>Canadian</option>
            <option value='chinese'>Chinese</option>
            <option value='german'>German</option>
            <option value='french'>French</option>
            <option value='swedish'>Swedish</option>
            <option value='swiss'>Swiss</option>
            <option value='dutch'>Dutch</option>
            <option value='ecuadorean'>Ecuadorean</option>
            <option value='afghan'>Afghan</option>
            <option value='albanian'>Albanian</option>
            <option value='algerian'>Algerian</option>
            <option value='andorran'>Andorran</option>
            <option value='angolan'>Angolan</option>
            <option value='antiguans'>Antiguans</option>
            <option value='argentinean'>Argentinean</option>
            <option value='armenian'>Armenian</option>
            <option value='austrian'>Austrian</option>
            <option value='azerbaijani'>Azerbaijani</option>
            <option value='bahamian'>Bahamian</option>
            <option value='bahraini'>Bahraini</option>
            <option value='bangladeshi'>Bangladeshi</option>
            <option value='barbadian'>Barbadian</option>
            <option value='barbudans'>Barbudans</option>
            <option value='batswana'>Batswana</option>
            <option value='belarusian'>Belarusian</option>
            <option value='belgian'>Belgian</option>
            <option value='belizean'>Belizean</option>
            <option value='beninese'>Beninese</option>
            <option value='bhutanese'>Bhutanese</option>
            <option value='bolivian'>Bolivian</option>
            <option value='bosnian'>Bosnian</option>
            <option value='brazilian'>Brazilian</option>
            <option value='bruneian'>Bruneian</option>
            <option value='bulgarian'>Bulgarian</option>
            <option value='burkinabe'>Burkinabe</option>
            <option value='burmese'>Burmese</option>
            <option value='burundian'>Burundian</option>
            <option value='cambodian'>Cambodian</option>
            <option value='cameroonian'>Cameroonian</option>
            <option value='cape verdean'>Cape Verdean</option>
            <option value='central african'>Central African</option>
            <option value='chadian'>Chadian</option>
            <option value='chilean'>Chilean</option>
            <option value='colombian'>Colombian</option>
            <option value='comoran'>Comoran</option>
            <option value='congolese'>Congolese</option>
            <option value='costa rican'>Costa Rican</option>
            <option value='croatian'>Croatian</option>
            <option value='cuban'>Cuban</option>
            <option value='cypriot'>Cypriot</option>
            <option value='czech'>Czech</option>
            <option value='danish'>Danish</option>
            <option value='djibouti'>Djibouti</option>
            <option value='dominican'>Dominican</option>
            <option value='east timorese'>East Timorese</option>
            <option value='egyptian'>Egyptian</option>
            <option value='emirian'>Emirian</option>
            <option value='equatorial guinean'>Equatorial Guinean</option>
            <option value='eritrean'>Eritrean</option>
            <option value='estonian'>Estonian</option>
            <option value='ethiopian'>Ethiopian</option>
            <option value='fijian'>Fijian</option>
            <option value='filipino'>Filipino</option>
            <option value='finnish'>Finnish</option>
            <option value='gabonese'>Gabonese</option>
            <option value='gambian'>Gambian</option>
            <option value='georgian'>Georgian</option>
            <option value='ghanaian'>Ghanaian</option>
            <option value='greek'>Greek</option>
            <option value='grenadian'>Grenadian</option>
            <option value='guatemalan'>Guatemalan</option>
            <option value='guinea-bissauan'>Guinea-Bissauan</option>
            <option value='guinean'>Guinean</option>
            <option value='guyanese'>Guyanese</option>
            <option value='haitian'>Haitian</option>
            <option value='herzegovinian'>Herzegovinian</option>
            <option value='honduran'>Honduran</option>
            <option value='hungarian'>Hungarian</option>
            <option value='icelander'>Icelander</option>
            <option value='indian'>Indian</option>
            <option value='indonesian'>Indonesian</option>
            <option value='iranian'>Iranian</option>
            <option value='iraqi'>Iraqi</option>
            <option value='irish'>Irish</option>
            <option value='israeli'>Israeli</option>
            <option value='italian'>Italian</option>
            <option value='ivorian'>Ivorian</option>
            <option value='jamaican'>Jamaican</option>
            <option value='japanese'>Japanese</option>
            <option value='jordanian'>Jordanian</option>
            <option value='kazakhstani'>Kazakhstani</option>
            <option value='kenyan'>Kenyan</option>
            <option value='kittian and nevisian'>Kittian and Nevisian</option>
            <option value='kuwaiti'>Kuwaiti</option>
            <option value='kyrgyz'>Kyrgyz</option>
            <option value='laotian'>Laotian</option>
            <option value='latvian'>Latvian</option>
            <option value='lebanese'>Lebanese</option>
            <option value='liberian'>Liberian</option>
            <option value='libyan'>Libyan</option>
            <option value='liechtensteiner'>Liechtensteiner</option>
            <option value='lithuanian'>Lithuanian</option>
            <option value='luxembourger'>Luxembourger</option>
            <option value='macedonian'>Macedonian</option>
            <option value='malagasy'>Malagasy</option>
            <option value='malawian'>Malawian</option>
            <option value='malaysian'>Malaysian</option>
            <option value='maldivan'>Maldivan</option>
            <option value='malian'>Malian</option>
            <option value='maltese'>Maltese</option>
            <option value='marshallese'>Marshallese</option>
            <option value='mauritanian'>Mauritanian</option>
            <option value='mauritian'>Mauritian</option>
            <option value='mexican'>Mexican</option>
            <option value='micronesian'>Micronesian</option>
            <option value='moldovan'>Moldovan</option>
            <option value='monacan'>Monacan</option>
            <option value='mongolian'>Mongolian</option>
            <option value='moroccan'>Moroccan</option>
            <option value='mosotho'>Mosotho</option>
            <option value='motswana'>Motswana</option>
            <option value='mozambican'>Mozambican</option>
            <option value='namibian'>Namibian</option>
            <option value='nauruan'>Nauruan</option>
            <option value='nepalese'>Nepalese</option>
            <option value='new zealander'>New Zealander</option>
            <option value='ni-vanuatu'>Ni-Vanuatu</option>
            <option value='nicaraguan'>Nicaraguan</option>
            <option value='nigerien'>Nigerien</option>
            <option value='north korean'>North Korean</option>
            <option value='northern irish'>Northern Irish</option>
            <option value='norwegian'>Norwegian</option>
            <option value='omani'>Omani</option>
            <option value='pakistani'>Pakistani</option>
            <option value='palauan'>Palauan</option>
            <option value='panamanian'>Panamanian</option>
            <option value='papua new guinean'>Papua New Guinean</option>
            <option value='paraguayan'>Paraguayan</option>
            <option value='peruvian'>Peruvian</option>
            <option value='polish'>Polish</option>
            <option value='portuguese'>Portuguese</option>
            <option value='qatari'>Qatari</option>
            <option value='romanian'>Romanian</option>
            <option value='russian'>Russian</option>
            <option value='rwandan'>Rwandan</option>
            <option value='saint lucian'>Saint Lucian</option>
            <option value='salvadoran'>Salvadoran</option>
            <option value='samoan'>Samoan</option>
            <option value='san marinese'>San Marinese</option>
            <option value='sao tomean'>Sao Tomean</option>
            <option value='saudi'>Saudi</option>
            <option value='scottish'>Scottish</option>
            <option value='senegalese'>Senegalese</option>
            <option value='serbian'>Serbian</option>
            <option value='seychellois'>Seychellois</option>
            <option value='sierra leonean'>Sierra Leonean</option>
            <option value='singaporean'>Singaporean</option>
            <option value='slovakian'>Slovakian</option>
            <option value='slovenian'>Slovenian</option>
            <option value='solomon islander'>Solomon Islander</option>
            <option value='somali'>Somali</option>
            <option value='south african'>South African</option>
            <option value='south korean'>South Korean</option>
            <option value='spanish'>Spanish</option>
            <option value='sri lankan'>Sri Lankan</option>
            <option value='sudanese'>Sudanese</option>
            <option value='surinamer'>Surinamer</option>
            <option value='swazi'>Swazi</option>
            <option value='syrian'>Syrian</option>
            <option value='taiwanese'>Taiwanese</option>
            <option value='tajik'>Tajik</option>
            <option value='tanzanian'>Tanzanian</option>
            <option value='thai'>Thai</option>
            <option value='togolese'>Togolese</option>
            <option value='tongan'>Tongan</option>
            <option value='trinidadian or tobagonian'>Trinidadian or Tobagonian</option>
            <option value='tunisian'>Tunisian</option>
            <option value='turkish'>Turkish</option>
            <option value='tuvaluan'>Tuvaluan</option>
            <option value='ugandan'>Ugandan</option>
            <option value='ukrainian'>Ukrainian</option>
            <option value='uruguayan'>Uruguayan</option>
            <option value='uzbekistani'>Uzbekistani</option>
            <option value='venezuelan'>Venezuelan</option>
            <option value='vietnamese'>Vietnamese</option>
            <option value='welsh'>Welsh</option>
            <option value='yemenite'>Yemenite</option>
            <option value='zambian'>Zambian</option>
            <option value='zimbabwean'>Zimbabwean</option>";
    return $html;
}
