<?php
$width = 500;
$height = 500;

$upload_dir = 'images/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$image = imagecreatetruecolor($width, $height);

$bg_color = imagecolorallocate($image, 220, 220, 220);
$border_color = imagecolorallocate($image, 180, 180, 180);
$text_color = imagecolorallocate($image, 100, 100, 100);

imagefill($image, 0, 0, $bg_color);

imagerectangle($image, 0, 0, $width - 1, $height - 1, $border_color);
imagerectangle($image, 10, 10, $width - 11, $height - 11, $border_color);

$text = "PRODUCT IMAGE";
$font_size = 5;

$text_width = imagefontwidth($font_size) * strlen($text);
$text_height = imagefontheight($font_size);

$x = ($width - $text_width) / 2;
$y = ($height - $text_height) / 2;

imagestring($image, $font_size, $x, $y, $text, $text_color);

$size_text = $width . " x " . $height;
$size_width = imagefontwidth($font_size) * strlen($size_text);
imagestring($image, $font_size, ($width - $size_width) / 2, $y + 30, $size_text, $text_color);

imagejpeg($image, $upload_dir . 'placeholder.jpg', 90);
imagedestroy($image);

echo "✅ Placeholder image created successfully at: images/placeholder.jpg";
echo "<br><br>";
echo '<img src="images/placeholder.jpg" alt="Placeholder" style="border: 2px solid #ccc; max-width: 300px;">';
echo "<br><br>";
echo '<a href="admin_products.php">Go to Products</a>';
?>