<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_shortcode( 'mytrip-side-form', 'mytrip_rendering_side_form' );
add_shortcode( 'gbe-side-form', 'mytrip_rendering_side_form' );
 // Legacy alias
function mytrip_rendering_side_form( $atts, $content ) {
    $htmlToReturn = '
        <div class="mytrip-side-form">
            <h3>Filter Cruises By:</h3>
            <div class="mytrip-side-form-form">
                <div class="mytrip-form-control">
                    <label for="mytrip-side-cruise-class">Cruise Category:</label><br clear="all"/>
                    <select id="mytrip-side-cruise-class">
                        <option value="">Choose One</option>
                        <option value="1">Luxury</option>
                        <option value="3">Mid-Range</option>
                        <option value="4">Budget</option>
                    </select>
                </div>
                <div class="mytrip-form-control">
                    <label for="mytrip-side-cruise-type">Cruise Type:</label><br clear="all"/>
                    <select id="mytrip-side-cruise-type">
                        <option value="">Choose One</option>
                        <option value="1">Motor Catamaran</option>
                        <option value="2">Cruise Ship</option>
                        <option value="3">Motor Yacht</option>
                        <option value="4">Sailor Yacht</option>
                        <option value="5">Diving Yacht</option>
                        <option value="6">Trimaran</option>
                    </select>
                </div>
                <div class="mytrip-form-control">
                    <label for="mytrip-side-tour-length">Tour Length:</label><br clear="all"/>
                    <select id="mytrip-side-tour-length">
                        <option value="">Choose One</option>
                        <option value="15">15 Days / 14 Nights</option>
                        <option value="11">11 Days / 10 Nights</option>
                        <option value="9">9 Days / 8 Nights</option>
                        <option value="8">8 Days / 7 Nights</option>
                        <option value="6">6 Days / 5 Nights</option>
                        <option value="5">5 Days / 4 Nights</option>
                        <option value="4">4 Days / 3 Nights</option>
                    </select>
                </div>
                <div class="mytrip-form-control">
                    <div class="price-input">
                        <label>Price Range:</label>
                        <div class="field">
                            <span>Min</span>
                            <input type="number" class="input-min" id="mytrip-min-price" value="2500">
                        </div>
                        <div class="field">
                            <span>Max</span>
                            <input type="number" class="input-max" id="mytrip-max-price" value="7500">
                        </div>
                    </div>
                    <div class="slider">
                        <div class="progress"></div>
                    </div>
                    <div class="range-input">
                        <input type="range" class="range-min" min="0" max="10000" value="0" step="100">
                        <input type="range" class="range-max" min="0" max="15000" value="15000" step="100">
                    </div>
                </div>
                <div class="mytrip-form-control">
                <input type="checkbox" name="mytrip_only_prices" id="mytrip_only_prices"><label for="mytrip_only_prices"> Show only departures with price</label>
                </div>
                <div class="mytrip-form-control">
                    <input class="btn-filter" type="button" value="Filter" onclick="filterBoats()"/>
                </div>
            </div>
        </div>
        <script>
            const rangeInput = document.querySelectorAll(".range-input input"),
            priceInput = document.querySelectorAll(".price-input input"),
            range = document.querySelector(".slider .progress");
            let priceGap = 1000;

            priceInput.forEach((input) => {
                input.addEventListener("input", (e) => {
                    let minPrice = parseInt(priceInput[0].value),
                    maxPrice = parseInt(priceInput[1].value);
                    if (maxPrice - minPrice >= priceGap && maxPrice <= rangeInput[1].max) {
                        if (e.target.className === "input-min") {
                            rangeInput[0].value = minPrice;
                            range.style.left = (minPrice / rangeInput[0].max) * 100 + "%";
                        } else {
                            rangeInput[1].value = maxPrice;
                            range.style.right = 100 - (maxPrice / rangeInput[1].max) * 100 + "%";
                        }
                    }
                });
            });
            rangeInput.forEach((input) => {
                input.addEventListener("input", (e) => {
                    let minVal = parseInt(rangeInput[0].value),
                    maxVal = parseInt(rangeInput[1].value);
                    if (maxVal - minVal < priceGap) {
                        if (e.target.className === "range-min") {
                            rangeInput[0].value = maxVal - priceGap;
                        } else {
                            rangeInput[1].value = minVal + priceGap;
                        }
                    } else {
                        priceInput[0].value = minVal;
                        priceInput[1].value = maxVal;
                        range.style.left = (minVal / rangeInput[0].max) * 100 + "%";
                        range.style.right = 100 - (maxVal / rangeInput[1].max) * 100 + "%";
                    }
                });
            });
        </script>
    ';
    return $htmlToReturn;
}