<?php 

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
echo "
<!DOCTYPE html>
<html>
<head>
</head>
<body>
<h1>
Booked Successfully!
</h1>
<p>The booking summary was sent to your e-mail</p>
</body>
</html>
";

// <a href='"http://".$_SERVER["SERVER_NAME"]."/".json_decode($_COOKIE["mytrip_settings_routes"], true)["boat_summary"]'>Back to boat summary</a>