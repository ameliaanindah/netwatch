<?php
exec("ping -n 1 8.8.8.8", $output, $status);
var_dump($status);
echo "<pre>";
print_r($output);
