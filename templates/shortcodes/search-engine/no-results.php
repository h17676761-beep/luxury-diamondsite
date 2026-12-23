<?php
/**
 * Template for no search results
 * 
 * @var string $message No results message
 */

defined('ABSPATH') || exit;
?>

<div class="mytrip-no-results">
    <div class="mytrip-no-results-content">
        <h3><?php esc_html_e('No Cruises Found', 'mytrip-cruise-booking-engine'); ?></h3>
        <p><?php echo esc_html($message); ?></p>
        
        <div class="mytrip-suggestions">
            <h4><?php esc_html_e('Try:', 'mytrip-cruise-booking-engine'); ?></h4>
            <ul>
                <li><?php esc_html_e('Adjusting your departure date', 'mytrip-cruise-booking-engine'); ?></li>
                <li><?php esc_html_e('Changing the number of passengers', 'mytrip-cruise-booking-engine'); ?></li>
                <li><?php esc_html_e('Selecting different cruise categories or types', 'mytrip-cruise-booking-engine'); ?></li>
                <li><?php esc_html_e('Expanding your price range', 'mytrip-cruise-booking-engine'); ?></li>
            </ul>
        </div>
        
        <div class="mytrip-contact-info">
            <p><?php esc_html_e('Need help finding the perfect cruise?', 'mytrip-cruise-booking-engine'); ?></p>
            <a href="#" class="mytrip-contact-button"><?php esc_html_e('Contact Our Experts', 'mytrip-cruise-booking-engine'); ?></a>
        </div>
    </div>
</div>
