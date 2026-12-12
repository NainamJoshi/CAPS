<?php

session_start();

// CAPTCHA settings
$characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$captchaLength = 6;

$captcha = '';

for ($i = 0; $i < $captchaLength; $i++) {
    $captcha .= $characters[random_int(0, strlen($characters) - 1)];
}

// Store CAPTCHA in session
$_SESSION['captcha'] = $captcha;

// Create image
$width = 180;
$height = 55;

$image = imagecreatetruecolor($width, $height);

// CAPS theme colors
$background = imagecolorallocate($image, 249, 247, 245); // #f9f7f5
$textColor = imagecolorallocate($image, 78, 52, 46); // #4e342e
$borderColor = imagecolorallocate($image, 215, 204, 200); // #d7ccc8
$noiseColor = imagecolorallocate($image, 141, 110, 99); // #8d6e63

// Background
imagefill($image, 0, 0, $background);

// Border
imagerectangle($image, 0, 0, $width - 1, $height - 1, $borderColor);

// Add noise lines
for ($i = 0; $i < 5; $i++) {
    imageline(
        $image,
        random_int(0, $width),
        random_int(0, $height),
        random_int(0, $width),
        random_int(0, $height),
        $noiseColor,
    );
}

// Add CAPTCHA text
$font = 5;

$x = 25;

for ($i = 0; $i < strlen($captcha); $i++) {
    $y = random_int(18, 25);

    imagestring($image, $font, $x, $y, $captcha[$i], $textColor);

    $x += 22;
}

// Output image
header('Content-Type: image/png');

imagepng($image);

imagedestroy($image);

?>
